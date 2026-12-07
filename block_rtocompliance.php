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
 * RTO Compliance Dashboard block.
 *
 * Surfaces tier-aware quick links to the local_rtocompliance plugin so managers
 * and trainers can launch the dashboard from /my (Moodle Dashboard) and the
 * site front page without hunting through Site Administration.
 *
 * Tiers (resolved by local_rtocompliance_user_role()):
 *   siteadmin / manager → full set of management links
 *   trainer             → trainer dashboard + own certificates
 *   student             → block renders nothing (returns empty content)
 *
 * @package    block_rtocompliance
 * @copyright  2026 AI Grader <support@lmshostingservices.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Block rtocompliance.
 *
 * @package    block_rtocompliance
 */
class block_rtocompliance extends block_base {
    /**
     * Init.
     */
    public function init() {
        $this->title = get_string('blocktitle', 'block_rtocompliance');
    }

    /**
     * Instance allow multiple.
     */
    public function instance_allow_multiple() {
        return false;
    }

    /**
     * Has config.
     */
    public function has_config() {
        return false;
    }

    /**
     * Applicable formats.
     */
    public function applicable_formats() {
        return [
            'all'        => false,
            'my'         => true,
            'site-index' => true,
            'admin'      => true,
            'course'     => true,
        ];
    }

    /**
     * Get content.
     */
    public function get_content() {
        global $CFG, $OUTPUT, $USER;

        if ($this->content !== null) {
            return $this->content;
        }

        $this->content         = new stdClass();
        $this->content->text   = '';
        $this->content->footer = '';

        if (!isloggedin() || isguestuser()) {
            return $this->content;
        }

        $isadmin = is_siteadmin();

        // Hard dependency on local_rtocompliance — if the local plugin isn't
        // installed (or has been uninstalled), show a clear message to admins
        // rather than a mysterious blank block.
        $libpath = $CFG->dirroot . '/local/rtocompliance/lib.php';
        if (!file_exists($libpath)) {
            if ($isadmin) {
                $this->content->text = html_writer::tag(
                    'p',
                    get_string('plugin_missing', 'block_rtocompliance'),
                    ['class' => 'alert alert-warning small m-0 p-2']
                );
            }
            return $this->content;
        }
        require_once($libpath);

        if (!function_exists('local_rtocompliance_user_role')) {
            if ($isadmin) {
                $this->content->text = html_writer::tag(
                    'p',
                    get_string('plugin_outdated', 'block_rtocompliance'),
                    ['class' => 'alert alert-warning small m-0 p-2']
                );
            }
            return $this->content;
        }

        $role = local_rtocompliance_user_role();

        // Safety net: site admins always get the admin view even if
        // capability mapping causes role detection to fall through to 'student'.
        if ($role === 'student' && $isadmin) {
            $role = 'siteadmin';
        }

        if ($role === 'student') {
            // V4.9.108 STUDENT-DOC-REPOSITORY — Students see My Documents & Certificates + My Certificates links.
            $html  = html_writer::start_tag('ul', ['class' => 'block_rtocompliance-links list-unstyled m-0']);

            $docsicon = $this->render_icon('folder-open');
            $html .= html_writer::tag(
                'li',
                html_writer::link(
                    new moodle_url('/local/rtocompliance/mydocs.php'),
                    $docsicon . html_writer::tag(
                        'span',
                        get_string('mydocuments', 'local_rtocompliance'),
                        ['class' => 'block_rtocompliance-label']
                    ),
                    ['class' => 'block_rtocompliance-link']
                )
            );

            $certicon = $this->render_icon('award');
            $html .= html_writer::tag(
                'li',
                html_writer::link(
                    new moodle_url('/local/rtocompliance/mycerts.php'),
                    $certicon . html_writer::tag(
                        'span',
                        get_string('mycertificates', 'local_rtocompliance'),
                        ['class' => 'block_rtocompliance-label']
                    ),
                    ['class' => 'block_rtocompliance-link']
                )
            );

            $html .= html_writer::end_tag('ul');
            $this->content->text = $html;
            return $this->content;
        }

        $links = $this->get_links_for_role($role);
        if (empty($links)) {
            $this->content->text = html_writer::tag(
                'p',
                get_string('no_access', 'block_rtocompliance'),
                ['class' => 'text-muted small']
            );
            return $this->content;
        }

        $html  = html_writer::start_tag('ul', ['class' => 'block_rtocompliance-links list-unstyled m-0']);
        foreach ($links as $link) {
            $iconhtml = $this->render_icon($link['icon']);
            $html .= html_writer::tag(
                'li',
                html_writer::link($link['url'], $iconhtml . html_writer::tag(
                    'span',
                    $link['label'],
                    ['class' => 'block_rtocompliance-label']
                ), [
                    'class' => 'block_rtocompliance-link',
                ]),
                []
            );
        }
        $html .= html_writer::end_tag('ul');

        $this->content->text = $html;

        return $this->content;
    }

