<?php

require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../services/AdvisorService.php';

class AdvisorController
{
    private AdvisorService $service;

    public function __construct()
    {
        $this->service = new AdvisorService();
    }

    public function dashboard(): void
    {
        $user = requireRole('advisor');
        $this->handle(fn () => $this->service->getDashboard((int) $user['user_id']), 'Advisor dashboard loaded successfully.');
    }

    public function assignedStudents(): void
    {
        $user = requireRole('advisor');
        $this->handle(fn () => $this->service->getAssignedStudents((int) $user['user_id']), 'Assigned students loaded successfully.');
    }

    public function pendingRequests(): void
    {
        $user = requireRole('advisor');
        $this->handle(fn () => $this->service->getPendingRequests((int) $user['user_id']), 'Pending requests loaded successfully.');
    }

    public function approvedRequests(): void
    {
        $user = requireRole('advisor');
        $this->handle(fn () => $this->service->getApprovedRequests((int) $user['user_id']), 'Approved requests loaded successfully.');
    }

    public function rejectedRequests(): void
    {
        $user = requireRole('advisor');
        $this->handle(fn () => $this->service->getRejectedRequests((int) $user['user_id']), 'Rejected requests loaded successfully.');
    }

    public function approveRequest(): void
    {
        $user = requireRole('advisor');
        $payload = parseJsonRequest();
        $requestId = (int) ($payload['request_id'] ?? 0);
        if ($requestId <= 0) {
            sendJsonResponse(false, 'request_id is required.', null, 422);
        }
        $this->handle(fn () => $this->service->approveRequest((int) $user['user_id'], $requestId), 'Request approved successfully.');
    }

    public function rejectRequest(): void
    {
        $user = requireRole('advisor');
        $payload = parseJsonRequest();
        $requestId = (int) ($payload['request_id'] ?? 0);
        $comment = trim((string) ($payload['comment'] ?? ''));
        if ($requestId <= 0 || $comment === '') {
            sendJsonResponse(false, 'request_id and comment are required.', null, 422);
        }
        $this->handle(fn () => $this->service->rejectRequest((int) $user['user_id'], $requestId, $comment), 'Request rejected successfully.');
    }

    public function profile(): void
    {
        $user = requireRole('advisor');
        $this->handle(fn () => $this->service->getProfile((int) $user['user_id']), 'Advisor profile loaded successfully.');
    }

    private function handle(callable $callback, string $message, int $statusCode = 200): void
    {
        try {
            sendJsonResponse(true, $message, $callback(), $statusCode);
        } catch (Throwable $exception) {
            sendJsonResponse(false, $exception->getMessage(), null, 400);
        }
    }
}
