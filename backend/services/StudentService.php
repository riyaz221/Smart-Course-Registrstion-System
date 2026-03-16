<?php

require_once __DIR__ . '/BaseService.php';

class StudentService extends BaseService
{
    private array $academicLevels;
    private array $academicPlans;

    public function __construct()
    {
        parent::__construct();
        $config = require __DIR__ . '/../config/academic_plan.php';
        $this->academicLevels = $config['levels'] ?? [];
        $this->academicPlans = $config['plans'] ?? [];
    }

    public function getStudentRecordByUserId(int $userId): ?array
    {
        return $this->fetchOne(
            "SELECT
                s.*,
                u.full_name,
                u.email,
                d.department_name,
                d.department_code
             FROM students s
             INNER JOIN users u ON s.user_id = u.user_id
             LEFT JOIN departments d ON s.department_id = d.department_id
             WHERE s.user_id = ?
             LIMIT 1",
            [$userId]
        );
    }

    public function getProfile(int $userId): array
    {
        $student = $this->requireStudentRecord($userId);
        $advisor = $this->fetchOne(
            "SELECT u.full_name
             FROM advisors a
             INNER JOIN users u ON a.user_id = u.user_id
             WHERE a.advisor_id = ?
             LIMIT 1",
            [$student['advisor_id'] ?? 0]
        );
        $runningSemester = $this->currentRunningSemester();
        $academicLevel = $this->determineAcademicLevel($student);

        return [
            'full_name' => $student['full_name'],
            'email' => $student['email'],
            'student_id_no' => $student['student_id_no'],
            'department_name' => $student['department_name'] ?? '',
            'semester' => $academicLevel,
            'current_student_academic_level' => $academicLevel,
            'current_running_semester' => $this->runningSemesterLabel($runningSemester),
            'advisor_name' => $advisor['full_name'] ?? '',
            'completed_credits' => (float) ($student['completed_credits'] ?? 0),
            'cgpa' => (float) ($student['cgpa'] ?? 0),
            'max_credit_limit' => (float) ($student['max_credit_limit'] ?? 0),
        ];
    }

    public function getDashboard(int $userId): array
    {
        $student = $this->requireStudentRecord($userId);
        $completedCourses = $this->completedCoursesForStudent((int) $student['student_id']);
        $registeredCourses = $this->currentRegisteredCoursesForStudent((int) $student['student_id']);
        $eligibleCourses = $this->availableCoursesForStudent($student);
        $requests = $this->getRequests($userId);
        $notifications = $this->getNotifications($userId);
        $pendingRequests = array_values(array_filter($requests, fn ($row) => ($row['request_status'] ?? '') === 'pending'));
        $todaysClasses = array_values(array_filter(
            $registeredCourses,
            fn ($course) => strcasecmp((string) ($course['day_of_week'] ?? ''), date('l')) === 0
        ));

        return [
            'current_student_academic_level' => $this->determineAcademicLevel($student),
            'current_running_semester' => $this->runningSemesterLabel($this->currentRunningSemester()),
            'completed_courses' => $completedCourses,
            'current_registered_courses' => $registeredCourses,
            'eligible_available_courses' => $eligibleCourses,
            'total_registered_courses' => count($registeredCourses),
            'total_registered_credits' => array_sum(array_map(fn ($row) => (float) ($row['credit'] ?? 0), $registeredCourses)),
            'pending_requests_count' => count($pendingRequests),
            'unread_notifications_count' => count(array_filter($notifications, fn ($row) => empty($row['is_read']))),
            'registered_course_items' => array_map(fn ($row) => [
                'course_code' => $row['course_code'],
                'section_name' => $row['section_name'],
                'credit' => (float) $row['credit'],
            ], $registeredCourses),
            'pending_request_items' => array_map(fn ($row) => [
                'request_type' => $row['request_type'],
                'course_code' => $row['course_code'],
                'section_name' => $row['section_name'],
            ], $pendingRequests),
            'todays_classes' => array_slice($todaysClasses, 0, 10),
            'recent_notifications' => array_slice($notifications, 0, 5),
            'recent_requests' => array_slice($requests, 0, 5),
        ];
    }

    public function getAvailableCourses(int $userId): array
    {
        $student = $this->requireStudentRecord($userId);
        return $this->availableCoursesForStudent($student);
    }

    public function getCompletedCourses(int $userId): array
    {
        $student = $this->requireStudentRecord($userId);
        return $this->completedCoursesForStudent((int) $student['student_id']);
    }

