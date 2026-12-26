<?php
require_once 'auth_check.php';
require_once '../config/db.php';
require_once '../includes/functions.php';

date_default_timezone_set('Asia/Manila');

$scopeIn = documentScopeInClause($conn);
$scopeAnd = $scopeIn !== null ? " AND document_type IN ($scopeIn)" : '';

$show = (($_GET['show'] ?? '') === 'not-ready') ? 'not-ready' : 'all';
$today = date('Y-m-d');
$tomorrow = date('Y-m-d', strtotime('+1 day'));

$scheduleRes = $conn->query("
    SELECT id, reference_no, student_number, full_name, document_type, year_level, semester, request_status, claim_date
    FROM requests
    WHERE claim_date IS NOT NULL
      AND request_status IN ('Pending', 'Processing', 'Ready for Pickup'){$scopeAnd}
    ORDER BY claim_date ASC, full_name ASC
");

$groups = [];
$countAll = 0;
$countNotReady = 0;
while ($r = $scheduleRes->fetch_assoc()) {
    $isReady = $r['request_status'] === 'Ready for Pickup';
    $d = $r['claim_date'];

    if (!isset($groups[$d])) {
        $groups[$d] = ['rows' => [], 'total' => 0, 'ready' => 0, 'notReady' => 0];
    }

    $countAll++;
    $groups[$d]['total']++;
    if ($isReady) {
        $groups[$d]['ready']++;
    } else {
        $groups[$d]['notReady']++;
        $countNotReady++;
    }

    if ($show === 'all' || !$isReady) {
        $groups[$d]['rows'][] = $r;
    }
}

foreach ($groups as $d => $g) {
    if (empty($g['rows'])) {
        unset($groups[$d]);
    }
}

function scheduleDayTag(string $date, string $today, string $tomorrow): ?array
{
    if ($date < $today) return ['Past date', 'schedule-tag-past'];
    if ($date === $today) return ['Today', 'schedule-tag-today'];
    if ($date === $tomorrow) return ['Tomorrow', 'schedule-tag-soon'];
    return null;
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
                <div class="schedule-page">

                    <div class="schedule-toolbar">
                        <nav class="schedule-tabs" aria-label="Schedule view">
                            <a href="claim_schedule.php" class="schedule-tab<?php echo $show === 'all' ? ' is-active' : ''; ?>">
                                All scheduled
                                <span class="schedule-tab-count" id="scheduleCountAll"><?php echo $countAll; ?></span>
                            </a>
                            <a href="claim_schedule.php?show=not-ready" class="schedule-tab<?php echo $show === 'not-ready' ? ' is-active' : ''; ?>">
                                Not ready
                                <span class="schedule-tab-count"><?php echo $countNotReady; ?></span>
                            </a>
                        </nav>
                    </div>

                    <?php if (empty($groups)): ?>
                        <p class="schedule-empty">
                            <?php echo $countAll === 0
                                ? 'No requests are scheduled yet'
                                : 'Everything scheduled is ready for pickup'; ?>
                        </p>
                    <?php else: ?>
                        <?php $dayIndex = 0; ?>
                        <?php foreach ($groups as $date => $g): ?>
                            <?php
                            $dayDate = new DateTime($date);
                            $tag = scheduleDayTag($date, $today, $tomorrow);
                            $pct = $g['total'] > 0 ? (int)round($g['ready'] / $g['total'] * 100) : 0;
                            ?>
                            <section class="schedule-day" data-total="<?php echo (int)$g['total']; ?>" data-ready="<?php echo (int)$g['ready']; ?>" style="--i: <?php echo min($dayIndex, 5); ?>">
                                <header class="schedule-day-head">
                                    <div class="schedule-day-title">
                                        <h2 class="schedule-day-date"><?php echo $dayDate->format('l, F j, Y'); ?></h2>
                                        <?php if ($tag): ?>
                                            <p class="schedule-day-meta">
                                                <span class="schedule-day-flag <?php echo $tag[1]; ?>"><?php echo $tag[0]; ?></span>
                                            </p>
                                        <?php endif; ?>
                                    </div>

                                    <div class="schedule-progress">
                                        <span class="schedule-progress-text"><?php echo $g['ready']; ?> of <?php echo $g['total']; ?> ready</span>
                                        <span class="schedule-bar" aria-hidden="true">
                                            <span class="schedule-bar-fill" style="width: <?php echo $pct; ?>%"></span>
                                        </span>
                                    </div>
                                </header>

                                <table class="schedule-table">
                                    <thead>
                                        <tr>
                                            <th scope="col">Name</th>
                                            <th scope="col">Document</th>
                                            <th scope="col">Reference no.</th>
                                            <th scope="col">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($g['rows'] as $r): ?>
                                            <?php
                                            $isReady = $r['request_status'] === 'Ready for Pickup';
                                            $isLate = !$isReady && $date <= $today;
                                            $stateClass = $isReady ? 'is-ready' : ($isLate ? 'is-late' : 'is-wait');
                                            $docSubParts = array_filter(
                                                [$r['year_level'], $r['semester']],
                                                function ($v) {
                                                    return $v !== null && $v !== '';
                                                }
                                            );
                                            $docInlineParts = array_merge([$r['document_type']], $docSubParts);
                                            ?>
                                            <tr id="row-<?php echo (int)$r['id']; ?>" data-reference="<?php echo htmlspecialchars($r['reference_no'], ENT_QUOTES, 'UTF-8'); ?>">
                                                <td>
                                                    <div class="schedule-person">
                                                        <span class="schedule-name" title="<?php echo htmlspecialchars($r['full_name'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($r['full_name']); ?></span>
                                                        <span class="schedule-sub"><?php echo htmlspecialchars($r['student_number']); ?></span>
                                                        <span class="schedule-inline">
                                                            <span class="schedule-doc-inline"><?php echo htmlspecialchars(implode(' · ', $docInlineParts)); ?></span>
                                                            <?php if ($isReady): ?>
                                                                <span class="schedule-ref-inline"><?php echo htmlspecialchars($r['reference_no']); ?></span>
                                                            <?php else: ?>
                                                                <a class="schedule-ref-inline" href="dashboard.php?q=<?php echo urlencode($r['reference_no']); ?>"><?php echo htmlspecialchars($r['reference_no']); ?></a>
                                                            <?php endif; ?>
                                                        </span>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="schedule-person">
                                                        <span class="schedule-doc-name" title="<?php echo htmlspecialchars($r['document_type'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($r['document_type']); ?></span>
                                                        <?php if ($docSubParts): ?>
                                                            <span class="schedule-sub"><?php echo htmlspecialchars(implode(' · ', $docSubParts)); ?></span>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                                <td>
                                                    <?php if ($isReady): ?>
                                                        <span class="schedule-ref"><?php echo htmlspecialchars($r['reference_no']); ?></span>
                                                    <?php else: ?>
                                                        <a class="schedule-ref" href="dashboard.php?q=<?php echo urlencode($r['reference_no']); ?>"><?php echo htmlspecialchars($r['reference_no']); ?></a>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <div class="schedule-status-cell">
                                                        <span class="schedule-state <?php echo $stateClass; ?>">
                                                            <span class="schedule-dot" aria-hidden="true"></span>
                                                            <?php echo htmlspecialchars($r['request_status']); ?>
                                                            <?php if ($isLate): ?>
                                                                <span class="schedule-late"><?php echo $date === $today ? 'Due today' : 'Overdue'; ?></span>
                                                            <?php endif; ?>
                                                        </span>
                                                        <?php if ($isReady): ?>
                                                            <button type="button" class="schedule-claim"
                                                                data-id="<?php echo (int)$r['id']; ?>"
                                                                data-reference="<?php echo htmlspecialchars($r['reference_no'], ENT_QUOTES, 'UTF-8'); ?>"
                                                                data-name="<?php echo htmlspecialchars($r['full_name'], ENT_QUOTES, 'UTF-8'); ?>"
                                                                title="Mark as claimed"
                                                                aria-label="Mark <?php echo htmlspecialchars($r['reference_no'], ENT_QUOTES, 'UTF-8'); ?> as claimed">
                                                                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                                                    <circle cx="12" cy="12" r="8.5" stroke="currentColor" stroke-width="1.6" />
                                                                    <path d="M8.5 12.3l2.4 2.4 4.6-5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
                                                                </svg>
                                                            </button>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </section>
                            <?php $dayIndex++; ?>
                        <?php endforeach; ?>
                        <p class="schedule-empty" id="scheduleEmpty" hidden>No requests are scheduled yet</p>
                    <?php endif; ?>

                </div>
            </main>
        </div>
    </div>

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
            var days = document.querySelectorAll('.schedule-day');
            var allCount = document.getElementById('scheduleCountAll');
            var empty = document.getElementById('scheduleEmpty');
            if (!days.length) return;

            function refresh() {
                var visible = 0;
                days.forEach(function(day) {
                    var total = parseInt(day.dataset.total, 10);
                    var ready = parseInt(day.dataset.ready, 10);
                    var text = day.querySelector('.schedule-progress-text');
                    var fill = day.querySelector('.schedule-bar-fill');
                    if (text) text.textContent = ready + ' of ' + total + ' ready';
                    if (fill) fill.style.width = (total > 0 ? Math.round(ready / total * 100) : 0) + '%';
                    day.hidden = total <= 0;
                    day.removeAttribute('data-first');
                    if (!day.hidden) {
                        if (visible === 0) day.setAttribute('data-first', '');
                        visible++;
                    }
                });
                if (empty) empty.hidden = visible !== 0;
            }

            document.addEventListener('requestremoval', function(e) {
                var detail = e.detail;
                if (detail.kind !== 'claim') return;
                var day = detail.row.closest('.schedule-day');
                if (!day) return;
                var delta = detail.state === 'hidden' ? -1 : 1;
                day.dataset.total = String(parseInt(day.dataset.total, 10) + delta);
                day.dataset.ready = String(parseInt(day.dataset.ready, 10) + delta);
                if (allCount) allCount.textContent = String(parseInt(allCount.textContent, 10) + delta);
                refresh();
            });

            refresh();
        })();
    </script>

</body>

</html>