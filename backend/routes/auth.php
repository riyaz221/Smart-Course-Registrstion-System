<?php

require_once __DIR__ . '/../controllers/AuthController.php';

function handleAuthRoutes(string $method, string $path): bool
{
    $controller = new AuthController();

    if ($method === 'POST' && $path === '/auth/login') {
        $controller->login();
    }
    if ($method === 'GET' && $path === '/auth/registration-options') {
        $controller->registrationOptions();
    }
    if ($method === 'POST' && $path === '/auth/register/student') {
        $controller->registerStudent();
    }
    if ($method === 'POST' && $path === '/auth/register/advisor') {
        $controller->registerAdvisor();
    }
    if ($method === 'POST' && $path === '/auth/logout') {
        $controller->logout();
    }
    if ($method === 'GET' && $path === '/auth/me') {
        $controller->me();
    }

    return false;
}