    public function createAddRequest(int $userId, array $payload): array
    {
        $student = $this->requireStudentRecord($userId);
        $sectionIds = array_values(array_unique($this->extractSectionIds($payload)));
        $selectionCount = count($sectionIds);
        if ($selectionCount < 1 || $selectionCount > 4) {
            throw new RuntimeException('Please select between 1 and 4 courses in one add request.');
        }

        $runningSemester = $this->currentRunningSemester();
        if (!$runningSemester) {
            throw new RuntimeException('No running registration semester is configured.');
        }

        $sections = $this->fetchSectionRowsByIds($sectionIds, (int) $runningSemester['semester_id']);
        if (count($sections) !== count($sectionIds)) {
            throw new RuntimeException('One or more selected section_ids are invalid for the running registration term.');
        }

        $distinctCourseIds = array_values(array_unique(array_map(static fn ($row) => (int) $row['course_id'], $sections)));
        if (count($distinctCourseIds) !== count($sections)) {
            throw new RuntimeException('Please select only one section per course.');
        }

        $this->assertSectionsEligibleForAddRequest($student, $sections);
        $this->assertCreditLimitForAddRequest(
            (int) $student['student_id'],
            (float) ($student['max_credit_limit'] ?? 0),
            $sections
        );
        $advisorId = $this->resolveAdvisorIdForStudent($student);

        $requestId = $this->nextRegistrationRequestId();
        $this->buildInsert('registration_requests', [
            'request_id' => $requestId,
            'student_id' => $student['student_id'],
            'advisor_id' => $advisorId,
            'semester_id' => $runningSemester['semester_id'] ?? null,
            'request_type' => 'add',
            'request_status' => 'pending',
            'requested_at' => date('Y-m-d H:i:s'),
            'reviewed_at' => null,
            'advisor_comment' => null,
        ]);

        foreach ($sections as $section) {
            $this->buildInsert('registration_request_details', [
                'request_id' => $requestId,
                'section_id' => $section['section_id'],
            ]);
        }

        $courseCodes = implode(', ', array_map(static fn ($section) => $section['course_code'], $sections));
        $this->createNotificationForUser(
            (int) $userId,
            'Add Request Submitted',
            "Your add request for {$courseCodes} has been submitted for advisor review."
        );

        if ($advisorId) {
            $advisorUser = $this->fetchOne('SELECT user_id FROM advisors WHERE advisor_id = ? LIMIT 1', [$advisorId]);
            if ($advisorUser) {
                $this->createNotificationForUser(
                    (int) $advisorUser['user_id'],
                    'New Registration Request',
                    "A new add request from {$this->studentNameByUserId($userId)} is waiting for approval."
                );
            }
        }

        return [
            'request_id' => $requestId,
            'request_type' => 'add',
            'request_status' => 'pending',
            'sections' => $sections,
        ];
    }

    public function createDropRequest(int $userId, array $payload): array
    {
        $student = $this->requireStudentRecord($userId);
        $sectionIds = $this->extractSectionIds($payload);
        if (!$sectionIds) {
            throw new RuntimeException('At least one section_id is required.');
        }

        $this->assertSectionsCanBeDropped((int) $student['student_id'], $sectionIds);

        $requestId = $this->nextRegistrationRequestId();
        $runningSemester = $this->currentRunningSemester();
        $this->buildInsert('registration_requests', [
            'request_id' => $requestId,
            'student_id' => $student['student_id'],
            'advisor_id' => $student['advisor_id'] ?? null,
            'semester_id' => $runningSemester['semester_id'] ?? null,
            'request_type' => 'drop',
            'request_status' => 'pending',
            'requested_at' => date('Y-m-d H:i:s'),
            'reviewed_at' => null,
            'advisor_comment' => null,
        ]);

        foreach ($sectionIds as $sectionId) {
            $this->buildInsert('registration_request_details', [
                'request_id' => $requestId,
                'section_id' => $sectionId,
            ]);
        }

        $this->createNotificationForUser(
            (int) $userId,
            'Drop Request Submitted',
            'Your drop request has been submitted for advisor review.'
        );

        if (!empty($student['advisor_id'])) {
            $advisorUser = $this->fetchOne('SELECT user_id FROM advisors WHERE advisor_id = ? LIMIT 1', [$student['advisor_id']]);
            if ($advisorUser) {
                $this->createNotificationForUser(
                    (int) $advisorUser['user_id'],
                    'New Registration Request',
                    "A new drop request from {$this->studentNameByUserId($userId)} is waiting for approval."
                );
            }
        }

        return [
            'request_id' => $requestId,
            'request_type' => 'drop',
            'request_status' => 'pending',
        ];
    }

