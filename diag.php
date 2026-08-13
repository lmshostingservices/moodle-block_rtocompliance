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
 * RTO Compliance Block — Role Detection Diagnostic
 *
 * Shows exactly why a user sees a blank block: walks through every step of
 * local_rtocompliance_user_role() and reports each check as PASS/FAIL/INFO
 * with the data that drove the decision.
 *
 * Access: site admins only (redirects everyone else).
 * URL:    /blocks/rtocompliance/diag.php
 *         /blocks/rtocompliance/diag.php?userid=123   (inspect another user)
 *
 * @package    block_rtocompliance
 * @copyright  2026 AI Grader <support@lmshostingservices.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

require_login();
require_capability('moodle/site:config', context_system::instance());

$targetuserid = optional_param('userid', 0, PARAM_INT);
$PAGE->set_url(new moodle_url('/blocks/rtocompliance/diag.php', $targetuserid ? ['userid' => $targetuserid] : []));
$PAGE->set_context(context_system::instance());
$PAGE->set_title('RTO Compliance Block — Diagnostic');
$PAGE->set_heading('RTO Compliance Block — Role Detection Diagnostic');

// ── Resolve target user ────────────────────────────────────────────────────
if ($targetuserid && $targetuserid !== (int)$USER->id) {
    $targetuser = $DB->get_record('user', ['id' => $targetuserid, 'deleted' => 0]);
    if (!$targetuser) {
        $targetuser = $USER;
        $targetuserid = (int)$USER->id;
    }
} else {
    $targetuser   = $USER;
    $targetuserid = (int)$USER->id;
}

// ── Helpers ────────────────────────────────────────────────────────────────
function rto_diag_row(string $label, string $status, string $detail): string {
    $colours = ['PASS' => '#1a7f37', 'FAIL' => '#cf222e', 'INFO' => '#0550ae', 'WARN' => '#9a6700'];
    $bg      = ['PASS' => '#dafbe1', 'FAIL' => '#ffebe9', 'INFO' => '#ddf4ff', 'WARN' => '#fff8c5'];
    $c  = $colours[$status] ?? '#555';
    $b  = $bg[$status]      ?? '#f6f8fa';
    return '<tr style="border-bottom:1px solid #d0d7de">'
         . '<td style="padding:8px 12px;font-weight:600;white-space:nowrap">' . htmlspecialchars($label) . '</td>'
         . '<td style="padding:8px 12px;text-align:center">'
         .   '<span style="display:inline-block;padding:2px 10px;border-radius:12px;font-size:12px;font-weight:700;background:' . $b . ';color:' . $c . '">' . $status . '</span>'
         . '</td>'
         . '<td style="padding:8px 12px;font-family:monospace;font-size:13px;word-break:break-all">' . $detail . '</td>'
         . '</tr>';
}

function rto_diag_section(string $title): string {
    return '<tr><td colspan="3" style="padding:14px 12px 6px;font-size:15px;font-weight:700;'
         . 'background:#f6f8fa;border-top:2px solid #d0d7de;border-bottom:1px solid #d0d7de">'
         . htmlspecialchars($title) . '</td></tr>';
}

// ── Run diagnostics ────────────────────────────────────────────────────────
$rows      = [];
$finalrole = 'student';

// Section 1 — Target user
$rows[] = rto_diag_section('1. Target user being inspected');
$rows[] = rto_diag_row('User ID',       'INFO', (string)$targetuser->id);
$rows[] = rto_diag_row('Username',      'INFO', htmlspecialchars($targetuser->username));
$rows[] = rto_diag_row('Full name',     'INFO', htmlspecialchars(fullname($targetuser)));
$rows[] = rto_diag_row('Email',         'INFO', htmlspecialchars($targetuser->email));
$rows[] = rto_diag_row('Auth method',   'INFO', htmlspecialchars($targetuser->auth));
$rows[] = rto_diag_row('Inspecting as', 'INFO', 'Site admin — ' . htmlspecialchars(fullname($USER)));

