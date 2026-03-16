<?php

require_once __DIR__ . '/../controllers/StudentController.php';

function handleStudentRoutes(string $method, string $path): bool
{
    $controller = new StudentController();

    if ($method === 'GET' && ($path === '/student/dashboard' || $path === '/api/student/dashboard')) {
        $controller->dashboard();
    }
    if ($method === 'GET' && $path === '/student/profile') {
        $controller->profile();
    }
    if ($method === 'GET' && ($path === '/student/available-courses' || $path === '/api/student/available-courses')) {
        $controller->availableCourses();
    }
    if ($method === 'POST' && ($path === '/student/add-request' || $path === '/api/student/add-request')) {
        $controller->addRequest();
    }
    if ($method === 'POST' && $path === '/student/drop-request') {
        $controller->dropRequest();
    }
    if ($method === 'GET' && $path === '/student/registered-courses') {
        $controller->registeredCourses();
    }
    if ($method === 'GET' && ($path === '/student/current-registered-courses' || $path === '/api/student/current-registered-courses')) {
        $controller->currentRegisteredCourses();
    }
    if ($method === 'GET' && ($path === '/student/completed-courses' || $path === '/api/student/completed-courses')) {
        $controller->completedCourses();
    }
    if ($method === 'GET' && $path === '/student/class-schedule') {
        $controller->classSchedule();
    }
    if ($method === 'GET' && $path === '/student/requests') {
        $controller->requests();
    }
    if ($method === 'GET' && $path === '/student/notifications') {
        $controller->notifications();
    }
    if ($method === 'PATCH' && $path === '/student/notifications/read') {
        $controller->readNotifications();
    }
    if ($method === 'DELETE' && $path === '/student/notifications') {
        $controller->clearNotifications();
    }

    return false;
}
