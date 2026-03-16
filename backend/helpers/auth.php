<?php

require_once __DIR__ . '/response.php';

function startApiSession(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        $customSessionPath = __DIR__ . '/../sessions';
        if (!is_dir($customSessionPath)) {
            mkdir($customSessionPath, 0777, true);
        }
        if (is_dir($customSessionPath) && is_writable($customSessionPath)) {
            session_save_path($customSessionPath);
        }
        session_name('scrs_session');
        session_start();
    }
}

function setAuthenticatedUser(array $user): void
{
    startApiSession();
    $_SESSION['scrs_user'] = [
        'user_id' => (int) $user['user_id'],
        'full_name' => $user['full_name'],
        'email' => $user['email'],
        'role' => $user['role'],
    ];
}

function getAuthenticatedUser(): ?array
{
    startApiSession();
    return isset($_SESSION['scrs_user']) && is_array($_SESSION['scrs_user'])
        ? $_SESSION['scrs_user']
        : null;
}

function clearAuthenticatedUser(): void
{
    startApiSession();
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }

    session_destroy();
}

function requireLogin(): array
{
    $user = getAuthenticatedUser();
    if (!$user) {
        sendJsonResponse(false, 'Authentication required.', null, 401);
    }

    return $user;
}

function requireRole($roles): array
{
    $user = requireLogin();
    $allowedRoles = is_array($roles) ? $roles : [$roles];
    if (!in_array($user['role'], $allowedRoles, true)) {
        sendJsonResponse(false, 'You do not have permission to access this resource.', null, 403);
    }

    return $user;
}
