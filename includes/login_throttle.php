<?php
declare(strict_types=1);

/**
 * Temporary login throttling using existing optional security tables.
 * Skips quietly when tables are missing. Never creates a permanent lockout.
 */

function login_throttle_policy_int(mysqli $conn, string $key, int $default): int {
    if (!db_table_exists($conn, 'security_policies')) {
        return $default;
    }
    $stmt = $conn->prepare('SELECT policy_value FROM security_policies WHERE policy_key = ? LIMIT 1');
    if (!$stmt) {
        return $default;
    }
    $stmt->bind_param('s', $key);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    $value = (int)($row['policy_value'] ?? $default);
    return $value > 0 ? $value : $default;
}

function login_throttle_is_blocked(mysqli $conn, ?string $userId, string $ip): bool {
    $maxAttempts = login_throttle_policy_int($conn, 'max_failed_attempts', 5);
    $windowMinutes = 15;

    if ($userId !== null && $userId !== '' && db_table_exists($conn, 'user_security')) {
        $stmt = $conn->prepare('SELECT failed_attempts, locked_until FROM user_security WHERE user_id = ? LIMIT 1');
        if ($stmt) {
            $stmt->bind_param('s', $userId);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if ($row) {
                $lockedUntil = (string)($row['locked_until'] ?? '');
                if ($lockedUntil !== '' && strtotime($lockedUntil) > time()) {
                    return true;
                }
            }
        }
    }

    if ($ip !== '' && db_table_exists($conn, 'login_audit')) {
        $stmt = $conn->prepare(
            "SELECT COUNT(*) AS c FROM login_audit
             WHERE ip_address = ? AND status = 'failed'
               AND created_at >= (NOW() - INTERVAL {$windowMinutes} MINUTE)"
        );
        if ($stmt) {
            $stmt->bind_param('s', $ip);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            $ipLimit = max(20, $maxAttempts * 4);
            if ((int)($row['c'] ?? 0) >= $ipLimit) {
                return true;
            }
        }
    }

    return false;
}

function login_throttle_register_failure(mysqli $conn, ?string $userId): void {
    if ($userId === null || $userId === '' || !db_table_exists($conn, 'user_security')) {
        return;
    }

    $maxAttempts = login_throttle_policy_int($conn, 'max_failed_attempts', 5);
    $stmt = $conn->prepare(
        'INSERT INTO user_security (user_id, force_password_reset, failed_attempts, locked_until)
         VALUES (?, 0, 1, NULL)
         ON DUPLICATE KEY UPDATE failed_attempts = failed_attempts + 1'
    );
    if (!$stmt) {
        return;
    }
    $stmt->bind_param('s', $userId);
    $stmt->execute();
    $stmt->close();

    $check = $conn->prepare('SELECT failed_attempts FROM user_security WHERE user_id = ? LIMIT 1');
    if (!$check) {
        return;
    }
    $check->bind_param('s', $userId);
    $check->execute();
    $row = $check->get_result()->fetch_assoc();
    $check->close();
    if ((int)($row['failed_attempts'] ?? 0) < $maxAttempts) {
        return;
    }

    $lock = $conn->prepare(
        'UPDATE user_security SET locked_until = DATE_ADD(NOW(), INTERVAL 15 MINUTE) WHERE user_id = ?'
    );
    if ($lock) {
        $lock->bind_param('s', $userId);
        $lock->execute();
        $lock->close();
    }
}

function login_throttle_register_success(mysqli $conn, string $userId): void {
    if ($userId === '' || !db_table_exists($conn, 'user_security')) {
        return;
    }
    $stmt = $conn->prepare(
        'UPDATE user_security SET failed_attempts = 0, locked_until = NULL WHERE user_id = ?'
    );
    if ($stmt) {
        $stmt->bind_param('s', $userId);
        $stmt->execute();
        $stmt->close();
    }
}