    public function getCurrentRegisteredCourses(int $userId): array
    {
        $student = $this->requireStudentRecord($userId);
        return $this->currentRegisteredCoursesForStudent((int) $student['student_id']);
    }

    public function getRegisteredCourses(int $userId): array
    {
        return $this->getCurrentRegisteredCourses($userId);
    }

    public function getClassSchedule(int $userId): array
    {
        return $this->getRegisteredCourses($userId);
    }

    public function getRequests(int $userId): array
    {
        $student = $this->requireStudentRecord($userId);
        $rows = $this->fetchAll(
            "SELECT
                rr.request_id,
                rr.request_type,
                rr.request_status,
                rr.advisor_comment,
                rr.requested_at,
                rr.reviewed_at,
                c.course_code,
                c.course_title,
                c.credit,
                cs.section_name
             FROM registration_requests rr
             INNER JOIN registration_request_details rrd ON rr.request_id = rrd.request_id
             INNER JOIN course_sections cs ON rrd.section_id = cs.section_id
             INNER JOIN courses c ON cs.course_id = c.course_id
             WHERE rr.student_id = ?
             ORDER BY rr.requested_at DESC, rr.request_id DESC",
            [$student['student_id']]
        );

        foreach ($rows as &$row) {
            $row['request_id'] = (int) $row['request_id'];
            $row['credit'] = (float) $row['credit'];
        }
        return $rows;
    }

    public function getNotifications(int $userId): array
    {
        $rows = $this->fetchAll(
            'SELECT notification_id, title, message, is_read, created_at FROM notifications WHERE user_id = ? ORDER BY created_at DESC, notification_id DESC',
            [$userId]
        );

        foreach ($rows as &$row) {
            $row['notification_id'] = (int) $row['notification_id'];
            $row['is_read'] = (int) $row['is_read'];
        }
        return $rows;
    }

    public function markNotificationsRead(int $userId, array $payload): array
    {
        $ids = array_values(array_filter(array_map('intval', $payload['notification_ids'] ?? [])));
        if ($ids) {
            $placeholders = implode(', ', array_fill(0, count($ids), '?'));
            $this->execute(
                "UPDATE notifications SET is_read = 1 WHERE user_id = ? AND notification_id IN ({$placeholders})",
                array_merge([$userId], $ids)
            );
        } else {
            $this->execute('UPDATE notifications SET is_read = 1 WHERE user_id = ?', [$userId]);
        }

        return $this->getNotifications($userId);
    }

    public function clearNotifications(int $userId, array $payload = []): array
    {
        $ids = array_values(array_filter(array_map('intval', $payload['notification_ids'] ?? [])));
        if ($ids) {
            $placeholders = implode(', ', array_fill(0, count($ids), '?'));
            $this->execute(
                "DELETE FROM notifications WHERE user_id = ? AND notification_id IN ({$placeholders})",
                array_merge([$userId], $ids)
            );
        } else {
            $this->execute('DELETE FROM notifications WHERE user_id = ?', [$userId]);
        }

        return $this->getNotifications($userId);
    }

    private function requireStudentRecord(int $userId): array
    {
        $student = $this->getStudentRecordByUserId($userId);
        if (!$student) {
            throw new RuntimeException('Student record not found.');
        }
        return $student;
    }

    private function currentRunningSemester(): ?array
    {
        $semester = $this->fetchOne(
            "SELECT *
             FROM semesters
             WHERE LOWER(COALESCE(status, '')) = 'running'
             ORDER BY year DESC, semester_id DESC
             LIMIT 1"
        );

        if ($semester) {
            return $semester;
        }

        $semester = $this->fetchOne(
            "SELECT *
             FROM semesters
             WHERE LOWER(COALESCE(status, '')) = 'active'
             ORDER BY year DESC, semester_id DESC
             LIMIT 1"
        );

        return $semester ?: $this->activeSemester();
    }

    private function runningSemesterLabel(?array $semester): string
    {
        if (!$semester) {
            return 'Not configured';
        }

        return trim(sprintf('%s %s', $semester['semester_name'] ?? '', $semester['year'] ?? ''));
    }

