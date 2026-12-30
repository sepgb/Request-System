<?php
require_once 'auth_check.php';
require_once '../config/db.php';
require_once '../includes/functions.php';

date_default_timezone_set('Asia/Manila');

$scopeIn = documentScopeInClause($conn);
$scopeAnd = $scopeIn !== null ? " AND document_type IN ($scopeIn)" : '';

$weekStart = date('Y-m-d', strtotime('monday this week'));
$nextStart = date('Y-m-d', strtotime($weekStart . ' +7 days'));
$nextEnd = date('Y-m-d', strtotime($weekStart . ' +14 days'));
$today = date('Y-m-d');
$tomorrow = date('Y-m-d', strtotime('+1 day'));

$scheduleRes = $conn->query("
    SELECT id, reference_no, student_number, full_name, document_type, year_level, semester, request_status, claim_date, date_requested, purpose
    FROM requests
    WHERE claim_date IS NOT NULL
      AND request_status IN ('Pending', 'Processing', 'Ready for Pickup'){$scopeAnd}
    ORDER BY claim_date ASC, full_name ASC
");

$groups = [];
while ($r = $scheduleRes->fetch_assoc()) {
    $groups[$r['claim_date']][] = $r;
}

function esc($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function dayName(string $date, string $today, string $tomorrow): string
{
    if ($date === $today) return 'Today';
    if ($date === $tomorrow) return 'Tomorrow';
    return date('D, M j', strtotime($date));
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Claim Schedule | Registrar Admin</title>
    <script>
        (function() {
            try {
                if (localStorage.getItem('urs_admin_theme') === 'light') {
                    document.documentElement.setAttribute('data-theme', 'light');
                }
            } catch (e) {}
        })();
    </script>
    <link rel="stylesheet" href="../assets/css/style.css?v=<?php echo @filemtime(__DIR__ . '/../assets/css/style.css'); ?>">
</head>

<body class="admin-body">

    <div class="admin-shell">

        <?php include __DIR__ . '/../includes/admin_sidebar.php'; ?>

        <div class="admin-content">

            <?php include __DIR__ . '/../includes/admin_topbar.php'; ?>

            <main class="admin-main schedule-main">
                <div class="schedule-page" data-view="">

                    <div class="cs-controls">
                        <label class="cs-search">
                            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <circle cx="11" cy="11" r="6.5" stroke="currentColor" stroke-width="1.7" />
                                <path d="M16 16l4 4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
                            </svg>
                            <input type="search" id="csSearch" placeholder="Search name, student no. or reference" aria-label="Search scheduled requests" autocomplete="off">
                        </label>
                        <div class="cs-views" role="group" aria-label="Show">
                            <?php foreach (['this' => 'This week', 'next' => 'Next week', 'overdue' => 'Overdue'] as $key => $label): ?>
                                <button type="button" class="cs-view" data-view="<?php echo $key; ?>"><?php echo $label; ?> <b>0</b></button>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <?php foreach ($groups as $date => $rows): ?>
                        <section class="cs-day" data-date="<?php echo esc($date); ?>">
                            <header class="cs-day-head">
                                <h2><?php echo date('l, F j', strtotime($date)); ?></h2>
                                <?php if ($date <= $tomorrow): ?>
                                    <span class="cs-tag<?php echo $date < $today ? ' is-past' : ''; ?>"><?php echo $date < $today ? 'Past date' : dayName($date, $today, $tomorrow); ?></span>
                                <?php endif; ?>
                                <span class="cs-progress"></span>
                            </header>
                            <?php foreach ($rows as $r): ?>
                                <?php
                                $isReady = $r['request_status'] === 'Ready for Pickup';
                                $term = implode(', ', array_filter([$r['year_level'], $r['semester']]));
                                ?>
                                <div class="cs-row" id="row-<?php echo (int)$r['id']; ?>"
                                    data-id="<?php echo (int)$r['id']; ?>"
                                    data-reference="<?php echo esc($r['reference_no']); ?>"
                                    data-status="<?php echo esc($r['request_status']); ?>"
                                    data-full-name="<?php echo esc($r['full_name']); ?>"
                                    data-student-no="<?php echo esc($r['student_number']); ?>"
                                    data-document="<?php echo esc($r['document_type']); ?>"
                                    data-year-level="<?php echo esc($r['year_level']); ?>"
                                    data-semester="<?php echo esc($r['semester']); ?>"
                                    data-purpose="<?php echo esc($r['purpose']); ?>"
                                    data-claim-date="<?php echo date('M d, Y', strtotime($r['claim_date'])); ?>"
                                    data-date-requested="<?php echo $r['date_requested'] ? date('M d, Y g:i A', strtotime($r['date_requested'])) : ''; ?>"
                                    data-week="<?php echo $date >= $weekStart && $date < $nextStart ? 'this' : ($date >= $nextStart && $date < $nextEnd ? 'next' : ''); ?>"
                                    data-past="<?php echo $date < $today ? '1' : '0'; ?>"
                                    data-search="<?php echo esc(strtolower($r['full_name'] . ' ' . $r['student_number'] . ' ' . $r['reference_no'])); ?>">
                                    <div class="cs-who">
                                        <strong><?php echo esc($r['full_name']); ?></strong>
                                        <span><?php echo esc($r['student_number']); ?></span>
                                    </div>
                                    <div class="cs-doc">
                                        <strong><?php echo esc($r['document_type']); ?></strong>
                                        <span><?php echo esc($term); ?></span>
                                    </div>
                                    <span class="cs-ref"><?php echo esc($r['reference_no']); ?></span>
                                    <span class="cs-state"><?php echo esc($r['request_status']); ?></span>
                                    <div class="cs-action">
                                        <button type="button" class="cs-btn cs-btn-claim schedule-claim"
                                            data-id="<?php echo (int)$r['id']; ?>"
                                            data-reference="<?php echo esc($r['reference_no']); ?>"
                                            data-name="<?php echo esc($r['full_name']); ?>">Mark claimed</button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </section>
                    <?php endforeach; ?>

                    <p class="cs-empty" id="csEmpty" hidden></p>

                </div>
            </main>
        </div>
    </div>

    <?php include __DIR__ . '/../includes/request_details_modal.php'; ?>

    <div class="modal-overlay" id="claimModalOverlay" hidden>
        <div class="modal-box" role="dialog" aria-modal="true" aria-labelledby="claimModalTitle">
            <h3 id="claimModalTitle">Mark as claimed?</h3>
            <p id="claimModalText">This will permanently delete the request from the system.</p>
            <div class="modal-actions">
                <button type="button" class="btn-modal btn-modal-cancel" id="claimModalCancel">Cancel</button>
                <button type="button" class="btn-modal btn-modal-confirm" id="claimModalConfirm">Yes, mark claimed</button>
            </div>
        </div>
    </div>

    <?php include __DIR__ . '/../includes/edit_profile_modal.php'; ?>

    <div class="toast-container" id="toastContainer"></div>

    <script>
        window.CSRF_TOKEN = <?php echo json_encode(csrf_token()); ?>;
    </script>
    <script src="../assets/js/admin.js?v=<?php echo @filemtime(__DIR__ . '/../assets/js/admin.js'); ?>"></script>


    <script>
        (function() {
            var page = document.querySelector('.schedule-page');
            var search = document.getElementById('csSearch');
            var empty = document.getElementById('csEmpty');
            var view = page.dataset.view;

            function all(sel, root) {
                return Array.prototype.slice.call((root || page).querySelectorAll(sel));
            }

            function matches(row, name) {
                if (name === 'this' || name === 'next') return row.dataset.week === name;
                if (name === 'overdue') return row.dataset.past === '1';
                return true;
            }

            function refresh() {
                var term = search.value.trim().toLowerCase();
                var rows = all('.cs-row').filter(function(r) {
                    return !r.hidden;
                });
                var shown = 0;

                all('.cs-view').forEach(function(b) {
                    b.querySelector('b').textContent = rows.filter(function(r) {
                        return matches(r, b.dataset.view);
                    }).length;
                    b.setAttribute('aria-pressed', b.dataset.view === view);
                });

                all('.cs-day').forEach(function(day) {
                    var mine = all('.cs-row', day).filter(function(r) {
                        return !r.hidden;
                    });
                    var ready = mine.filter(function(r) {
                        return r.dataset.status === 'Ready for Pickup';
                    }).length;
                    var visible = 0;
                    mine.forEach(function(r) {
                        var on = matches(r, view) && r.dataset.search.indexOf(term) !== -1;
                        r.classList.toggle('cs-off', !on);
                        if (on) visible++;
                    });
                    shown += visible;
                    day.hidden = visible === 0;
                    day.querySelector('.cs-progress').textContent = ready + ' of ' + mine.length + ' ready';
                });

                empty.hidden = shown !== 0;
                empty.textContent = rows.length ? 'Nothing matches. Clear the search or click the selected filter again.' : 'No requests are scheduled yet.';
            }

            page.addEventListener('click', function(e) {
                var tab = e.target.closest('.cs-view');
                if (tab) {
                    view = view === tab.dataset.view ? '' : tab.dataset.view;
                    refresh();
                }
            });

            page.addEventListener('dblclick', function(e) {
                var row = e.target.closest('.cs-row');
                if (!row || e.target.closest('button')) return;
                if (row.dataset.status === 'Ready for Pickup') {
                    openDetails(row);
                    return;
                }
                if (row.dataset.status !== 'Pending') return;
                window.location.href = 'dashboard.php?highlight=' + encodeURIComponent(row.dataset.reference);
            });

            var popup = document.getElementById('requestDetailsOverlay');
            var openRow = null;

            function put(id, value) {
                var el = document.getElementById(id);
                if (el) el.textContent = value || '\u2014';
            }

            function openDetails(row) {
                var d = row.dataset;
                if (!popup) {
                    showToast('error', 'includes/request_details_modal.php is missing.');
                    return;
                }
                openRow = row;
                put('requestDetailsTitle', d.reference);
                put('rdDateRequested', d.dateRequested);
                put('rdStudentNo', d.studentNo);
                put('rdName', d.fullName);
                put('rdDocument', d.document);
                put('rdYearLevel', d.yearLevel);
                put('rdSemester', d.semester);
                put('rdPurpose', d.purpose);
                put('rdClaimDate', d.claimDate);
                put('rdStatus', d.status);
                document.getElementById('rdStatus').className = 'request-details-value status-select-ready-for-pickup';
                document.getElementById('rdPurposeRow').hidden = !d.purpose;
                var claim = document.getElementById('rdMarkClaimed');
                if (claim) claim.hidden = false;
                popup.hidden = false;
            }

            if (popup) {
                popup.addEventListener('click', function(e) {
                    if (e.target === popup || e.target.closest('#requestDetailsClose')) popup.hidden = true;
                    if (e.target.closest('#rdMarkClaimed') && openRow) {
                        popup.hidden = true;
                        openRow.querySelector('.schedule-claim').click();
                    }
                });
            }

            search.addEventListener('input', refresh);

            document.addEventListener('keydown', function(e) {
                if (e.key === '/' && !/INPUT|TEXTAREA|SELECT/.test(document.activeElement.tagName)) {
                    e.preventDefault();
                    search.focus();
                }
            });

            document.addEventListener('requestremoval', refresh);
            refresh();
        })();
    </script>

</body>

</html>