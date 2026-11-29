<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Image optimizer and SVG sanitizer class for local_courseicons.
 *
 * @package    local_courseicons
 * @copyright  2026 EduPlugins Studio
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_courseicons;

/**
 * Class image_optimizer
 *
 * @package    local_courseicons
 */
class image_optimizer {
    /**
     * The maximum target dimension (width or height) in pixels after optimization.
     */
    public const MAX_DIMENSION = 256;

    /**
     * The maximum allowed source dimension (width or height) in pixels before decoding into memory.
     */
    public const MAX_SOURCE_DIMENSION = 4096;

    /**
     * Safe SVG elements allowlist.
     */
    private const ALLOWED_SVG_ELEMENTS = [
        'svg', 'g', 'path', 'rect', 'circle', 'ellipse', 'line', 'polyline',
        'polygon', 'defs', 'lineargradient', 'radialgradient', 'stop', 'clippath',
        'mask', 'pattern', 'symbol', 'use', 'title', 'desc', 'metadata', 'text',
        'tspan', 'image', 'animate', 'animatetransform', 'filter', 'fegaussianblur',
        'feoffset', 'feblend', 'fecolormatrix', 'fecomponenttransfer', 'fecomposite',
        'feflood', 'femerge', 'femergenode', 'femorphology', 'fedropshadow',
    ];

    /**
     * Safe attributes allowed for SVG animation elements.
     */
    private const ALLOWED_ANIMATE_TARGET_ATTRS = [
        'transform', 'opacity', 'fill-opacity', 'stroke-opacity', 'stroke-dashoffset',
        'x', 'y', 'cx', 'cy', 'r', 'rx', 'ry', 'width', 'height', 'fill', 'stroke', 'd',
    ];

    /**
     * Optimizes and sanitizes all image/SVG files in a specific file area.
     *
     * @param int $contextid
     * @param string $component
     * @param string $filearea
     * @param int|string $itemid
     * @return void
     */
    public static function optimize_area_files(int $contextid, string $component, string $filearea, $itemid): void {
        $fs = get_file_storage();
        $files = $fs->get_area_files($contextid, $component, $filearea, $itemid, 'id', false);

        foreach ($files as $file) {
            if ($file->is_directory()) {
                continue;
            }

            $mimetype = $file->get_mimetype();
            $ext = strtolower(pathinfo($file->get_filename(), PATHINFO_EXTENSION));

            // Sanitize SVG files strictly to prevent Stored XSS.
            if ($mimetype === 'image/svg+xml' || $ext === 'svg') {
                $sanitized = self::sanitize_svg($file->get_content());
                if ($sanitized === null) {
                    $file->delete();
                    continue;
                }

                $filerecord = [
                    'contextid' => $file->get_contextid(),
                    'component' => $file->get_component(),
                    'filearea'  => $file->get_filearea(),
                    'itemid'    => $file->get_itemid(),
                    'filepath'  => $file->get_filepath(),
                    'filename'  => $file->get_filename(),
                ];
                $file->delete();
                $fs->create_file_from_string($filerecord, $sanitized);
                continue;
            }

            if (!in_array($mimetype, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true)) {
                continue;
            }

            $content = $file->get_content();

            // Inspect dimensions prior to decoding to prevent GD decompression bombs.
            $imginfo = @getimagesizefromstring($content);
            if (
                $imginfo === false ||
                $imginfo[0] <= 0 ||
                $imginfo[1] <= 0 ||
                $imginfo[0] > self::MAX_SOURCE_DIMENSION ||
                $imginfo[1] > self::MAX_SOURCE_DIMENSION
            ) {
                $file->delete();
                continue;
            }

            // Preserve animated GIFs after dimension verification without flattening frames.
            if ($mimetype === 'image/gif') {
                continue;
            }

            $img = @imagecreatefromstring($content);

            if ($img !== false) {
                $width = imagesx($img);
                $height = imagesy($img);

                $newwidth = $width;
                $newheight = $height;

                if ($width > self::MAX_DIMENSION || $height > self::MAX_DIMENSION) {
                    $ratio = $width / $height;
                    if ($ratio > 1) {
                        $newwidth = self::MAX_DIMENSION;
                        $newheight = max(1, (int)round(self::MAX_DIMENSION / $ratio));
                    } else {
                        $newheight = self::MAX_DIMENSION;
                        $newwidth = max(1, (int)round(self::MAX_DIMENSION * $ratio));
                    }
                }

                $newimg = imagecreatetruecolor($newwidth, $newheight);

                if ($mimetype === 'image/png' || $mimetype === 'image/webp') {
                    imagealphablending($newimg, false);
                    imagesavealpha($newimg, true);
                    $transparent = imagecolorallocatealpha($newimg, 255, 255, 255, 127);
                    imagefilledrectangle($newimg, 0, 0, $newwidth, $newheight, $transparent);
                }

                imagecopyresampled($newimg, $img, 0, 0, 0, 0, $newwidth, $newheight, $width, $height);

                ob_start();
                if ($mimetype === 'image/jpeg') {
                    imagejpeg($newimg, null, 80);
                } else if ($mimetype === 'image/png') {
                    imagepng($newimg, null, 8);
                } else if ($mimetype === 'image/webp') {
                    imagewebp($newimg, null, 80);
                }
                $optimizedcontent = ob_get_clean();

                imagedestroy($img);
                imagedestroy($newimg);

                if (strlen($optimizedcontent) < strlen($content) || $width > self::MAX_DIMENSION || $height > self::MAX_DIMENSION) {
                    $filerecord = [
                        'contextid' => $file->get_contextid(),
                        'component' => $file->get_component(),
                        'filearea'  => $file->get_filearea(),
                        'itemid'    => $file->get_itemid(),
                        'filepath'  => $file->get_filepath(),
                        'filename'  => $file->get_filename(),
                    ];

                    $file->delete();
                    $fs->create_file_from_string($filerecord, $optimizedcontent);
                }
            }
        }
    }

