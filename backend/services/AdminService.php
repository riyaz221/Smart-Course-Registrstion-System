<?php

require_once __DIR__ . '/BaseService.php';

class AdminService extends BaseService
{
    public function getDashboard(): array
    {
        return [
            'total_students' => (int) ($this->fetchOne('SELECT COUNT(*) AS total FROM students')['total'] ?? 0),
            'total_advisors' => (int) ($this->fetchOne('SELECT COUNT(*) AS total FROM advisors')['total'] ?? 0),
            'total_courses' => (int) ($this->fetchOne('SELECT COUNT(*) AS total FROM courses')['total'] ?? 0),
            'total_sections' => (int) ($this->fetchOne('SELECT COUNT(*) AS total FROM course_sections')['total'] ?? 0),
            'total_requests' => (int) ($this->fetchOne('SELECT COUNT(*) AS total FROM registration_requests')['total'] ?? 0),
            'recent_registrations' => $this->recentRegistrations(),
            'course_statistics' => $this->reportCourseWiseStudentList(),
            'recent_request_rows' => $this->recentRequestRows(),
            'activity_logs' => $this->activityLogs(),
            'pending_request_overview' => [
                'pending_requests' => (int) ($this->fetchOne("SELECT COUNT(*) AS total FROM registration_requests WHERE request_status = 'pending'")['total'] ?? 0),
                'approved_requests' => (int) ($this->fetchOne("SELECT COUNT(*) AS total FROM registration_requests WHERE request_status = 'approved'")['total'] ?? 0),
                'rejected_requests' => (int) ($this->fetchOne("SELECT COUNT(*) AS total FROM registration_requests WHERE request_status = 'rejected'")['total'] ?? 0),
            ],
        ];
    }

    public function getStudents(): array
    {
        $semester = $this->activeSemester();
        $semesterLabel = $semester ? trim(($semester['semester_name'] ?? '') . ' ' . ($semester['year'] ?? '')) : '';
        $rows = $this->fetchAll(
            "SELECT
                s.student_id,
                u.full_name,
                s.student_id_no,
                u.email,
                d.department_name,
                au.full_name AS advisor_name,
                s.cgpa,
                u.status
             FROM students s
             INNER JOIN users u ON s.user_id = u.user_id
             LEFT JOIN departments d ON s.department_id = d.department_id
             LEFT JOIN advisors a ON s.advisor_id = a.advisor_id
             LEFT JOIN users au ON a.user_id = au.user_id
             ORDER BY u.full_name ASC"
        );

        foreach ($rows as &$row) {
            $row['semester'] = $semesterLabel;
            $row['cgpa'] = (float) ($row['cgpa'] ?? 0);
        }
        return $rows;
    }

