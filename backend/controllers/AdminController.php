<?php

require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../services/AdminService.php';

class AdminController
{
    private AdminService $service;

    public function __construct()
    {
        $this->service = new AdminService();
    }

    public function dashboard(): void
    {
        requireRole('admin');
        $this->handle(fn () => $this->service->getDashboard(), 'Admin dashboard loaded successfully.');
    }

    public function students(): void
    {
        requireRole('admin');
        $payload = parseJsonRequest();
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if ($method === 'GET') {
            $this->handle(fn () => $this->service->getStudents(), 'Students loaded successfully.');
            return;
        }
        if ($method === 'POST') {
            $this->handle(fn () => $this->service->createStudent($payload), 'Student created successfully.', 201);
            return;
        }
        if ($method === 'PUT') {
            $this->handle(fn () => $this->service->updateStudent($payload), 'Student updated successfully.');
            return;
        }
        if ($method === 'DELETE') {
            $studentId = (int) ($payload['student_id'] ?? ($_GET['student_id'] ?? 0));
            $this->handle(fn () => $this->service->deleteStudent($studentId), 'Student deleted successfully.');
            return;
        }
        sendJsonResponse(false, 'Method not allowed.', null, 405);
    }

    public function advisors(): void
    {
        requireRole('admin');
        $payload = parseJsonRequest();
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if ($method === 'GET') {
            $this->handle(fn () => $this->service->getAdvisors(), 'Advisors loaded successfully.');
            return;
        }
        if ($method === 'POST') {
            $this->handle(fn () => $this->service->createAdvisor($payload), 'Advisor created successfully.', 201);
            return;
        }
        if ($method === 'PUT') {
            $this->handle(fn () => $this->service->updateAdvisor($payload), 'Advisor updated successfully.');
            return;
        }
        if ($method === 'DELETE') {
            $advisorId = (int) ($payload['advisor_id'] ?? ($_GET['advisor_id'] ?? 0));
            $this->handle(fn () => $this->service->deleteAdvisor($advisorId), 'Advisor deleted successfully.');
            return;
        }
        sendJsonResponse(false, 'Method not allowed.', null, 405);
    }

    public function courses(): void
    {
        requireRole('admin');
        $payload = parseJsonRequest();
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if ($method === 'GET') {
            $this->handle(fn () => $this->service->getCourses(), 'Courses loaded successfully.');
            return;
        }
        if ($method === 'POST') {
            $this->handle(fn () => $this->service->createCourse($payload), 'Course created successfully.', 201);
            return;
        }
        if ($method === 'PUT') {
            $this->handle(fn () => $this->service->updateCourse($payload), 'Course updated successfully.');
            return;
        }
        if ($method === 'DELETE') {
            $courseId = (int) ($payload['course_id'] ?? ($_GET['course_id'] ?? 0));
            $this->handle(fn () => $this->service->deleteCourse($courseId), 'Course deleted successfully.');
            return;
        }
        sendJsonResponse(false, 'Method not allowed.', null, 405);
    }

    public function sections(): void
    {
        requireRole('admin');
        $payload = parseJsonRequest();
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if ($method === 'GET') {
            $this->handle(fn () => $this->service->getSections(), 'Sections loaded successfully.');
            return;
        }
        if ($method === 'POST') {
            $this->handle(fn () => $this->service->createSection($payload), 'Section created successfully.', 201);
            return;
        }
        if ($method === 'PUT') {
            $this->handle(fn () => $this->service->updateSection($payload), 'Section updated successfully.');
            return;
        }
        if ($method === 'DELETE') {
            $sectionId = (int) ($payload['section_id'] ?? ($_GET['section_id'] ?? 0));
            $this->handle(fn () => $this->service->deleteSection($sectionId), 'Section deleted successfully.');
            return;
        }
        sendJsonResponse(false, 'Method not allowed.', null, 405);
    }

    public function departments(): void
    {
        requireRole('admin');
        $payload = parseJsonRequest();
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if ($method === 'GET') {
            $this->handle(fn () => $this->service->getDepartments(), 'Departments loaded successfully.');
            return;
        }
        if ($method === 'POST') {
            $this->handle(fn () => $this->service->createDepartment($payload), 'Department created successfully.', 201);
            return;
        }
        if ($method === 'PUT') {
            $this->handle(fn () => $this->service->updateDepartment($payload), 'Department updated successfully.');
            return;
        }
        if ($method === 'DELETE') {
            $departmentId = (int) ($payload['department_id'] ?? ($_GET['department_id'] ?? 0));
            $this->handle(fn () => $this->service->deleteDepartment($departmentId), 'Department deleted successfully.');
            return;
        }
        sendJsonResponse(false, 'Method not allowed.', null, 405);
    }

    public function semesters(): void
    {
        requireRole('admin');
        $payload = parseJsonRequest();
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if ($method === 'GET') {
            $this->handle(fn () => $this->service->getSemesters(), 'Semesters loaded successfully.');
            return;
        }
        if ($method === 'POST') {
            $this->handle(fn () => $this->service->createSemester($payload), 'Semester created successfully.', 201);
            return;
        }
        if ($method === 'PUT') {
            $this->handle(fn () => $this->service->updateSemester($payload), 'Semester updated successfully.');
            return;
        }
        if ($method === 'DELETE') {
            $semesterId = (int) ($payload['semester_id'] ?? ($_GET['semester_id'] ?? 0));
            $this->handle(fn () => $this->service->deleteSemester($semesterId), 'Semester deleted successfully.');
            return;
        }
        sendJsonResponse(false, 'Method not allowed.', null, 405);
    }

    public function seatManagement(): void
    {
        requireRole('admin');
        $this->handle(fn () => $this->service->getSeatManagement(), 'Seat management loaded successfully.');
    }

    public function reportStudentSummary(): void
    {
        requireRole('admin');
        $this->handle(fn () => $this->service->reportStudentRegistrationSummary(), 'Student registration summary loaded successfully.');
    }

    public function reportCourseWise(): void
    {
        requireRole('admin');
        $this->handle(fn () => $this->service->reportCourseWiseStudentList(), 'Course-wise student list loaded successfully.');
    }

    public function reportSemesterWise(): void
    {
        requireRole('admin');
        $this->handle(fn () => $this->service->reportSemesterWise(), 'Semester-wise report loaded successfully.');
    }

    public function notifications(string $method): void
    {
        requireRole('admin');
        if ($method === 'GET') {
            $this->handle(fn () => $this->service->getNotifications(), 'Notifications loaded successfully.');
            return;
        }
        if ($method === 'POST') {
            $payload = parseJsonRequest();
            $this->handle(fn () => $this->service->createNotification($payload), 'Notification created successfully.', 201);
            return;
        }

        sendJsonResponse(false, 'Method not allowed.', null, 405);
    }

    public function profile(): void
    {
        $user = requireRole('admin');
        $this->handle(fn () => $this->service->getProfile((int) $user['user_id']), 'Admin profile loaded successfully.');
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
