<?php
/**
 * RTO Compliance Dashboard block version information.
 *
 * @package    block_rtocompliance
 * @copyright  2026 AI Grader <support@lmshostingservices.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$plugin->component = 'block_rtocompliance';
$plugin->version   = 2026050800005;
$plugin->requires  = 2022112800; // Moodle 4.1+
$plugin->maturity  = MATURITY_STABLE;
$plugin->release   = '1.0.5'; // Fixed ZIP packaging — top-level directory now correctly named rtocompliance/ to comply with Moodle block plugin naming requirements.
$plugin->supported = [401, 500]; // Moodle 4.1 to 5.0
$plugin->dependencies = [
    'local_rtocompliance' => 2026050500127, // requires local_rtocompliance v4.4.47+
];
