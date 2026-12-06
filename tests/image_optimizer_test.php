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
 * Unit tests for image_optimizer in local_courseicons.
 *
 * @package    local_courseicons
 * @category   test
 * @copyright  2026 EduPlugins Studio
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_courseicons;

/**
 * Unit tests for the SVG sanitizer and raster image optimizer.
 *
 * @package    local_courseicons
 * @category   test
 * @copyright  2026 EduPlugins Studio
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_courseicons\image_optimizer
 */
final class image_optimizer_test extends \advanced_testcase {
    /**
     * Ensures every SVG bundled in pix/library survives strict allowlist sanitization.
     */
    public function test_bundled_library_svgs_survive_sanitization(): void {
        global $CFG;

        $librarydir = $CFG->dirroot . '/local/courseicons/pix/library';
        $svgfiles = glob($librarydir . '/*.svg');
        $this->assertNotEmpty($svgfiles);

        foreach ($svgfiles as $svgpath) {
            $raw = file_get_contents($svgpath);
            $this->assertNotFalse($raw);
            $sanitized = image_optimizer::sanitize_svg($raw);
            $this->assertNotNull($sanitized, 'Bundled SVG failed sanitization: ' . basename($svgpath));
            $this->assertStringContainsString('<svg', $sanitized);
        }
    }

    /**
     * Ensures scripts, event handlers, unsafe animations, and external references are stripped.
     */
    public function test_sanitize_svg_strips_unsafe_constructs(): void {
        $malicious = <<<'SVG'
<?xml version="1.0" encoding="UTF-8"?>
<?xml-stylesheet type="text/xsl" href="https://evil.example/xss.xsl"?>
<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" onload="alert(1)" viewBox="0 0 24 24">
    <defs>
        <linearGradient id="safe-grad"><stop offset="0%" stop-color="#000"/></linearGradient>
    </defs>
    <script>alert('xss')</script>
    <foreignObject><div>html</div></foreignObject>
    <set attributeName="onload" to="alert(1)"/>
    <use href="https://evil.example/sprite.svg#payload"/>
    <use href="#safe-grad"/>
    <rect width="24" height="24" fill="url(#safe-grad)" onclick="evil()" style="fill: url(https://evil.example/track.svg)"/>
    <circle cx="12" cy="12" r="5" style="fill: url(#safe-grad)">
        <animate attributeName="href" values="javascript:alert(1)"/>
        <animate attributeName="opacity" values="0;1" dur="1s" begin="click"/>
        <animate attributeName="opacity" values="0;1" dur="1s" begin="0s"/>
    </circle>
</svg>
SVG;

        $clean = image_optimizer::sanitize_svg($malicious);
        $this->assertNotNull($clean);
        $this->assertStringNotContainsString('<script', $clean);
        $this->assertStringNotContainsString('xml-stylesheet', $clean);
        $this->assertStringNotContainsString('foreignObject', $clean);
        $this->assertStringNotContainsString('<set', $clean);
        $this->assertStringNotContainsString('onload', $clean);
        $this->assertStringNotContainsString('onclick', $clean);
        $this->assertStringNotContainsString('evil.example', $clean);
        $this->assertStringNotContainsString('javascript:', $clean);
        $this->assertStringNotContainsString('begin="click"', $clean);
        $this->assertStringContainsString('href="#safe-grad"', $clean);
        $this->assertStringContainsString('attributeName="opacity"', $clean);
    }

    /**
     * Ensures XXE entities, non-SVG roots, empty payloads, and null bytes are rejected.
     */
    public function test_sanitize_svg_rejects_invalid_or_xxe_documents(): void {
        $xxe = '<!DOCTYPE svg [<!ENTITY xxe SYSTEM "file:///etc/passwd">]><svg xmlns="http://www.w3.org/2000/svg">&xxe;</svg>';
        $this->assertNull(image_optimizer::sanitize_svg($xxe));
        $this->assertNull(image_optimizer::sanitize_svg('<html><body>not an svg</body></html>'));
        $this->assertNull(image_optimizer::sanitize_svg(''));
        $this->assertNull(image_optimizer::sanitize_svg("<svg xmlns=\"http://www.w3.org/2000/svg\">\0</svg>"));
    }

    /**
     * Ensures raster images exceeding MAX_DIMENSION are resized and invalid SVGs are removed from storage.
     */
    public function test_optimize_area_files_resizes_png_and_removes_invalid_svg(): void {
        $this->resetAfterTest(true);

        $course = $this->getDataGenerator()->create_course();
        $context = \context_course::instance($course->id);
        $fs = get_file_storage();

        $img = imagecreatetruecolor(600, 300);
        ob_start();
        imagepng($img);
        $pngbytes = ob_get_clean();
        unset($img);

        $fs->create_file_from_string([
            'contextid' => $context->id,
            'component' => 'local_courseicons',
            'filearea' => 'defaulticon',
            'itemid' => 1,
            'filepath' => '/',
            'filename' => 'wide.png',
        ], $pngbytes);

        image_optimizer::optimize_area_files($context->id, 'local_courseicons', 'defaulticon', 1);

        $files = $fs->get_area_files($context->id, 'local_courseicons', 'defaulticon', 1, 'id', false);
        $this->assertCount(1, $files);
        $optimized = reset($files);
        $dims = getimagesizefromstring($optimized->get_content());
        $this->assertNotFalse($dims);
        $this->assertSame(image_optimizer::MAX_DIMENSION, $dims[0]);
        $this->assertSame(128, $dims[1]);

        $fs->create_file_from_string([
            'contextid' => $context->id,
            'component' => 'local_courseicons',
            'filearea' => 'defaulticon',
            'itemid' => 2,
            'filepath' => '/',
            'filename' => 'broken.svg',
        ], '<html>not svg</html>');

        image_optimizer::optimize_area_files($context->id, 'local_courseicons', 'defaulticon', 2);
        $remaining = $fs->get_area_files($context->id, 'local_courseicons', 'defaulticon', 2, 'id', false);
        $this->assertEmpty($remaining);
    }
}