    public function createStudent(array $payload): array
    {
        foreach (['full_name', 'email', 'password', 'student_id_no', 'department_id'] as $field) {
            if (empty($payload[$field])) {
                throw new RuntimeException("{$field} is required.");
            }
        }

        $userId = $this->buildInsert('users', [
            'full_name' => $payload['full_name'],
            'email' => $payload['email'],
            'password_hash' => password_hash($payload['password'], PASSWORD_DEFAULT),
            'role' => 'student',
            'phone' => $payload['phone'] ?? null,
            'status' => $payload['status'] ?? 'active',
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        $this->buildInsert('students', [
            'user_id' => $userId,
            'student_id_no' => $payload['student_id_no'],
            'department_id' => (int) $payload['department_id'],
            'advisor_id' => $this->resolveAdvisorIdForDepartment(
                (int) $payload['department_id'],
                !empty($payload['advisor_id']) ? (int) $payload['advisor_id'] : null
            ),
            'semester_id' => $payload['semester_id'] ?? null,
            'completed_credits' => $payload['completed_credits'] ?? 0,
            'cgpa' => $payload['cgpa'] ?? 0,
            'max_credit_limit' => $payload['max_credit_limit'] ?? 0,
        ]);

        return $this->getStudents();
    }

    public function updateStudent(array $payload): array
    {
        $studentId = (int) ($payload['student_id'] ?? 0);
        if ($studentId <= 0) {
            throw new RuntimeException('student_id is required.');
        }

        $student = $this->fetchOne('SELECT * FROM students WHERE student_id = ? LIMIT 1', [$studentId]);
        if (!$student) {
            throw new RuntimeException('Student not found.');
        }

        $this->buildUpdate('users', [
            'full_name' => $payload['full_name'] ?? null,
            'email' => $payload['email'] ?? null,
            'phone' => $payload['phone'] ?? null,
            'status' => $payload['status'] ?? null,
            'password_hash' => !empty($payload['password']) ? password_hash($payload['password'], PASSWORD_DEFAULT) : null,
        ], 'user_id', $student['user_id']);
        $this->buildUpdate('students', $payload, 'student_id', $studentId);

        return $this->getStudents();
    }

    public function deleteStudent(int $studentId): bool
    {
        $student = $this->fetchOne('SELECT * FROM students WHERE student_id = ? LIMIT 1', [$studentId]);
        if (!$student) {
            throw new RuntimeException('Student not found.');
        }

        $this->buildDelete('students', 'student_id', $studentId);
        $this->buildDelete('users', 'user_id', $student['user_id']);
        return true;
    }

    public function getAdvisors(): array
    {
        $designationSelect = $this->hasColumn('advisors', 'designation') ? ', a.designation' : '';
        return $this->fetchAll(
            "SELECT
                a.advisor_id,
                u.full_name,
                u.email,
                d.department_name{$designationSelect},
                u.status
             FROM advisors a
             INNER JOIN users u ON a.user_id = u.user_id
             LEFT JOIN departments d ON a.department_id = d.department_id
             ORDER BY u.full_name ASC"
        );
    }

    public function createAdvisor(array $payload): array
    {
        foreach (['full_name', 'email', 'password', 'department_id'] as $field) {
            if (empty($payload[$field])) {
                throw new RuntimeException("{$field} is required.");
            }
        }

        $userId = $this->buildInsert('users', [
            'full_name' => $payload['full_name'],
            'email' => $payload['email'],
            'password_hash' => password_hash($payload['password'], PASSWORD_DEFAULT),
            'role' => 'advisor',
            'phone' => $payload['phone'] ?? null,
            'status' => $payload['status'] ?? 'active',
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        $this->buildInsert('advisors', [
            'user_id' => $userId,
            'department_id' => (int) $payload['department_id'],
            'designation' => $payload['designation'] ?? null,
        ]);

        return $this->getAdvisors();
    }

    public function updateAdvisor(array $payload): array
    {
        $advisorId = (int) ($payload['advisor_id'] ?? 0);
        if ($advisorId <= 0) {
            throw new RuntimeException('advisor_id is required.');
        }

        $advisor = $this->fetchOne('SELECT * FROM advisors WHERE advisor_id = ? LIMIT 1', [$advisorId]);
        if (!$advisor) {
            throw new RuntimeException('Advisor not found.');
        }

        $this->buildUpdate('users', [
            'full_name' => $payload['full_name'] ?? null,
            'email' => $payload['email'] ?? null,
            'phone' => $payload['phone'] ?? null,
            'status' => $payload['status'] ?? null,
            'password_hash' => !empty($payload['password']) ? password_hash($payload['password'], PASSWORD_DEFAULT) : null,
        ], 'user_id', $advisor['user_id']);
        $this->buildUpdate('advisors', $payload, 'advisor_id', $advisorId);
        return $this->getAdvisors();
    }

    public function deleteAdvisor(int $advisorId): bool
    {
        $advisor = $this->fetchOne('SELECT * FROM advisors WHERE advisor_id = ? LIMIT 1', [$advisorId]);
        if (!$advisor) {
            throw new RuntimeException('Advisor not found.');
        }

        $this->buildDelete('advisors', 'advisor_id', $advisorId);
        $this->buildDelete('users', 'user_id', $advisor['user_id']);
        return true;
    }

    public function getCourses(): array
    {
        $descriptionSelect = $this->hasColumn('courses', 'description') ? ', c.description' : '';
        $statusSelect = $this->hasColumn('courses', 'status') ? ', c.status' : '';
        return $this->fetchAll(
            "SELECT
                c.course_id,
                c.course_code,
                c.course_title,
                c.credit,
                d.department_name{$descriptionSelect}{$statusSelect}
             FROM courses c
             LEFT JOIN departments d ON c.department_id = d.department_id
             ORDER BY c.course_code ASC"
        );
    }

    public function createCourse(array $payload): array
    {
        foreach (['course_code', 'course_title', 'credit', 'department_id'] as $field) {
            if (!isset($payload[$field]) || $payload[$field] === '') {
                throw new RuntimeException("{$field} is required.");
            }
        }

        $this->buildInsert('courses', $payload);
        return $this->getCourses();
    }

    public function updateCourse(array $payload): array
    {
        $courseId = (int) ($payload['course_id'] ?? 0);
        if ($courseId <= 0) {
            throw new RuntimeException('course_id is required.');
        }

        $this->buildUpdate('courses', $payload, 'course_id', $courseId);
        return $this->getCourses();
    }

    public function deleteCourse(int $courseId): bool
    {
        return $this->buildDelete('courses', 'course_id', $courseId);
    }

    public function getSections(): array
    {
        $statusSelect = $this->hasColumn('course_sections', 'status') ? ', cs.status' : '';
        return $this->fetchAll(
            "SELECT
                cs.section_id,
                c.course_code,
                sem.semester_name,
                sem.year,
                cs.section_name,
                cs.instructor_name,
                cs.room_no,
                cs.day_of_week,
                cs.start_time,
                cs.end_time,
                cs.seat_limit,
                cs.seat_taken{$statusSelect}
             FROM course_sections cs
             INNER JOIN courses c ON cs.course_id = c.course_id
             INNER JOIN semesters sem ON cs.semester_id = sem.semester_id
             ORDER BY sem.year DESC, c.course_code ASC, cs.section_name ASC"
        );
    }

    public function createSection(array $payload): array
    {
        foreach (['course_id', 'semester_id', 'section_name'] as $field) {
            if (empty($payload[$field])) {
                throw new RuntimeException("{$field} is required.");
            }
        }

        $this->buildInsert('course_sections', $payload);
        return $this->getSections();
    }

    public function updateSection(array $payload): array
    {
        $sectionId = (int) ($payload['section_id'] ?? 0);
        if ($sectionId <= 0) {
            throw new RuntimeException('section_id is required.');
        }

        $this->buildUpdate('course_sections', $payload, 'section_id', $sectionId);
        return $this->getSections();
    }

    public function deleteSection(int $sectionId): bool
    {
        return $this->buildDelete('course_sections', 'section_id', $sectionId);
    }

    public function getDepartments(): array
    {
        return $this->fetchAll('SELECT department_id, department_name, department_code FROM departments ORDER BY department_name ASC');
    }

    public function createDepartment(array $payload): array
    {
        foreach (['department_name', 'department_code'] as $field) {
            if (empty($payload[$field])) {
                throw new RuntimeException("{$field} is required.");
            }
        }
        $this->buildInsert('departments', $payload);
        return $this->getDepartments();
    }

    public function updateDepartment(array $payload): array
    {
        $departmentId = (int) ($payload['department_id'] ?? 0);
        if ($departmentId <= 0) {
            throw new RuntimeException('department_id is required.');
        }
        $this->buildUpdate('departments', $payload, 'department_id', $departmentId);
        return $this->getDepartments();
    }

    public function deleteDepartment(int $departmentId): bool
    {
        return $this->buildDelete('departments', 'department_id', $departmentId);
    }

    public function getSemesters(): array
    {
        return $this->fetchAll('SELECT * FROM semesters ORDER BY year DESC, semester_id DESC');
    }

    public function createSemester(array $payload): array
    {
        foreach (['semester_name', 'year'] as $field) {
            if (empty($payload[$field])) {
                throw new RuntimeException("{$field} is required.");
            }
        }
        $this->buildInsert('semesters', $payload);
        return $this->getSemesters();
    }

    public function updateSemester(array $payload): array
    {
        $semesterId = (int) ($payload['semester_id'] ?? 0);
        if ($semesterId <= 0) {
            throw new RuntimeException('semester_id is required.');
        }
        $this->buildUpdate('semesters', $payload, 'semester_id', $semesterId);
        return $this->getSemesters();
    }

    public function deleteSemester(int $semesterId): bool
    {
        return $this->buildDelete('semesters', 'semester_id', $semesterId);
    }

    public function getSeatManagement(): array
    {
        $rows = $this->fetchAll(
            "SELECT
                cs.section_id,
                c.course_code,
                c.course_title,
                cs.section_name,
                cs.seat_limit,
                cs.seat_taken
             FROM course_sections cs
             INNER JOIN courses c ON cs.course_id = c.course_id
             ORDER BY c.course_code ASC, cs.section_name ASC"
        );
        foreach ($rows as &$row) {
            $row['available_seat'] = (int) $row['seat_limit'] - (int) $row['seat_taken'];
            $row['status'] = $row['available_seat'] > 0 ? 'open' : 'full';
        }
        return $rows;
    }

    public function reportStudentRegistrationSummary(): array
    {
        return $this->fetchAll(
            "SELECT
                s.student_id_no,
                u.full_name,
                COUNT(e.enrollment_id) AS total_registered_courses,
                COALESCE(SUM(c.credit), 0) AS total_credits
             FROM students s
             INNER JOIN users u ON s.user_id = u.user_id
             LEFT JOIN enrollments e ON s.student_id = e.student_id AND e.enrollment_status = 'enrolled'
             LEFT JOIN course_sections cs ON e.section_id = cs.section_id
             LEFT JOIN courses c ON cs.course_id = c.course_id
             GROUP BY s.student_id, s.student_id_no, u.full_name
             ORDER BY u.full_name ASC"
        );
    }

    public function reportCourseWiseStudentList(): array
    {
        return $this->fetchAll(
            "SELECT
                c.course_code,
                c.course_title,
                COUNT(e.enrollment_id) AS total_students
             FROM courses c
             LEFT JOIN course_sections cs ON c.course_id = cs.course_id
             LEFT JOIN enrollments e ON cs.section_id = e.section_id AND e.enrollment_status = 'enrolled'
             GROUP BY c.course_id, c.course_code, c.course_title
             ORDER BY c.course_code ASC"
        );
    }

    public function reportSemesterWise(): array
    {
        return $this->fetchAll(
            "SELECT
                sem.semester_name,
                sem.year,
                COUNT(rr.request_id) AS total_requests,
                SUM(CASE WHEN rr.request_status = 'approved' THEN 1 ELSE 0 END) AS approved_requests,
                SUM(CASE WHEN rr.request_status = 'rejected' THEN 1 ELSE 0 END) AS rejected_requests,
                SUM(CASE WHEN rr.request_status = 'pending' THEN 1 ELSE 0 END) AS pending_requests
             FROM semesters sem
             LEFT JOIN registration_requests rr ON sem.semester_id = rr.semester_id
             GROUP BY sem.semester_id, sem.semester_name, sem.year
             ORDER BY sem.year DESC, sem.semester_id DESC"
        );
    }

    public function getNotifications(): array
    {
        return $this->fetchAll('SELECT notification_id, title, message, is_read, created_at FROM notifications ORDER BY created_at DESC, notification_id DESC');
    }

    public function createNotification(array $payload): array
    {
        foreach (['title', 'message'] as $field) {
            if (empty($payload[$field])) {
                throw new RuntimeException("{$field} is required.");
            }
        }

        $targetUsers = $this->fetchAll('SELECT user_id FROM users');
        if (!$targetUsers) {
            throw new RuntimeException('No users available for notification delivery.');
        }

        $firstNotificationId = 0;
        foreach ($targetUsers as $user) {
            $notificationId = $this->buildInsert('notifications', [
                'user_id' => $user['user_id'],
                'title' => $payload['title'],
                'message' => $payload['message'],
                'is_read' => 0,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
            if ($firstNotificationId === 0) {
                $firstNotificationId = $notificationId;
            }
        }

        return $this->fetchOne('SELECT notification_id, title, message, is_read, created_at FROM notifications WHERE notification_id = ? LIMIT 1', [$firstNotificationId]);
    }

    public function getProfile(int $userId): array
    {
        $row = $this->fetchOne('SELECT user_id, full_name, email, phone, role FROM users WHERE user_id = ? LIMIT 1', [$userId]);
        if (!$row) {
            throw new RuntimeException('Admin profile not found.');
        }
        return $row;
    }

    private function recentRegistrations(): array
    {
        $createdColumn = $this->firstExistingColumn('enrollments', ['created_at', 'enrolled_at', 'registered_at']);
        $dateSelect = $createdColumn ? "e.{$createdColumn} AS registered_at" : 'NULL AS registered_at';

        return $this->fetchAll(
            "SELECT
                s.student_id_no,
                c.course_code,
                cs.section_name,
                {$dateSelect}
             FROM enrollments e
             INNER JOIN students s ON e.student_id = s.student_id
             INNER JOIN course_sections cs ON e.section_id = cs.section_id
             INNER JOIN courses c ON cs.course_id = c.course_id
             ORDER BY e.enrollment_id DESC
             LIMIT 10"
        );
    }

    private function recentRequestRows(): array
    {
        return $this->fetchAll(
            "SELECT
                u.full_name AS student_name,
                s.student_id_no,
                c.course_code,
                c.course_title,
                cs.section_name,
                rr.request_type,
                rr.request_status,
                rr.requested_at
             FROM registration_requests rr
             INNER JOIN students s ON rr.student_id = s.student_id
             INNER JOIN users u ON s.user_id = u.user_id
             INNER JOIN registration_request_details rrd ON rr.request_id = rrd.request_id
             INNER JOIN course_sections cs ON rrd.section_id = cs.section_id
             INNER JOIN courses c ON cs.course_id = c.course_id
             ORDER BY rr.requested_at DESC, rr.request_id DESC
             LIMIT 10"
        );
    }

    private function activityLogs(): array
    {
        return $this->fetchAll(
            "SELECT
                u.full_name AS admin_name,
                aal.action,
                TIME_FORMAT(aal.action_at, '%h:%i %p') AS action_time
             FROM admin_action_logs aal
             INNER JOIN users u ON aal.admin_user_id = u.user_id
             ORDER BY aal.action_at DESC, aal.action_id DESC
             LIMIT 10"
        );
    }

    private function resolveAdvisorIdForDepartment(int $departmentId, ?int $advisorId = null): ?int
    {
        if ($advisorId) {
            $advisor = $this->fetchOne('SELECT advisor_id FROM advisors WHERE advisor_id = ? LIMIT 1', [$advisorId]);
            if ($advisor) {
                return (int) $advisor['advisor_id'];
            }
        }

        $advisor = $this->fetchOne(
            'SELECT advisor_id FROM advisors WHERE department_id = ? ORDER BY advisor_id ASC LIMIT 1',
            [$departmentId]
        );
        if ($advisor) {
            return (int) $advisor['advisor_id'];
        }

        $fallbackAdvisor = $this->fetchOne('SELECT advisor_id FROM advisors ORDER BY advisor_id ASC LIMIT 1');
        return $fallbackAdvisor ? (int) $fallbackAdvisor['advisor_id'] : null;
    }
}