    /**
     * Build the link list for the calling user's role tier.  All URLs point at
     * pages that the local_rtocompliance plugin already enforces capability
     * checks on, so there's no risk of leaking access here — the block is just
     * a discoverability shortcut.
     *
     * @param string $role
     * @return array
     */
    private function get_links_for_role(string $role): array {
        if ($role === 'trainer') {
            return [
                [
                    'label' => get_string('link_trainer_dashboard', 'block_rtocompliance'),
                    'url'   => new moodle_url('/local/rtocompliance/trainer_dashboard.php'),
                    'icon'  => 'graduation-cap',
                ],
                [
                    'label' => get_string('link_students', 'block_rtocompliance'),
                    'url'   => new moodle_url('/local/rtocompliance/students.php'),
                    'icon'  => 'users',
                ],
                [
                    'label' => get_string('link_results', 'block_rtocompliance'),
                    'url'   => new moodle_url('/local/rtocompliance/qualbuilder_results.php'),
                    'icon'  => 'clipboard-check',
                ],
                [
                    'label' => get_string('link_surveys', 'block_rtocompliance'),
                    'url'   => new moodle_url('/local/rtocompliance/surveys.php'),
                    'icon'  => 'file-text',
                ],
                [
                    'label' => get_string('link_my_certs', 'block_rtocompliance'),
                    'url'   => new moodle_url('/local/rtocompliance/mycerts.php'),
                    'icon'  => 'award',
                ],
            ];
        }

        // Siteadmin OR manager — full quick-link set, ordered to match the
        // existing Site Administration → RTO Compliance tree in settings.php.
        return [
            [
                'label' => get_string('link_dashboard', 'block_rtocompliance'),
                'url'   => new moodle_url('/local/rtocompliance/index.php'),
                'icon'  => 'home',
            ],
            [
                'label' => get_string('link_students', 'block_rtocompliance'),
                'url'   => new moodle_url('/local/rtocompliance/students.php'),
                'icon'  => 'users',
            ],
            [
                'label' => get_string('link_qualbuilder', 'block_rtocompliance'),
                'url'   => new moodle_url('/local/rtocompliance/qualbuilder.php'),
                'icon'  => 'graduation-cap',
            ],
            [
                'label' => get_string('link_results', 'block_rtocompliance'),
                'url'   => new moodle_url('/local/rtocompliance/qualbuilder_results.php'),
                'icon'  => 'clipboard-check',
            ],
            [
                'label' => get_string('link_certificates', 'block_rtocompliance'),
                'url'   => new moodle_url('/local/rtocompliance/certificates.php'),
                'icon'  => 'award',
            ],
            [
                'label' => get_string('link_trainers', 'block_rtocompliance'),
                'url'   => new moodle_url('/local/rtocompliance/trainers.php'),
                'icon'  => 'user-check',
            ],
            [
                'label' => get_string('link_surveys', 'block_rtocompliance'),
                'url'   => new moodle_url('/local/rtocompliance/surveys.php'),
                'icon'  => 'file-text',
            ],
            [
                'label' => get_string('link_reports', 'block_rtocompliance'),
                'url'   => new moodle_url('/local/rtocompliance/reports.php'),
                'icon'  => 'download',
            ],
        ];
    }

    /**
     * Inline SVG icons (Lucide-style, currentColor stroke) so we don't have to
     * load a separate icon font or AMD module just for this block.
     *
     * @param string $name
     * @return string
     */
    private function render_icon(string $name): string {
        $icons = [
            'home'            => '<path d="M3 9.5 12 3l9 6.5V21a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1z"/>',
            'users'           => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7"' .
                ' r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
            'graduation-cap'  => '<path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c0 2 2 3 6 3s6-1 6-3v-5"/>',
            'clipboard-check' => '<rect x="8" y="2" width="8" height="4" rx="1" ry="1"/><path d="M16 4h2a2 2 0' .
                ' 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="m9 14 2 2 4-4"/>',
            'award'           => '<circle cx="12" cy="8" r="6"/><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/>',
            'user-check'      => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7"' .
                ' r="4"/><polyline points="16 11 18 13 22 9"/>',
            'file-text'       => '<path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5' .
                ' 2z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16"' .
                ' y1="17" x2="8" y2="17"/><line x1="10" y1="9" x2="8" y2="9"/>',
            'download'        => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10' .
                ' 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>',
        ];
        $body = $icons[$name] ?? $icons['file-text'];
        return '<svg class="block_rtocompliance-icon" xmlns="http://www.w3.org/2000/svg" width="16" height="16"' .
            ' viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"' .
            ' stroke-linejoin="round" aria-hidden="true">' . $body . '</svg>';
    }
}