    private function determineAcademicLevel(array $student): string
    {
        if ($this->hasColumn('students', 'semester') && !empty($student['semester'])) {
            $level = trim((string) $student['semester']);
            if (in_array($level, $this->academicLevels, true)) {
                return $level;
            }
        }

        $completedCredits = (float) ($student['completed_credits'] ?? 0);
        if ($completedCredits > 0) {
            $index = min((int) floor($completedCredits / 15), max(count($this->academicLevels) - 1, 0));
            return $this->academicLevels[$index] ?? '1.1';
        }

        $completedCount = count(array_filter(
            $this->completedCoursesForStudent((int) $student['student_id']),
            static fn ($course) => !empty($course['passed'])
        ));
        $index = min((int) floor($completedCount / 4), max(count($this->academicLevels) - 1, 0));
        return $this->academicLevels[$index] ?? '1.1';
    }

    private function extractSectionIds(array $payload): array
    {
        if (!empty($payload['section_ids']) && is_array($payload['section_ids'])) {
            return array_values(array_filter(array_map('intval', $payload['section_ids'])));
        }
        if (!empty($payload['section_id'])) {
            return [(int) $payload['section_id']];
        }
        return [];
    }

    private function fetchSectionRowsByIds(array $sectionIds, int $semesterId): array
    {
        $placeholders = implode(', ', array_fill(0, count($sectionIds), '?'));
        $rows = $this->fetchAll(
            "SELECT
                cs.section_id,
                cs.semester_id,
                cs.section_name,
                cs.instructor_name,
                cs.day_of_week,
                cs.start_time,
                cs.end_time,
                cs.room_no,
                cs.seat_limit,
                cs.seat_taken,
                cs.status,
                c.course_id,
                c.department_id,
                c.course_code,
                c.course_title,
                c.credit,
                sem.semester_name,
                sem.year
             FROM course_sections cs
             INNER JOIN courses c ON cs.course_id = c.course_id
             INNER JOIN semesters sem ON cs.semester_id = sem.semester_id
             WHERE cs.section_id IN ({$placeholders})
               AND cs.semester_id = ?",
            array_merge($sectionIds, [$semesterId])
        );

        foreach ($rows as &$row) {
            $row = $this->formatSectionForResponse($row);
        }

        return $rows;
    }

    private function fetchSectionsByCourseCodes(array $courseCodes, int $departmentId, int $semesterId): array
    {
        $placeholders = implode(', ', array_fill(0, count($courseCodes), '?'));
        $rows = $this->fetchAll(
            "SELECT
                cs.section_id,
                cs.semester_id,
                cs.section_name,
                cs.instructor_name,
                cs.day_of_week,
                cs.start_time,
                cs.end_time,
                cs.room_no,
                cs.seat_limit,
                cs.seat_taken,
                cs.status,
                c.course_id,
                c.department_id,
                c.course_code,
                c.course_title,
                c.credit,
                sem.semester_name,
                sem.year
             FROM course_sections cs
             INNER JOIN courses c ON cs.course_id = c.course_id
             INNER JOIN semesters sem ON cs.semester_id = sem.semester_id
             WHERE cs.semester_id = ?
               AND c.department_id = ?
               AND c.course_code IN ({$placeholders})
             ORDER BY c.course_code ASC, cs.section_name ASC",
            array_merge([$semesterId, $departmentId], $courseCodes)
        );

        foreach ($rows as &$row) {
            $row = $this->formatSectionForResponse($row);
        }

        return $rows;
    }

    private function formatSectionForResponse(array $row): array
    {
        $row['section_id'] = (int) $row['section_id'];
        $row['course_id'] = (int) $row['course_id'];
        $row['department_id'] = (int) ($row['department_id'] ?? 0);
        $row['credit'] = (float) $row['credit'];
        $row['seat_limit'] = (int) ($row['seat_limit'] ?? 0);
        $row['seat_taken'] = (int) ($row['seat_taken'] ?? 0);
        $row['available_seat'] = max($row['seat_limit'] - $row['seat_taken'], 0);
        $row['year'] = (int) ($row['year'] ?? 0);
        return $row;
    }

