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
 * Spanish language strings for local_courseicons.
 *
 * @package    local_courseicons
 * @copyright  2026 EduPlugins Studio
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['actions'] = 'Acciones';
$string['activitytypes'] = 'Tipos de actividad';
$string['allsections'] = 'Todas las secciones';
$string['alltypes'] = 'Todos los tipos';
$string['bulkdelete'] = 'Restaurar seleccionados';
$string['bulkmode_same'] = 'Mismo icono para todas';
$string['bulkmode_same_desc'] = 'Aplica un único icono a las {$a} actividades seleccionadas.';
$string['bulkmode_sequence'] = 'Iconos en secuencia (por orden de selección)';
$string['bulkmode_sequence_desc'] = 'Asigna {$a} iconos diferentes siguiendo el orden en que seleccionaste las actividades.';
$string['bulkupload'] = 'Cambiar seleccionados';
$string['cachedef_course_css'] = 'Caché de CSS del curso';
$string['choosemodule'] = 'Selecciona una actividad para cambiar su icono';
$string['clearselection'] = 'Limpiar selección';
$string['courseicons:manage'] = 'Gestionar iconos de actividad personalizados';
$string['currenticon'] = 'Estado del icono';
$string['customiconpreview'] = 'Vista previa de icono personalizado';
$string['customized'] = 'Personalizado';
$string['default'] = 'Por defecto';
$string['defaulticons'] = 'Iconos por defecto';
$string['defaulticonscoursedesc'] = 'Configura un icono por defecto para todas las actividades de un tipo específico en este curso. Los iconos de actividades individuales sobrescribirán estos valores por defecto.';
$string['deletedefault'] = 'Eliminar icono por defecto';
$string['deleteicon'] = 'Eliminar icono personalizado y volver al original';
$string['deleteiconconfirm'] = '¿Estás seguro de que deseas eliminar este icono personalizado? Volverá a mostrarse el icono por defecto de Moodle.';
$string['deleteselectedconfirm'] = '¿Estás seguro de que deseas eliminar los iconos personalizados de las actividades seleccionadas?';
$string['editicon'] = 'Cambiar icono';
$string['globalicons'] = 'Iconos globales por defecto';
$string['globaliconsdesc'] = 'Configura un icono por defecto para todas las actividades de un tipo específico en todo el sitio Moodle. Los iconos específicos del curso o de la actividad sobrescribirán estos valores globales.';
$string['globalmanage'] = 'Configuración global de iconos';
$string['globalmanage_help'] = 'Gestiona los iconos por defecto a nivel global para todos los cursos.';
$string['iconhierarchy'] = 'Jerarquía de prioridad de iconos';
$string['iconhierarchy_desc'] = 'Cuando se muestra una actividad en un curso, el plugin buscará un icono personalizado en el siguiente orden:<ol class="mt-2 mb-0"><li><strong>Icono Individual:</strong> Configurado por un profesor para una actividad específica en su curso.</li><li><strong>Icono por Defecto del Curso:</strong> Configurado por un profesor para todas las actividades de ese tipo en su curso.</li><li><strong>Icono Global por Defecto:</strong> Configurado aquí por el administrador para todo el sitio.</li><li><strong>Por Defecto de Moodle:</strong> El icono original si no se configuró ninguno de los anteriores.</li></ol>';
$string['individualicons'] = 'Iconos individuales';
$string['manageicons'] = 'Personalizar iconos de actividades';
$string['manageicons_help'] = 'Sube archivos SVG, PNG, JPG o GIF para reemplazar los iconos por defecto de Moodle en las actividades de tu curso.';
$string['modulename'] = 'Nombre de la actividad';
$string['movedown'] = 'Mover después';
$string['moveup'] = 'Mover antes';
$string['nodefaults'] = 'No hay iconos por defecto configurados para este curso.';
$string['noiconassigned'] = 'Sin icono asignado';
$string['noiconsfound'] = 'No se encontraron iconos que coincidan.';
$string['pluginname'] = 'Iconos de Actividad del Curso';
$string['preview'] = 'Vista previa';
$string['privacy:metadata'] = 'El plugin Iconos de Actividad del Curso no almacena ningún dato personal.';
$string['removesloticon'] = 'Quitar icono de este turno';
$string['savechanges'] = 'Guardar cambios';
$string['searchactivities'] = 'Buscar actividades...';
$string['searchlibrary'] = 'Buscar en la biblioteca...';
$string['section'] = 'Sección';
$string['selectfromlibrary'] = 'Elegir de la biblioteca';
$string['sequencecountmismatch'] = 'Debes asignar exactamente {$a->expected} iconos (actualmente hay {$a->actual}).';
$string['sequencehintlibrary'] = 'Haz clic en los iconos de abajo en orden. Pulsa un turno arriba para cambiarlo.';
$string['sequencehintupload'] = 'Sube {$a} archivos abajo y usa las flechas para ajustar el orden.';
$string['sequenceinvalidicon'] = 'Uno o más iconos seleccionados de la biblioteca no son válidos.';
$string['sequenceorderheading'] = 'Orden de asignación';
$string['sequenceprogress'] = '{$a->actual} / {$a->expected} iconos asignados';
$string['setdefaulticon'] = 'Establecer icono por defecto';
$string['sortbyname'] = 'Ordenar por nombre (1, 2, 3...)';
$string['successdeleted'] = 'El icono personalizado ha sido eliminado.';
$string['successupdated'] = 'El icono de la actividad ha sido actualizado correctamente.';
$string['uploadcustom'] = 'Subir archivo personalizado';
$string['uploaddefaulticon'] = 'Subir icono por defecto para: {$a}';
$string['uploadicon'] = 'Icono SVG/Imagen/GIF para: {$a}';
$string['uploadiconbulk'] = 'Subir icono SVG/Imagen/GIF para {$a} actividades seleccionadas';
$string['waitingforfile'] = 'Esperando archivo subido...';