    /**
     * Sanitizes an SVG XML string using a strict element and attribute allowlist.
     * Returns null if the SVG is invalid or contains unsafe XML constructs.
     *
     * @param string $svgcontent
     * @return string|null
     */
    public static function sanitize_svg(string $svgcontent): ?string {
        $svgcontent = trim($svgcontent);
        if ($svgcontent === '' || strpos($svgcontent, "\0") !== false) {
            return null;
        }

        // Reject XML entity declarations (XXE / Billion Laughs protection).
        if (preg_match('/<!ENTITY/i', $svgcontent)) {
            return null;
        }

        // Strip XML processing instructions (e.g. xml-stylesheet) and DOCTYPE declarations.
        $svgcontent = preg_replace('/<\?(?!xml\b).*?\?>/is', '', $svgcontent);
        $svgcontent = preg_replace('/<!DOCTYPE[^>]*>/is', '', $svgcontent);
        if ($svgcontent === null || preg_match('/<!DOCTYPE/i', $svgcontent)) {
            return null;
        }

        $dom = new \DOMDocument();
        $prevuseerrors = libxml_use_internal_errors(true);
        $loaded = $dom->loadXML($svgcontent, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($prevuseerrors);

        if (!$loaded || !$dom->documentElement) {
            return null;
        }

        if (strtolower($dom->documentElement->localName ?? '') !== 'svg') {
            return null;
        }

        self::sanitize_svg_node($dom->documentElement);

        $cleanxml = $dom->saveXML($dom->documentElement);
        return ($cleanxml !== false && $cleanxml !== '') ? $cleanxml : null;
    }

    /**
     * Recursively sanitizes a DOMElement and its descendants in place.
     *
     * @param \DOMElement $element
     * @return void
     */
    private static function sanitize_svg_node(\DOMElement $element): void {
        $tagname = strtolower($element->localName ?? $element->nodeName);

        // Sanitize attributes on the current element.
        $attrstoremove = [];
        foreach ($element->attributes as $attr) {
            $attrname = strtolower($attr->nodeName);
            $localattr = strtolower($attr->localName ?? $attr->nodeName);
            $val = trim($attr->nodeValue);

            // Remove all event handlers (onload, onclick, onbegin, etc.).
            if (strpos($attrname, 'on') === 0 || strpos($localattr, 'on') === 0) {
                $attrstoremove[] = $attr;
                continue;
            }

            // Restrict href / xlink:href / src strictly.
            if ($localattr === 'href' || $localattr === 'src' || $attrname === 'xlink:href') {
                if ($tagname === 'image') {
                    if (!preg_match('/^data:image\/(png|jpeg|gif|webp);base64,[A-Za-z0-9+\/=\s]+$/', $val)) {
                        $attrstoremove[] = $attr;
                    }
                } else if (!preg_match('/^#[A-Za-z0-9._:-]+$/', $val)) {
                    $attrstoremove[] = $attr;
                }
                continue;
            }

            // Restrict animation attributes so they cannot animate href or bind to DOM events.
            if ($tagname === 'animate' || $tagname === 'animatetransform') {
                if ($localattr === 'attributename' && !in_array(strtolower($val), self::ALLOWED_ANIMATE_TARGET_ATTRS, true)) {
                    $attrstoremove[] = $attr;
                    continue;
                }
                if (
                    ($localattr === 'begin' || $localattr === 'end') &&
                    !preg_match('/^(indefinite|[0-9.]+(ms|s|min|h)?|\s|;|\+|-)+$/i', $val)
                ) {
                    $attrstoremove[] = $attr;
                    continue;
                }
            }

            // Sanitize inline style or presentation attributes containing url() or script schemes.
            $decodedval = html_entity_decode($val, ENT_QUOTES | ENT_XML1, 'UTF-8');
            $compactval = preg_replace('/[\s\x00-\x1f]+/', '', $decodedval);
            if (preg_match('/(javascript:|vbscript:|data:|expression\(|@import|-moz-binding|behavior:)/i', $compactval)) {
                $attrstoremove[] = $attr;
                continue;
            }
            if (preg_match_all('/url\(([^)]*)\)/i', $decodedval, $matches)) {
                foreach ($matches[1] as $urlref) {
                    $cleanref = trim($urlref, " \t\n\r\0\x0B'\"");
                    if (!preg_match('/^#[A-Za-z0-9._:-]+$/', $cleanref)) {
                        $attrstoremove[] = $attr;
                        break;
                    }
                }
            }
        }

        foreach ($attrstoremove as $attr) {
            if ($attr->namespaceURI) {
                $element->removeAttributeNS($attr->namespaceURI, $attr->localName);
            } else {
                $element->removeAttribute($attr->nodeName);
            }
        }

        // Traverse child nodes safely (snapshot array since nodes may be removed).
        $children = iterator_to_array($element->childNodes);
        foreach ($children as $child) {
            if ($child instanceof \DOMElement) {
                $childtag = strtolower($child->localName ?? $child->nodeName);
                if (!in_array($childtag, self::ALLOWED_SVG_ELEMENTS, true)) {
                    $element->removeChild($child);
                    continue;
                }
                if ($childtag === 'animate' || $childtag === 'animatetransform') {
                    $targetattr = strtolower(trim($child->getAttribute('attributeName')));
                    if ($targetattr === '' || !in_array($targetattr, self::ALLOWED_ANIMATE_TARGET_ATTRS, true)) {
                        $element->removeChild($child);
                        continue;
                    }
                }
                self::sanitize_svg_node($child);
            } else if ($child instanceof \DOMComment || $child instanceof \DOMProcessingInstruction) {
                $element->removeChild($child);
            }
        }
    }
}
