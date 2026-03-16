<?php

require_once __DIR__ . '/../controllers/AdvisorController.php';

function handleAdvisorRoutes(string $method, string $path): bool
{
    $controller = new AdvisorController();

    if ($method === 'GET' && $path === '/advisor/dashboard') {
        $controller->dashboard();
    }
    if ($method === 'GET' && $path === '/advisor/assigned-students') {
        $controller->assignedStudents();
    }
    if ($method === 'GET' && $path === '/advisor/pending-requests') {
        $controller->pendingRequests();
    }
    if ($method === 'GET' && $path === '/advisor/approved-requests') {
        $controller->approvedRequests();
    }
    if ($method === 'GET' && $path === '/advisor/rejected-requests') {
        $controller->rejectedRequests();
    }
    if ($method === 'POST' && $path === '/advisor/requests/approve') {
        $controller->approveRequest();
    }
    if ($method === 'POST' && $path === '/advisor/requests/reject') {
        $controller->rejectRequest();
    }
    if ($method === 'GET' && $path === '/advisor/profile') {
        $controller->profile();
    }

    return false;
}
