<?php

require_once __DIR__ . '/../controllers/AdminController.php';

function handleAdminRoutes(string $method, string $path): bool
{
    $controller = new AdminController();

    if ($method === 'GET' && $path === '/admin/dashboard') {
        $controller->dashboard();
    }
    if (in_array($method, ['GET', 'POST', 'PUT', 'DELETE'], true) && $path === '/admin/students') {
        $controller->students();
    }
    if (in_array($method, ['GET', 'POST', 'PUT', 'DELETE'], true) && $path === '/admin/advisors') {
        $controller->advisors();
    }
    if (in_array($method, ['GET', 'POST', 'PUT', 'DELETE'], true) && $path === '/admin/courses') {
        $controller->courses();
    }
    if (in_array($method, ['GET', 'POST', 'PUT', 'DELETE'], true) && $path === '/admin/sections') {
        $controller->sections();
    }
    if (in_array($method, ['GET', 'POST', 'PUT', 'DELETE'], true) && $path === '/admin/departments') {
        $controller->departments();
    }
    if (in_array($method, ['GET', 'POST', 'PUT', 'DELETE'], true) && $path === '/admin/semesters') {
        $controller->semesters();
    }
    if ($method === 'GET' && $path === '/admin/seat-management') {
        $controller->seatManagement();
    }
    if ($method === 'GET' && $path === '/admin/reports/student-registration-summary') {
        $controller->reportStudentSummary();
    }
    if ($method === 'GET' && $path === '/admin/reports/course-wise-student-list') {
        $controller->reportCourseWise();
    }
    if ($method === 'GET' && $path === '/admin/reports/semester-wise') {
        $controller->reportSemesterWise();
    }
    if (($method === 'GET' || $method === 'POST') && $path === '/admin/notifications') {
        $controller->notifications($method);
    }
    if ($method === 'GET' && $path === '/admin/profile') {
        $controller->profile();
    }

    return false;
}