    private function createNotificationForUser(int $userId, string $title, string $message): void
    {
        $this->buildInsert('notifications', [
            'user_id' => $userId,
            'title' => $title,
            'message' => $message,
            'is_read' => 0,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    private function studentNameByUserId(int $userId): string
    {
        $row = $this->fetchOne('SELECT full_name FROM users WHERE user_id = ? LIMIT 1', [$userId]);
        return $row['full_name'] ?? 'Student';
    }

    private function nextRegistrationRequestId(): int
    {
        $row = $this->fetchOne('SELECT COALESCE(MAX(request_id), 9000) + 1 AS next_id FROM registration_requests');
        return (int) ($row['next_id'] ?? 9001);
    }

    private function availableCoursesForStudent(array $student): array
    {
        $runningSemester = $this->currentRunningSemester();
        if (!$runningSemester) {
            return [];
        }

        $academicLevel = $this->determineAcademicLevel($student);
        $plannedCourseCodes = $this->plannedCourseCodes((string) ($student['department_code'] ?? ''), $academicLevel);
        if (!$plannedCourseCodes) {
            return [];
        }

        $rows = $this->fetchSectionsByCourseCodes(
            $plannedCourseCodes,
            (int) ($student['department_id'] ?? 0),
            (int) $runningSemester['semester_id']
        );
        $completedCourseIds = $this->passedCompletedCourseIds((int) $student['student_id']);
        $enrolledCourseIds = $this->currentEnrolledCourseIds((int) $student['student_id'], (int) $runningSemester['semester_id']);
        $pendingCourseIds = $this->pendingRequestedCourseIds((int) $student['student_id']);

        $results = [];
        foreach ($rows as $row) {
            $courseId = (int) $row['course_id'];
            if (in_array($courseId, $completedCourseIds, true) || in_array($courseId, $enrolledCourseIds, true) || in_array($courseId, $pendingCourseIds, true)) {
                continue;
            }

            $prerequisite = $this->prerequisiteStatus($courseId, $completedCourseIds);
            $addableStatus = 'Eligible';
            if (!$prerequisite['met']) {
                $addableStatus = 'Prerequisite Not Met';
            } elseif ((int) $row['available_seat'] <= 0 || strtolower((string) ($row['status'] ?? 'open')) !== 'open') {
                $addableStatus = 'Seat Full';
            }

            $results[] = [
                'section_id' => (int) $row['section_id'],
                'course_id' => $courseId,
                'course_code' => $row['course_code'],
                'course_title' => $row['course_title'],
                'credit' => (float) $row['credit'],
                'section_name' => $row['section_name'],
                'instructor_name' => $row['instructor_name'] ?? '',
                'day_of_week' => $row['day_of_week'] ?? '',
                'start_time' => $row['start_time'] ?? '',
                'end_time' => $row['end_time'] ?? '',
                'room_no' => $row['room_no'] ?? '',
                'available_seat' => (int) $row['available_seat'],
                'semester_name' => $row['semester_name'] ?? '',
                'year' => (int) ($row['year'] ?? 0),
                'prerequisite_status' => $prerequisite['label'],
                'addable_status' => $addableStatus,
            ];
        }

        return $results;
    }

    private function completedCoursesForStudent(int $studentId): array
    {
        $rows = $this->fetchAll(
            "SELECT
                c.course_id,
                c.course_code,
                c.course_title,
                c.credit,
                scc.grade,
                COALESCE(
                    (
                        SELECT sem.semester_name
                        FROM enrollments e2
                        INNER JOIN course_sections cs2 ON e2.section_id = cs2.section_id
                        INNER JOIN semesters sem ON cs2.semester_id = sem.semester_id
                        WHERE e2.student_id = scc.student_id
                          AND cs2.course_id = scc.course_id
                        ORDER BY sem.year DESC, sem.semester_id DESC
                        LIMIT 1
                    ),
                    'N/A'
                ) AS semester_name,
                (
                    SELECT sem.year
                    FROM enrollments e2
                    INNER JOIN course_sections cs2 ON e2.section_id = cs2.section_id
                    INNER JOIN semesters sem ON cs2.semester_id = sem.semester_id
                    WHERE e2.student_id = scc.student_id
                      AND cs2.course_id = scc.course_id
                    ORDER BY sem.year DESC, sem.semester_id DESC
                    LIMIT 1
                ) AS year
             FROM student_completed_courses scc
             INNER JOIN courses c ON scc.course_id = c.course_id
             WHERE scc.student_id = ?
             ORDER BY c.course_code ASC",
            [$studentId]
        );

        foreach ($rows as &$row) {
            $row['course_id'] = (int) $row['course_id'];
            $row['credit'] = (float) $row['credit'];
            $row['year'] = $row['year'] !== null ? (int) $row['year'] : null;
            $row['passed'] = $this->isPassingGrade((string) ($row['grade'] ?? '')) ? 1 : 0;
            $row['grade_point'] = $this->gradePointFromGrade((string) ($row['grade'] ?? ''));
        }

        $indexed = [];
        foreach ($rows as $row) {
            $indexed[(string) $row['course_code']] = $row;
        }

        foreach ($this->inferredCompletedCoursesForStudent($studentId) as $row) {
            $indexed[(string) $row['course_code']] = $indexed[(string) $row['course_code']] ?? $row;
        }

        return array_values($indexed);
    }

    private function currentRegisteredCoursesForStudent(int $studentId): array
    {
        $runningSemester = $this->currentRunningSemester();
        $sql = "
            SELECT
                e.enrollment_id,
                cs.section_id,
                c.course_id,
                c.course_code,
                c.course_title,
                c.credit,
                cs.section_name,
                cs.instructor_name,
                cs.day_of_week,
                cs.start_time,
                cs.end_time,
                cs.room_no,
                e.enrollment_status
            FROM enrollments e
            INNER JOIN course_sections cs ON e.section_id = cs.section_id
            INNER JOIN courses c ON cs.course_id = c.course_id
            WHERE e.student_id = ?
              AND e.enrollment_status = 'enrolled'
        ";
        $params = [$studentId];
        if ($runningSemester) {
            $sql .= ' AND cs.semester_id = ?';
            $params[] = $runningSemester['semester_id'];
        }
        $sql .= ' ORDER BY c.course_code ASC, cs.section_name ASC';

        $rows = $this->fetchAll($sql, $params);
        foreach ($rows as &$row) {
            $row['enrollment_id'] = (int) $row['enrollment_id'];
            $row['section_id'] = (int) $row['section_id'];
            $row['course_id'] = (int) $row['course_id'];
            $row['credit'] = (float) $row['credit'];
        }

        return $rows;
    }

    private function assertSectionsEligibleForAddRequest(array $student, array $sections): void
    {
        $studentId = (int) $student['student_id'];
        $runningSemester = $this->currentRunningSemester();
        $departmentId = (int) ($student['department_id'] ?? 0);
        $plannedCourseCodes = $this->plannedCourseCodes((string) ($student['department_code'] ?? ''), $this->determineAcademicLevel($student));
        $completedCourseIds = $this->passedCompletedCourseIds($studentId);
        $enrolledCourseIds = $this->currentEnrolledCourseIds($studentId, (int) ($runningSemester['semester_id'] ?? 0));
        $pendingCourseIds = $this->pendingRequestedCourseIds($studentId);

        foreach ($sections as $section) {
            if ((int) $section['department_id'] !== $departmentId) {
                throw new RuntimeException('Selected courses must belong to the student department.');
            }
            if (!in_array($section['course_code'], $plannedCourseCodes, true)) {
                throw new RuntimeException('Not In Current Academic Semester Plan.');
            }
            if (in_array((int) $section['course_id'], $completedCourseIds, true)) {
                throw new RuntimeException('Already Completed.');
            }
            if (in_array((int) $section['course_id'], $enrolledCourseIds, true)) {
                throw new RuntimeException('Already Enrolled.');
            }
            if (in_array((int) $section['course_id'], $pendingCourseIds, true)) {
                throw new RuntimeException('Pending Request Exists.');
            }
            if (!$this->prerequisiteStatus((int) $section['course_id'], $completedCourseIds)['met']) {
                throw new RuntimeException('Prerequisite Not Met.');
            }
            if ((int) $section['available_seat'] <= 0 || strtolower((string) ($section['status'] ?? 'open')) !== 'open') {
                throw new RuntimeException('Selected section is not open for registration.');
            }
        }
    }

    private function assertSectionsCanBeDropped(int $studentId, array $sectionIds): void
    {
        $placeholders = implode(', ', array_fill(0, count($sectionIds), '?'));
        $enrolled = $this->fetchAll(
            "SELECT DISTINCT section_id
             FROM enrollments
             WHERE student_id = ?
               AND enrollment_status = 'enrolled'
               AND section_id IN ({$placeholders})",
            array_merge([$studentId], $sectionIds)
        );

        $enrolledIds = array_map(static fn ($row) => (int) $row['section_id'], $enrolled);
        foreach ($sectionIds as $sectionId) {
            if (!in_array((int) $sectionId, $enrolledIds, true)) {
                throw new RuntimeException('Only currently enrolled courses can be dropped.');
            }
        }

        $pendingDrop = $this->fetchAll(
            "SELECT DISTINCT rrd.section_id
             FROM registration_requests rr
             INNER JOIN registration_request_details rrd ON rr.request_id = rrd.request_id
             WHERE rr.student_id = ?
               AND rr.request_type = 'drop'
               AND rr.request_status = 'pending'
               AND rrd.section_id IN ({$placeholders})",
            array_merge([$studentId], $sectionIds)
        );

        if ($pendingDrop) {
            throw new RuntimeException('A drop request is already pending for this course.');
        }
    }

    private function assertCreditLimitForAddRequest(int $studentId, float $maxCreditLimit, array $sections): void
    {
        if ($maxCreditLimit <= 0) {
            return;
        }

        $currentCredits = $this->currentEnrolledCredits($studentId);
        $pendingAddCredits = $this->pendingAddCredits($studentId);
        $requestedCredits = array_sum(array_map(static fn ($section) => (float) ($section['credit'] ?? 0), $sections));
        $projectedCredits = $currentCredits + $pendingAddCredits + $requestedCredits;

        if ($projectedCredits > $maxCreditLimit) {
            throw new RuntimeException(sprintf(
                'Credit Limit Exceeded. Current enrolled credits: %.1f, pending add credits: %.1f, requested credits: %.1f, max limit: %.1f.',
                $currentCredits,
                $pendingAddCredits,
                $requestedCredits,
                $maxCreditLimit
            ));
        }
    }

    private function currentEnrolledCredits(int $studentId): float
    {
        $runningSemester = $this->currentRunningSemester();
        $sql = "
            SELECT COALESCE(SUM(c.credit), 0) AS total_credits
            FROM enrollments e
            INNER JOIN course_sections cs ON e.section_id = cs.section_id
            INNER JOIN courses c ON cs.course_id = c.course_id
            WHERE e.student_id = ?
              AND e.enrollment_status = 'enrolled'
        ";
        $params = [$studentId];
        if ($runningSemester) {
            $sql .= ' AND cs.semester_id = ?';
            $params[] = $runningSemester['semester_id'];
        }

        $row = $this->fetchOne($sql, $params);

        return (float) ($row['total_credits'] ?? 0);
    }

    private function pendingAddCredits(int $studentId): float
    {
        $row = $this->fetchOne(
            "SELECT COALESCE(SUM(c.credit), 0) AS total_credits
             FROM registration_requests rr
             INNER JOIN registration_request_details rrd ON rr.request_id = rrd.request_id
             INNER JOIN course_sections cs ON rrd.section_id = cs.section_id
             INNER JOIN courses c ON cs.course_id = c.course_id
             WHERE rr.student_id = ?
               AND rr.request_type = 'add'
               AND rr.request_status = 'pending'",
            [$studentId]
        );

        return (float) ($row['total_credits'] ?? 0);
    }

    private function passedCompletedCourseIds(int $studentId): array
    {
        return array_map(
            static fn ($row) => (int) $row['course_id'],
            array_filter(
                $this->completedCoursesForStudent($studentId),
                static fn ($row) => !empty($row['passed'])
            )
        );
    }

    private function currentEnrolledCourseIds(int $studentId, int $semesterId): array
    {
        $sql = "
            SELECT DISTINCT c.course_id
            FROM enrollments e
            INNER JOIN course_sections cs ON e.section_id = cs.section_id
            INNER JOIN courses c ON cs.course_id = c.course_id
            WHERE e.student_id = ?
              AND e.enrollment_status = 'enrolled'
        ";
        $params = [$studentId];
        if ($semesterId > 0) {
            $sql .= ' AND cs.semester_id = ?';
            $params[] = $semesterId;
        }

        return array_map(
            static fn ($row) => (int) $row['course_id'],
            $this->fetchAll($sql, $params)
        );
    }

    private function pendingRequestedCourseIds(int $studentId): array
    {
        return array_map(
            static fn ($row) => (int) $row['course_id'],
            $this->fetchAll(
                "SELECT DISTINCT c.course_id
                 FROM registration_requests rr
                 INNER JOIN registration_request_details rrd ON rr.request_id = rrd.request_id
                 INNER JOIN course_sections cs ON rrd.section_id = cs.section_id
                 INNER JOIN courses c ON cs.course_id = c.course_id
                 WHERE rr.student_id = ?
                   AND rr.request_status = 'pending'",
                [$studentId]
            )
        );
    }

    private function prerequisiteStatus(int $courseId, array $completedCourseIds): array
    {
        $rows = $this->fetchAll(
            "SELECT cp.prerequisite_course_id, c.course_code
             FROM course_prerequisites cp
             INNER JOIN courses c ON cp.prerequisite_course_id = c.course_id
             WHERE cp.course_id = ?
             ORDER BY c.course_code ASC",
            [$courseId]
        );

        if (!$rows) {
            return ['met' => true, 'label' => 'No prerequisite'];
        }

        foreach ($rows as $row) {
            if (!in_array((int) $row['prerequisite_course_id'], $completedCourseIds, true)) {
                return ['met' => false, 'label' => 'Prerequisite Not Met'];
            }
        }

        return ['met' => true, 'label' => 'Met'];
    }

    private function isPassingGrade(string $grade): bool
    {
        $normalized = strtoupper(trim($grade));
        if ($normalized === '') {
            return false;
        }

        return !in_array($normalized, ['F', 'F-', 'W', 'I'], true);
    }

    private function plannedCourseCodes(string $departmentCode, string $academicLevel): array
    {
        $departmentCode = strtoupper(trim($departmentCode));
        return $this->academicPlans[$departmentCode][$academicLevel] ?? [];
    }

    private function inferredCompletedCoursesForStudent(int $studentId): array
    {
        $student = $this->fetchOne(
            "SELECT s.*, d.department_code
             FROM students s
             LEFT JOIN departments d ON s.department_id = d.department_id
             WHERE s.student_id = ?
             LIMIT 1",
            [$studentId]
        );
        if (!$student) {
            return [];
        }

        $academicLevel = $this->determineAcademicLevel($student);
        $targetIndex = array_search($academicLevel, $this->academicLevels, true);
        if ($targetIndex === false || $targetIndex <= 0) {
            return [];
        }

        $plannedCourses = [];
        for ($index = 0; $index < $targetIndex; $index += 1) {
            foreach ($this->plannedCourseCodes((string) ($student['department_code'] ?? ''), $this->academicLevels[$index]) as $courseCode) {
                $plannedCourses[] = [
                    'course_code' => $courseCode,
                    'academic_level' => $this->academicLevels[$index],
                ];
            }
        }

        if (!$plannedCourses) {
            return [];
        }

        $courseCodes = array_values(array_unique(array_map(static fn ($item) => $item['course_code'], $plannedCourses)));
        $placeholders = implode(', ', array_fill(0, count($courseCodes), '?'));
        $rows = $this->fetchAll(
            "SELECT course_id, course_code, course_title, credit
             FROM courses
             WHERE department_id = ?
               AND course_code IN ({$placeholders})
             ORDER BY course_code ASC",
            array_merge([(int) ($student['department_id'] ?? 0)], $courseCodes)
        );

        $coursesByCode = [];
        foreach ($rows as $row) {
            $coursesByCode[(string) $row['course_code']] = $row;
        }

        return array_map(static function ($plannedCourse) use ($coursesByCode): array {
            $courseCode = (string) $plannedCourse['course_code'];
            $course = $coursesByCode[$courseCode] ?? null;

            return [
                'course_id' => (int) ($course['course_id'] ?? 0),
                'course_code' => $courseCode,
                'course_title' => $course['course_title'] ?? ('Planned Course ' . $courseCode),
                'credit' => (float) ($course['credit'] ?? 3),
                'grade' => 'A',
                'grade_point' => 4.00,
                'semester_name' => $plannedCourse['academic_level'],
                'year' => null,
                'passed' => 1,
            ];
        }, $plannedCourses);
    }

    private function gradePointFromGrade(string $grade): float
    {
        return match (strtoupper(trim($grade))) {
            'A+' => 4.00,
            'A' => 4.00,
            'A-' => 3.75,
            'B+' => 3.50,
            'B' => 3.00,
            'B-' => 2.75,
            'C+' => 2.50,
            'C' => 2.25,
            'D' => 2.00,
            default => 0.00,
        };
    }

    private function resolveAdvisorIdForStudent(array $student): ?int
    {
        if (!empty($student['advisor_id'])) {
            return (int) $student['advisor_id'];
        }

        $advisor = null;
        if (!empty($student['department_id'])) {
            $advisor = $this->fetchOne(
                'SELECT advisor_id FROM advisors WHERE department_id = ? ORDER BY advisor_id ASC LIMIT 1',
                [(int) $student['department_id']]
            );
        }

        if (!$advisor) {
            $advisor = $this->fetchOne('SELECT advisor_id FROM advisors ORDER BY advisor_id ASC LIMIT 1');
        }

        if (!$advisor) {
            return null;
        }

        $advisorId = (int) $advisor['advisor_id'];
        $this->buildUpdate('students', ['advisor_id' => $advisorId], 'student_id', (int) $student['student_id']);
        return $advisorId;
    }
}