// Section 2 — local_rtocompliance lib
$rows[] = rto_diag_section('2. local_rtocompliance lib availability');
$libpath = $CFG->dirroot . '/local/rtocompliance/lib.php';
if (!file_exists($libpath)) {
    $rows[] = rto_diag_row('lib.php exists', 'FAIL', 'NOT FOUND at ' . $libpath . ' — block cannot function');
    $libOk = false;
} else {
    require_once($libpath);
    $rows[] = rto_diag_row('lib.php exists', 'PASS', $libpath);
    $libOk  = true;
}
$fnExists = function_exists('local_rtocompliance_user_role');
$rows[] = rto_diag_row('local_rtocompliance_user_role() exists', $fnExists ? 'PASS' : 'FAIL',
    $fnExists ? 'Function found' : 'Function missing — local_rtocompliance may be outdated');

// Section 3 — Step-by-step role detection (mirrors the function exactly)
$rows[] = rto_diag_section('3. Role detection — step-by-step (mirrors local_rtocompliance_user_role)');

// Check: logged in / guest
$loggedin = isloggedin();
$guest    = isguestuser($targetuser);
$rows[] = rto_diag_row('isloggedin()', $loggedin ? 'PASS' : 'FAIL', $loggedin ? 'Yes' : 'No — would return student');
$rows[] = rto_diag_row('isguestuser()', $guest ? 'FAIL' : 'PASS', $guest ? 'Yes — would return student' : 'No');

// Check: siteadmin
// Use is_siteadmin with target user id
$sysadmin = is_siteadmin($targetuser->id);
$rows[] = rto_diag_row('is_siteadmin()', $sysadmin ? 'PASS' : 'INFO',
    $sysadmin ? 'YES → role = siteadmin (stop)' : 'No → continue to next check');
if ($sysadmin) { $finalrole = 'siteadmin'; }

// Check: manage / viewall capability at system context
$sysctx    = context_system::instance();
$canManage = has_capability('local/rtocompliance:manage',  $sysctx, $targetuser);
$canViewall= has_capability('local/rtocompliance:viewall', $sysctx, $targetuser);
$rows[] = rto_diag_row('local/rtocompliance:manage @ system',  $canManage  ? 'PASS' : 'INFO',
    $canManage  ? 'YES → role = manager (stop)' : 'No');
$rows[] = rto_diag_row('local/rtocompliance:viewall @ system', $canViewall ? 'PASS' : 'INFO',
    $canViewall ? 'YES → role = manager (stop)' : 'No');
if (!$sysadmin && ($canManage || $canViewall)) { $finalrole = 'manager'; }

// Check: viewtrainer at system context
$canViewtrainer = has_capability('local/rtocompliance:viewtrainer', $sysctx, $targetuser);
$rows[] = rto_diag_row('local/rtocompliance:viewtrainer @ system', $canViewtrainer ? 'PASS' : 'INFO',
    $canViewtrainer ? 'YES → role = trainer (stop)' : 'No → continue to archetype fallback');
if (!$sysadmin && !$canManage && !$canViewall && $canViewtrainer) { $finalrole = 'trainer'; }

// Section 4 — Archetype fallback (the part most likely to fail)
$rows[] = rto_diag_section('4. Archetype fallback — editingteacher / teacher role assignments');

$teacherroleids = $DB->get_fieldset_select('role', 'id',
    "archetype IN ('editingteacher', 'teacher')");
