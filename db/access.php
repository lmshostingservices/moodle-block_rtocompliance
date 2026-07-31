<?php
/**
 * RTO Compliance Dashboard block capabilities.
 *
 * @package    block_rtocompliance
 * @copyright  2026 AI Grader <support@lmshostingservices.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$capabilities = [

    // Add to /my (Dashboard) — every authenticated user can choose to add the block
    // to their personal Dashboard.  The block itself renders nothing if the calling
    // user has no RTO Compliance capabilities (student tier), so this is safe.
    'block/rtocompliance:myaddinstance' => [
        'captype' => 'write',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => [
            'user' => CAP_ALLOW,
        ],
        'clonepermissionsfrom' => 'moodle/my:manageblocks',
    ],

    // Add to a course / site index / front page — restricted to staff who can
    // legitimately put a management block on a course page.
    'block/rtocompliance:addinstance' => [
        'captype' => 'write',
        'contextlevel' => CONTEXT_BLOCK,
        'archetypes' => [
            'editingteacher' => CAP_ALLOW,
            'manager' => CAP_ALLOW,
        ],
        'clonepermissionsfrom' => 'moodle/site:manageblocks',
    ],
];
