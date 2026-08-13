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
 * RTO Compliance Dashboard block version information.
 *
 * @package    block_rtocompliance
 * @copyright  2026 AI Grader <support@lmshostingservices.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$plugin->component = 'block_rtocompliance';
$plugin->version   = 2026050800;
$plugin->requires  = 2022112800; // Moodle 4.1+
$plugin->maturity  = MATURITY_STABLE;
$plugin->release   = '1.0.6'; // Fixed ZIP packaging — top-level directory now correctly named rtocompliance/ to comply with Moodle block plugin naming requirements.
$plugin->supported = [401, 500]; // Moodle 4.1 to 5.0
$plugin->dependencies = [
    'local_rtocompliance' => 2026050500127, // requires local_rtocompliance v4.4.47+
];
