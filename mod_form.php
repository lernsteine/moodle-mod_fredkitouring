<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Settings form: the wish for a new one, a change request for an existing one.
 *
 * @package    mod_fredkitouring
 * @copyright  2026 LERNSTEINE
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/course/moodleform_mod.php');

/**
 * Settings form.
 */
class mod_fredkitouring_mod_form extends moodleform_mod {
    /**
     * Define the form.
     */
    public function definition() {
        $mform = $this->_form;
        $mform->addElement('header', 'general', get_string('general', 'form'));

        $mform->addElement('text', 'name', get_string('name'), ['size' => '64']);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');
        $mform->addHelpButton('name', 'name', 'mod_fredkitouring');

        if (!\mod_fredkitouring\ai::available()) {
            $mform->addElement('static', 'noai', '', get_string('noai', 'mod_fredkitouring'));
        }
        if ($this->_instance) {
            $mform->addElement(
                'static',
                'wishshown',
                get_string('wish', 'mod_fredkitouring'),
                s($this->current->wish ?? '')
            );
            $mform->addElement('textarea', 'change', get_string('change', 'mod_fredkitouring'), ['rows' => 4, 'cols' => 80]);
            $mform->setType('change', PARAM_TEXT);
            $mform->addHelpButton('change', 'change', 'mod_fredkitouring');
        } else {
            $mform->addElement(
                'textarea',
                'wish',
                get_string('wish', 'mod_fredkitouring'),
                ['rows' => 5, 'cols' => 80, 'placeholder' => get_string('wishplaceholder', 'mod_fredkitouring')]
            );
            $mform->setType('wish', PARAM_TEXT);
            $mform->addHelpButton('wish', 'wish', 'mod_fredkitouring');
            if (\mod_fredkitouring\ai::available()) {
                $mform->addRule('wish', null, 'required', null, 'client');
            }
        }

        $this->standard_grading_coursemodule_elements();
        if (!$this->_instance) {
            $mform->setDefault('grade', 0);
        }
        $mform->addElement('advcheckbox', 'gradeself', get_string('gradeself', 'mod_fredkitouring'));
        $mform->addHelpButton('gradeself', 'gradeself', 'mod_fredkitouring');
        $mform->hideIf('gradeself', 'grade[modgrade_type]', 'eq', 'none');

        $this->standard_coursemodule_elements();
        $this->add_action_buttons();
    }

    /**
     * Check the form: wishes give points, no scales.
     *
     * @param array $data Data.
     * @param array $files Files.
     * @return array Errors.
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        if (isset($data['grade']) && $data['grade'] < 0) {
            $errors['grade'] = get_string('error:noscale', 'mod_fredkitouring');
        }
        return $errors;
    }
}