if (empty($teacherroleids)) {
    $rows[] = rto_diag_row('Moodle teacher-archetype roles exist', 'WARN',
        'No roles with archetype editingteacher or teacher found in this Moodle instance');
} else {
    $rolenames = $DB->get_records_list('role', 'id', $teacherroleids, '', 'id,shortname,name,archetype');
    $rnList    = implode(', ', array_map(fn($r) => "{$r->shortname} ({$r->archetype})", $rolenames));
    $rows[] = rto_diag_row('Teacher-archetype role IDs', 'INFO', $rnList);

    // Get ALL assignments for this user regardless of contextlevel — so we can
    // show exactly which ones are caught vs missed by the >= 50 restriction.
    list($insql, $params) = $DB->get_in_or_equal($teacherroleids);
    $params[] = (int)$targetuser->id;
    $allassignments = $DB->get_records_sql(
        "SELECT ra.id, ra.roleid, ra.contextid, ctx.contextlevel, ctx.instanceid,
                r.shortname AS roleshortname, r.archetype
           FROM {role_assignments} ra
           JOIN {context} ctx ON ctx.id = ra.contextid
           JOIN {role} r      ON r.id   = ra.roleid
          WHERE ra.roleid $insql
            AND ra.userid = ?
          ORDER BY ctx.contextlevel ASC",
        $params
    );

    $ctxLevelNames = [
        10 => 'SYSTEM',
        30 => 'USER',
        40 => 'CATEGORY',
        50 => 'COURSE',
        70 => 'MODULE',
        80 => 'BLOCK',
    ];

    if (empty($allassignments)) {
        $rows[] = rto_diag_row('Role assignments found', 'FAIL',
            'User has NO editingteacher/teacher archetype role assignments anywhere in Moodle. '
          . 'This is why role = student. Either assign the local/rtocompliance:viewtrainer capability, '
          . 'or enrol the user in a course with an editingteacher/teacher role.');
    } else {
        foreach ($allassignments as $ra) {
            $lvl     = (int)$ra->contextlevel;
            $lvlName = $ctxLevelNames[$lvl] ?? "LEVEL_{$lvl}";
            $caught  = $lvl >= 50;
            // Try to get a human-readable name for the context instance
            $ctxname = '';
            if ($lvl === 50) {
                $course = $DB->get_record('course', ['id' => $ra->instanceid], 'id,fullname', IGNORE_MISSING);
                $ctxname = $course ? ' [' . htmlspecialchars($course->fullname) . ']' : '';
            } elseif ($lvl === 40) {
                $cat = $DB->get_record('course_categories', ['id' => $ra->instanceid], 'id,name', IGNORE_MISSING);
                $ctxname = $cat ? ' [' . htmlspecialchars($cat->name) . ']' : '';
            }
            $rows[] = rto_diag_row(
                "Assignment: {$ra->roleshortname} @ {$lvlName}{$ctxname}",
                $caught ? 'PASS' : 'FAIL',
                $caught
                    ? "contextlevel={$lvl} ≥ 50 → CAUGHT by fallback → role = trainer"
                    : "contextlevel={$lvl} < 50 → MISSED by fallback (bug: query uses ctx.contextlevel >= 50). "
                    . "FIX: change to ctx.contextlevel >= 10 in local_rtocompliance_user_role() or assign "
                    . "local/rtocompliance:viewtrainer at system level."
            );
            if ($caught && $finalrole === 'student') { $finalrole = 'trainer'; }
        }
    }
}

// Section 5 — All role assignments (any archetype) for visibility
$rows[] = rto_diag_section('5. ALL role assignments for this user (any role, any context)');
$allroles = $DB->get_records_sql(
    "SELECT ra.id, ra.roleid, ra.contextid, ctx.contextlevel, ctx.instanceid,
            r.shortname, r.name, r.archetype
       FROM {role_assignments} ra
       JOIN {context} ctx ON ctx.id = ra.contextid
       JOIN {role} r      ON r.id   = ra.roleid
      WHERE ra.userid = ?
      ORDER BY ctx.contextlevel ASC, r.shortname ASC",
    [(int)$targetuser->id]
);
$ctxLevelNames2 = [10=>'SYSTEM',30=>'USER',40=>'CATEGORY',50=>'COURSE',70=>'MODULE',80=>'BLOCK'];
if (empty($allroles)) {
    $rows[] = rto_diag_row('Role assignments', 'WARN', 'User has no role assignments at all');
} else {
    foreach ($allroles as $ra) {
        $lvl = (int)$ra->contextlevel;
        $lvlName = $ctxLevelNames2[$lvl] ?? "LEVEL_{$lvl}";
        $rows[] = rto_diag_row(
            "{$ra->shortname} @ {$lvlName}",
            'INFO',
            "role={$ra->shortname}, archetype={$ra->archetype}, contextlevel={$lvl}, contextid={$ra->contextid}"
        );
    }
}

// Section 6 — RTO Compliance capabilities at system context
$rows[] = rto_diag_section('6. local/rtocompliance capabilities at system context (for target user)');
$rtocaps = ['local/rtocompliance:manage','local/rtocompliance:viewall','local/rtocompliance:viewtrainer','local/rtocompliance:viewown'];
foreach ($rtocaps as $cap) {
    $has = has_capability($cap, $sysctx, $targetuser);
    $rows[] = rto_diag_row($cap, $has ? 'PASS' : 'INFO', $has ? 'Has this capability' : 'Does NOT have this capability');
}

