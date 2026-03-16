<?php

require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../services/AuthService.php';

class AuthController
{
    private AuthService $service;

    public function __construct()
    {
        $this->service = new AuthService();
    }

    public function login(): void
    {
        $payload = parseJsonRequest();
        $email = trim((string) ($payload['email'] ?? ''));
        $password = (string) ($payload['password'] ?? '');

        if ($email === '' || $password === '') {
            sendJsonResponse(false, 'Email and password are required.', null, 422);
        }

        try {
            $user = $this->service->login($email, $password);
            if (!$user) {
                sendJsonResponse(false, 'Invalid credentials.', null, 401);
            }

            setAuthenticatedUser($user);
            sendJsonResponse(true, 'Login successful.', $user);
        } catch (Throwable $exception) {
            sendJsonResponse(false, $exception->getMessage(), null, 400);
        }
    }

    public function logout(): void
    {
        clearAuthenticatedUser();
        sendJsonResponse(true, 'Logout successful.', null);
    }

    public function registrationOptions(): void
    {
        try {
            sendJsonResponse(true, 'Registration options loaded successfully.', $this->service->getRegistrationOptions());
        } catch (Throwable $exception) {
            sendJsonResponse(false, $exception->getMessage(), null, 400);
        }
    }

    public function registerStudent(): void
    {
        $payload = parseJsonRequest();

        try {
            sendJsonResponse(true, 'Student registered successfully.', $this->service->registerStudent($payload), 201);
        } catch (Throwable $exception) {
            sendJsonResponse(false, $exception->getMessage(), null, 400);
        }
    }

    public function registerAdvisor(): void
    {
        $payload = parseJsonRequest();

        try {
            sendJsonResponse(true, 'Advisor registered successfully.', $this->service->registerAdvisor($payload), 201);
        } catch (Throwable $exception) {
            sendJsonResponse(false, $exception->getMessage(), null, 400);
        }
    }

    public function me(): void
    {
        $sessionUser = requireLogin();
        $user = $this->service->me((int) $sessionUser['user_id']);
        if (!$user) {
            sendJsonResponse(false, 'Authenticated user not found.', null, 404);
        }

        sendJsonResponse(true, 'Authenticated user fetched successfully.', $user);
    }
}
