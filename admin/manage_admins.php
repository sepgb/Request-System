<?php
require_once 'auth_check.php';
require_once '../config/db.php';
require_once '../includes/functions.php';

if (!isFullAdmin()) {
    header('Location: statistics.php');
    exit;
}

$allDocTypes = ['Certificate of Registration', 'Certificate of Grades', 'Diploma (Copy / Authentication)'];

$stats = $conn->query("
    SELECT
        SUM(request_status = 'Pending') AS pending,
        SUM(request_status = 'Processing') AS processing,
        SUM(request_status = 'Ready for Pickup') AS ready,
        SUM(request_status = 'Rejected') AS rejected,
        COUNT(*) AS total
    FROM requests
")->fetch_assoc();

$admins = [];
$res = $conn->query("SELECT id, username, full_name, role FROM admin WHERE role = 'document_admin' ORDER BY full_name ASC");
while ($row = $res->fetch_assoc()) {
    $row['scope'] = [];
    $admins[$row['id']] = $row;
}

$scopeRes = $conn->query("SELECT admin_id, document_type FROM admin_document_scope");
while ($s = $scopeRes->fetch_assoc()) {
    if (isset($admins[$s['admin_id']])) {
        $admins[$s['admin_id']]['scope'][] = $s['document_type'];
    }
}

foreach ($admins as $id => &$a) {
    $stats4 = ['pending' => 0, 'processing' => 0, 'ready' => 0, 'claimed' => 0];

    if (!empty($a['scope'])) {
        $escaped = array_map(function ($v) use ($conn) {
            return "'" . $conn->real_escape_string($v) . "'";
        }, $a['scope']);
        $inClause = implode(',', $escaped);

        $row4 = $conn->query("
            SELECT
                SUM(request_status = 'Pending') AS pending,
                SUM(request_status = 'Processing') AS processing,
                SUM(request_status = 'Ready for Pickup') AS ready
            FROM requests
            WHERE document_type IN ($inClause)
        ")->fetch_assoc();

        $stats4['pending']    = (int)($row4['pending'] ?? 0);
        $stats4['processing'] = (int)($row4['processing'] ?? 0);
        $stats4['ready']      = (int)($row4['ready'] ?? 0);

        $stats4['claimed'] = (int)($conn->query("
            SELECT COUNT(*) AS c FROM audit_log
            WHERE action = 'claimed' AND document_type IN ($inClause)
        ")->fetch_assoc()['c'] ?? 0);
    }

    $a['stats'] = $stats4;
}
unset($a);

$scopeIn = documentScopeInClause($conn);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Admins | Registrar Admin</title>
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

            <main class="stats-page">

                <?php if (empty($admins)): ?>
                    <p class="stats-empty">No Document Admin accounts yet. New ones created at signup will appear here.</p>
                <?php else: ?>
                    <div class="admin-cards">
                        <?php foreach ($admins as $a): ?>
                            <div class="flip-card" data-admin-id="<?php echo $a['id']; ?>">
                                <div class="flip-card-inner">

                                    <div class="flip-card-front admin-manage-card">
                                        <div class="admin-manage-header">
                                            <span class="sidebar-avatar admin-manage-avatar">
                                                <?php
                                                $np = explode(' ', trim($a['full_name']));
                                                echo htmlspecialchars(strtoupper(substr($np[0], 0, 1)) . strtoupper(substr(end($np), 0, 1)));
                                                ?>
                                            </span>
                                            <div>
                                                <span class="admin-manage-name"><?php echo htmlspecialchars($a['full_name']); ?></span>
                                                <span class="admin-manage-username">@<?php echo htmlspecialchars($a['username']); ?></span>
                                            </div>
                                        </div>

                                        <div class="admin-manage-stats-grid">
                                            <div class="admin-manage-stat">
                                                <span class="admin-manage-stat-value"><?php echo $a['stats']['pending']; ?></span>
                                                <span class="admin-manage-stat-label">Pending</span>
                                            </div>
                                            <div class="admin-manage-stat">
                                                <span class="admin-manage-stat-value"><?php echo $a['stats']['processing']; ?></span>
                                                <span class="admin-manage-stat-label">Processing</span>
                                            </div>
                                            <div class="admin-manage-stat">
                                                <span class="admin-manage-stat-value"><?php echo $a['stats']['ready']; ?></span>
                                                <span class="admin-manage-stat-label">Ready</span>
                                            </div>
                                            <div class="admin-manage-stat">
                                                <span class="admin-manage-stat-value"><?php echo $a['stats']['claimed']; ?></span>
                                                <span class="admin-manage-stat-label">Claimed</span>
                                            </div>
                                        </div>

                                        <div class="admin-manage-footer">
                                            <div class="admin-manage-assigned">
                                                <span class="admin-manage-assigned-label">Documents Assigned</span>
                                                <div class="admin-manage-assigned-list">
                                                    <?php if (empty($a['scope'])): ?>
                                                        <span class="admin-manage-assigned-empty">None yet</span>
                                                    <?php else: ?>
                                                        <?php foreach ($a['scope'] as $docType): ?>
                                                            <span class="admin-manage-doc-row"><?php echo htmlspecialchars($docType); ?></span>
                                                        <?php endforeach; ?>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                            <button type="button" class="btn-modal btn-modal-save admin-manage-edit-btn flip-open-btn">
                                                Edit
                                            </button>
                                        </div>
                                    </div>

                                    <div class="flip-card-back admin-manage-card">
                                        <div class="admin-manage-back-header">
                                            <span>Edit Assignment</span>
                                        </div>

                                        <div class="admin-manage-back-alert"></div>

                                        <div class="doc-type-checkboxes admin-manage-back-checkboxes">
                                            <?php foreach ($allDocTypes as $docType): ?>
                                                <label class="doc-type-checkbox">
                                                    <input type="checkbox" class="scope-checkbox" value="<?php echo htmlspecialchars($docType); ?>"
                                                        <?php echo in_array($docType, $a['scope'], true) ? 'checked' : ''; ?>>
                                                    <?php echo htmlspecialchars($docType); ?>
                                                </label>
                                            <?php endforeach; ?>
                                        </div>

                                        <div class="admin-manage-back-footer">
                                            <button type="button" class="btn-modal btn-modal-cancel flip-cancel-btn">Cancel</button>
                                            <button type="button" class="btn-modal btn-modal-save flip-save-btn">Save Changes</button>
                                        </div>
                                    </div>

                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </main>
        </div>
    </div>

    <?php include __DIR__ . '/../includes/edit_profile_modal.php'; ?>

    <div class="toast-container" id="toastContainer"></div>

    <script>
        window.CSRF_TOKEN = <?php echo json_encode(csrf_token()); ?>;
    </script>
    <script src="../assets/js/admin.js?v=<?php echo @filemtime(__DIR__ . '/../assets/js/admin.js'); ?>"></script>
    <script src="../assets/js/manage_admins.js"></script>


</body>

</html>