// Section 7 — Summary and fix
$rows[] = rto_diag_section('7. Summary');
$rows[] = rto_diag_row('Final detected role', in_array($finalrole, ['siteadmin','manager','trainer']) ? 'PASS' : 'FAIL',
    strtoupper($finalrole));

$fixmsg = match($finalrole) {
    'siteadmin' => 'User is a site admin — block should show admin links.',
    'manager'   => 'User has manager-level capability — block should show manager links.',
    'trainer'   => 'User has trainer-level role or capability — block should show trainer links.',
    default     => 'Role fell through to "student" → block renders blank. Fix options: '
                 . '(A) Assign local/rtocompliance:viewtrainer capability to the teacher role in '
                 . 'Site Administration → Users → Define Roles, OR '
                 . '(B) Change ctx.contextlevel >= 50 to ctx.contextlevel >= 10 in '
                 . 'local_rtocompliance_user_role() in local/rtocompliance/lib.php '
                 . 'to catch category-level and system-level teacher role assignments.',
};
$rows[] = rto_diag_row('Recommended action', 'INFO', $fixmsg);

// ── Output ─────────────────────────────────────────────────────────────────
echo $OUTPUT->header();
?>
<style>
  .rto-diag-wrap { max-width:1100px; margin:20px auto; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; }
  .rto-diag-wrap h2 { font-size:18px; margin:0 0 4px; }
  .rto-diag-wrap p  { margin:0 0 16px; color:#555; font-size:14px; }
  .rto-diag-tbl  { width:100%; border-collapse:collapse; border:1px solid #d0d7de; border-radius:6px; overflow:hidden; font-size:13px; }
  .rto-diag-tbl td { vertical-align:top; }
  .rto-diag-form { margin-bottom:16px; display:flex; gap:8px; align-items:center; flex-wrap:wrap; }
  .rto-diag-form label { font-size:13px; font-weight:600; }
  .rto-diag-form input { padding:4px 8px; border:1px solid #ccc; border-radius:4px; font-size:13px; }
  .rto-diag-form button { padding:5px 14px; background:#0550ae; color:#fff; border:none; border-radius:4px; cursor:pointer; font-size:13px; }
</style>
<div class="rto-diag-wrap">
  <h2>RTO Compliance Block — Role Detection Diagnostic</h2>
  <p>Shows exactly why a user's block is blank by walking through every step of <code>local_rtocompliance_user_role()</code>.</p>

  <form method="get" class="rto-diag-form">
    <label for="diag-uid">Inspect user ID:</label>
    <input type="number" id="diag-uid" name="userid" value="<?php echo (int)$targetuserid; ?>" min="1" placeholder="Leave blank for yourself">
    <button type="submit">Run Diagnostic</button>
    <?php if ($targetuserid && $targetuserid !== (int)$USER->id): ?>
      <a href="diag.php" style="font-size:13px;color:#0550ae">← Back to my own diagnostic</a>
    <?php endif; ?>
  </form>

  <table class="rto-diag-tbl">
    <thead>
      <tr style="background:#f6f8fa;border-bottom:2px solid #d0d7de">
        <th style="padding:8px 12px;text-align:left;font-size:12px;text-transform:uppercase;letter-spacing:.5px;white-space:nowrap">Check</th>
        <th style="padding:8px 12px;text-align:center;font-size:12px;text-transform:uppercase;letter-spacing:.5px;width:70px">Result</th>
        <th style="padding:8px 12px;text-align:left;font-size:12px;text-transform:uppercase;letter-spacing:.5px">Detail</th>
      </tr>
    </thead>
    <tbody>
      <?php echo implode("\n", $rows); ?>
    </tbody>
  </table>

  <p style="margin-top:12px;font-size:12px;color:#888">
    <a href="<?php echo $CFG->wwwroot; ?>/local/rtocompliance/index.php">← RTO Compliance Dashboard</a> &nbsp;|&nbsp;
    Block v<?php echo '1.0.3'; ?> &nbsp;|&nbsp;
    Run as: <?php echo htmlspecialchars(fullname($USER)); ?> (ID <?php echo (int)$USER->id; ?>)
  </p>
</div>
<?php
echo $OUTPUT->footer();
