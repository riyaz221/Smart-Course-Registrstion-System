<?php

require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../services/StudentService.php';

class StudentController
{
    private StudentService $service;

    public function __construct()
    {
        $this->service = new StudentService();
    }

    public function dashboard(): void
    {
        $user = requireRole('student');
        $this->handle(fn () => $this->service->getDashboard((int) $user['user_id']), 'Student dashboard loaded successfully.');
    }

    public function profile(): void
    {
        $user = requireRole('student');
        $this->handle(fn () => $this->service->getProfile((int) $user['user_id']), 'Student profile loaded successfully.');
    }

    public function availableCourses(): void
    {
        $user = requireRole('student');
        $this->handle(fn () => $this->service->getAvailableCourses((int) $user['user_id']), 'Available courses loaded successfully.');
    }

    public function addRequest(): void
    {
        $user = requireRole('student');
        $payload = parseJsonRequest();
        $this->handle(fn () => $this->service->createAddRequest((int) $user['user_id'], $payload), 'Add request created successfully.', 201);
    }

    public function dropRequest(): void
    {
        $user = requireRole('student');
        $payload = parseJsonRequest();
        $this->handle(fn () => $this->service->createDropRequest((int) $user['user_id'], $payload), 'Drop request created successfully.', 201);
    }

    public function registeredCourses(): void
    {
        $user = requireRole('student');
        $this->handle(fn () => $this->service->getRegisteredCourses((int) $user['user_id']), 'Registered courses loaded successfully.');
    }

    public function currentRegisteredCourses(): void
    {
        $user = requireRole('student');
        $this->handle(fn () => $this->service->getCurrentRegisteredCourses((int) $user['user_id']), 'Current registered courses loaded successfully.');
    }

    public function completedCourses(): void
    {
        $user = requireRole('student');
        $this->handle(fn () => $this->service->getCompletedCourses((int) $user['user_id']), 'Completed courses loaded successfully.');
    }

    public function classSchedule(): void
    {
        $user = requireRole('student');
        $this->handle(fn () => $this->service->getClassSchedule((int) $user['user_id']), 'Class schedule loaded successfully.');
    }

    public function requests(): void
    {
        $user = requireRole('student');
        $this->handle(fn () => $this->service->getRequests((int) $user['user_id']), 'Registration requests loaded successfully.');
    }

    public function notifications(): void
    {
        $user = requireRole('student');
        $this->handle(fn () => $this->service->getNotifications((int) $user['user_id']), 'Notifications loaded successfully.');
    }

    public function readNotifications(): void
    {
        $user = requireRole('student');
        $payload = parseJsonRequest();
        $this->handle(fn () => $this->service->markNotificationsRead((int) $user['user_id'], $payload), 'Notifications updated successfully.');
    }

    public function clearNotifications(): void
    {
        $user = requireRole('student');
        $payload = parseJsonRequest();
        $this->handle(fn () => $this->service->clearNotifications((int) $user['user_id'], $payload), 'Notifications cleared successfully.');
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
