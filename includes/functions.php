<?php
date_default_timezone_set('Asia/Manila');

function calculateClaimDate(DateTime $requestDate): DateTime
{
    $claimDate = clone $requestDate;
    $dayOfWeek = (int)$requestDate->format('N');

    if ($dayOfWeek <= 4) {
        $claimDate->modify('+7 days');
    } else {
        $daysUntilMonday = 8 - $dayOfWeek;
        $claimDate->modify("+{$daysUntilMonday} days +7 days");
    }

    return $claimDate;
}

function avatarContent(?string $photo, string $initials, string $basePath = ''): string
{
    if (!empty($photo)) {
        $src = $basePath . $photo;
        return '<img src="' . htmlspecialchars($src) . '" alt="" class="avatar-img">';
    }
    return htmlspecialchars($initials);
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_verify(?string $token): bool
{
    return !empty($_SESSION['csrf_token']) && !empty($token) && hash_equals($_SESSION['csrf_token'], $token);
}

function logAudit(mysqli $conn, array $request, string $action, ?string $oldStatus, ?string $newStatus, ?string $dateRequested = null): void
{
    $isStudentAction = in_array($action, ['edited', 'cancelled'], true);
    $adminId       = $isStudentAction ? null : ($_SESSION['admin_id'] ?? null);
    $adminUsername = $isStudentAction ? null : ($_SESSION['admin_username'] ?? null);

    $stmt = $conn->prepare(
        "INSERT INTO audit_log
            (request_id, reference_no, student_number, full_name, document_type,
             action, old_status, new_status, performed_by_admin_id, performed_by_username, date_requested)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    $stmt->bind_param(
        'isssssssiss',
        $request['id'],
        $request['reference_no'],
        $request['student_number'],
        $request['full_name'],
        $request['document_type'],
        $action,
        $oldStatus,
        $newStatus,
        $adminId,
        $adminUsername,
        $dateRequested
    );
    $stmt->execute();
    $stmt->close();
}

function getClientIp(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

function rateKey(string $scope, string $ip): string
{
    return substr(hash('sha256', $scope . '|' . $ip), 0, 45);
}

function checkRateLimit(mysqli $conn, string $ip, int $maxAttempts = 8, int $windowMinutes = 10): bool
{
    $stmt = $conn->prepare(
        "SELECT COUNT(*) AS c FROM lookup_attempts
         WHERE ip_address = ? AND created_at >= (NOW() - INTERVAL ? MINUTE)"
    );
    $stmt->bind_param('si', $ip, $windowMinutes);
    $stmt->execute();
    $count = (int)$stmt->get_result()->fetch_assoc()['c'];
    $stmt->close();

    return $count < $maxAttempts;
}

function recordLookupAttempt(mysqli $conn, string $ip): void
{
    $stmt = $conn->prepare("INSERT INTO lookup_attempts (ip_address) VALUES (?)");
    $stmt->bind_param('s', $ip);
    $stmt->execute();
    $stmt->close();
}

function isFullAdmin(): bool
{
    return ($_SESSION['admin_role'] ?? 'full_admin') === 'full_admin';
}

function getAdminDocumentScope(): ?array
{
    if (isFullAdmin()) return null;
    return $_SESSION['admin_doc_scope'] ?? [];
}

function documentScopeInClause(mysqli $conn): ?string
{
    $scope = getAdminDocumentScope();
    if ($scope === null) return null;
    if (empty($scope)) return "'__no_access__'";
    $escaped = array_map(function ($v) use ($conn) {
        return "'" . $conn->real_escape_string($v) . "'";
    }, $scope);
    return implode(',', $escaped);
}
