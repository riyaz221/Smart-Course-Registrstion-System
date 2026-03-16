<?php

require_once __DIR__ . '/config/cors.php';
require_once __DIR__ . '/helpers/auth.php';
require_once __DIR__ . '/helpers/response.php';
require_once __DIR__ . '/routes/auth.php';
require_once __DIR__ . '/routes/student.php';
require_once __DIR__ . '/routes/advisor.php';
require_once __DIR__ . '/routes/admin.php';

applyCors();
startApiSession();

set_exception_handler(static function (Throwable $exception): void {
    sendJsonResponse(false, $exception->getMessage(), null, 500);
});

$requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$requestUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$scriptName = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$basePath = rtrim($scriptName === '/' ? '' : $scriptName, '/');
$normalizedPath = '/' . ltrim(substr($requestUri, strlen($basePath)), '/');

if ($normalizedPath === '/index.php') {
    $normalizedPath = '/';
}

if ($normalizedPath === '/' || $normalizedPath === '') {
    sendJsonResponse(true, 'Smart Course Registration System API is running.', [
        'base_path' => $basePath ?: '/backend',
    ]);
}

handleAuthRoutes($requestMethod, $normalizedPath);
handleStudentRoutes($requestMethod, $normalizedPath);
handleAdvisorRoutes($requestMethod, $normalizedPath);
handleAdminRoutes($requestMethod, $normalizedPath);

sendJsonResponse(false, 'Endpoint not found.', null, 404);
