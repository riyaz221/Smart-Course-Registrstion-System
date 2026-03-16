<?php

require_once __DIR__ . '/BaseService.php';

class AdvisorService extends BaseService
{
    public function getAdvisorRecordByUserId(int $userId): ?array
    {
        return $this->fetchOne('SELECT * FROM advisors WHERE user_id = ? LIMIT 1', [$userId]);
    }

    public function getDashboard(int $userId): array
    {
        $assignedStudents = $this->getAssignedStudents($userId);
        $pending = $this->getRequestsByStatus($userId, 'pending');
        $approved = $this->getRequestsByStatus($userId, 'approved');
        $rejected = $this->getRequestsByStatus($userId, 'rejected');

        return [
            'total_assigned_students' => count($assignedStudents),
            'pending_requests_count' => count($pending),
            'approved_requests_count' => count($approved),
            'rejected_requests_count' => count($rejected),
            'latest_pending_requests' => array_slice($pending, 0, 5),
            'recent_feedback' => array_slice(array_merge($approved, $rejected), 0, 5),
        ];
    }

    public function getAssignedStudents(int $userId): array
    {
        $advisor = $this->requireAdvisorRecord($userId);
        $semester = $this->activeSemester();
        $semesterLabel = $semester ? trim(($semester['semester_name'] ?? '') . ' ' . ($semester['year'] ?? '')) : '';
        $rows = $this->fetchAll(
            "SELECT
                u.full_name AS student_name,
                s.student_id_no,
                d.department_name,
                s.cgpa
             FROM students s
             INNER JOIN users u ON s.user_id = u.user_id
             LEFT JOIN departments d ON s.department_id = d.department_id
             WHERE s.advisor_id = ?
             ORDER BY u.full_name ASC",
            [$advisor['advisor_id']]
        );

        foreach ($rows as &$row) {
            $row['semester'] = $semesterLabel;
            $row['cgpa'] = (float) ($row['cgpa'] ?? 0);
            $row['action'] = 'View Profile';
        }
        return $rows;
    }

    public function getPendingRequests(int $userId): array
    {
        return $this->getRequestsByStatus($userId, 'pending');
    }

    public function getApprovedRequests(int $userId): array
    {
        return $this->getRequestsByStatus($userId, 'approved');
    }

    public function getRejectedRequests(int $userId): array
    {
        return $this->getRequestsByStatus($userId, 'rejected');
    }

    public function approveRequest(int $userId, int $requestId): array
    {
        $advisor = $this->requireAdvisorRecord($userId);
        $this->assertCreditLimitForApproval($requestId);
        if ($this->hasProcedure('ApproveRegistrationRequest')) {
            $this->callProcedure('CALL ApproveRegistrationRequest(?, ?)', [$requestId, $advisor['advisor_id']]);
        } else {
            $this->approveRequestFallback((int) $advisor['advisor_id'], $requestId);
        }
        $request = $this->fetchRequestById($requestId);
        $this->notifyStudentForDecision($request, 'approved');
        return $request;
    }

    public function rejectRequest(int $userId, int $requestId, string $comment): array
    {
        $advisor = $this->requireAdvisorRecord($userId);
        if ($this->hasProcedure('RejectRegistrationRequest')) {
            $this->callProcedure('CALL RejectRegistrationRequest(?, ?)', [$requestId, $comment]);
        } else {
            $this->rejectRequestFallback((int) $advisor['advisor_id'], $requestId, $comment);
        }
        $request = $this->fetchRequestById($requestId);
        $this->notifyStudentForDecision($request, 'rejected');
        return $request;
    }

    public function getProfile(int $userId): array
    {
        $designationSelect = $this->hasColumn('advisors', 'designation') ? ', a.designation' : '';
        $row = $this->fetchOne(
            "SELECT u.full_name, u.email, d.department_name{$designationSelect}
             FROM advisors a
             INNER JOIN users u ON a.user_id = u.user_id
             LEFT JOIN departments d ON a.department_id = d.department_id
             WHERE a.user_id = ?
             LIMIT 1",
            [$userId]
        );

        if (!$row) {
            throw new RuntimeException('Advisor profile not found.');
        }

        return [
            'full_name' => $row['full_name'],
            'email' => $row['email'],
            'department' => $row['department_name'] ?? '',
            'designation' => $row['designation'] ?? '',
        ];
    }

    private function requireAdvisorRecord(int $userId): array
    {
        $advisor = $this->getAdvisorRecordByUserId($userId);
        if (!$advisor) {
            throw new RuntimeException('Advisor record not found.');
        }
        return $advisor;
    }

    private function getRequestsByStatus(int $userId, string $status): array
    {
        $advisor = $this->requireAdvisorRecord($userId);
        $rows = $this->fetchAll(
            "SELECT
                rr.request_id,
                su.full_name AS student_name,
                s.student_id_no,
                rr.request_type,
                rr.request_status,
                rr.requested_at,
                rr.reviewed_at,
                rr.advisor_comment,
                c.course_code,
                c.course_title,
                c.credit,
                cs.section_name
             FROM registration_requests rr
             INNER JOIN students s ON rr.student_id = s.student_id
             INNER JOIN users su ON s.user_id = su.user_id
             INNER JOIN registration_request_details rrd ON rr.request_id = rrd.request_id
             INNER JOIN course_sections cs ON rrd.section_id = cs.section_id
             INNER JOIN courses c ON cs.course_id = c.course_id
             WHERE s.advisor_id = ?
               AND rr.request_status = ?
             ORDER BY rr.requested_at DESC, rr.request_id DESC",
            [$advisor['advisor_id'], $status]
        );

        foreach ($rows as &$row) {
            $row['request_id'] = (int) $row['request_id'];
            $row['credit'] = (float) $row['credit'];
        }
        return $rows;
    }

    private function fetchRequestById(int $requestId): array
    {
        $row = $this->fetchOne(
            "SELECT
                rr.request_id,
                s.user_id AS student_user_id,
                su.full_name AS student_name,
                s.student_id_no,
                rr.request_type,
                rr.request_status,
                rr.requested_at,
                rr.reviewed_at,
                rr.advisor_comment,
                c.course_code,
                c.course_title,
                c.credit,
                cs.section_name
             FROM registration_requests rr
             INNER JOIN students s ON rr.student_id = s.student_id
             INNER JOIN users su ON s.user_id = su.user_id
             INNER JOIN registration_request_details rrd ON rr.request_id = rrd.request_id
             INNER JOIN course_sections cs ON rrd.section_id = cs.section_id
             INNER JOIN courses c ON cs.course_id = c.course_id
             WHERE rr.request_id = ?
             LIMIT 1",
            [$requestId]
        );

        if (!$row) {
            throw new RuntimeException('Request not found.');
        }
        return $row;
    }

    private function fetchPendingRequestForDecision(int $advisorId, int $requestId): array
    {
        $row = $this->fetchOne(
            "SELECT rr.request_id, rr.student_id, rr.request_type, rr.request_status
             FROM registration_requests rr
             INNER JOIN students s ON rr.student_id = s.student_id
             WHERE rr.request_id = ?
               AND s.advisor_id = ?
             LIMIT 1",
            [$requestId, $advisorId]
        );

        if (!$row) {
            throw new RuntimeException('Request not found for this advisor.');
        }

        if (($row['request_status'] ?? '') !== 'pending') {
            throw new RuntimeException('Only pending requests can be processed.');
        }

        return $row;
    }

    private function hasProcedure(string $procedureName): bool
    {
        $row = $this->fetchOne(
            'SELECT ROUTINE_NAME FROM information_schema.ROUTINES WHERE ROUTINE_SCHEMA = DATABASE() AND ROUTINE_TYPE = ? AND ROUTINE_NAME = ? LIMIT 1',
            ['PROCEDURE', $procedureName]
        );

        return $row !== null;
    }

    private function approveRequestFallback(int $advisorId, int $requestId): void
    {
        $request = $this->fetchPendingRequestForDecision($advisorId, $requestId);
        $sectionIds = $this->requestSectionIds($requestId);
        $reviewedAt = date('Y-m-d H:i:s');

        $this->begin();
        try {
            if (($request['request_type'] ?? '') === 'add') {
                $this->applyApprovedAddRequest((int) $request['student_id'], $sectionIds);
            } elseif (($request['request_type'] ?? '') === 'drop') {
                $this->applyApprovedDropRequest((int) $request['student_id'], $sectionIds);
            }

            $this->buildUpdate('registration_requests', [
                'request_status' => 'approved',
                'reviewed_at' => $reviewedAt,
            ], 'request_id', $requestId);

            $this->commit();
        } catch (Throwable $exception) {
            $this->rollback();
            throw $exception;
        }
    }

    private function rejectRequestFallback(int $advisorId, int $requestId, string $comment): void
    {
        $this->fetchPendingRequestForDecision($advisorId, $requestId);
        $this->buildUpdate('registration_requests', [
            'request_status' => 'rejected',
            'advisor_comment' => $comment,
            'reviewed_at' => date('Y-m-d H:i:s'),
        ], 'request_id', $requestId);
    }

    private function requestSectionIds(int $requestId): array
    {
        $rows = $this->fetchAll(
            'SELECT section_id FROM registration_request_details WHERE request_id = ?',
            [$requestId]
        );

        return array_map(static fn ($row) => (int) $row['section_id'], $rows);
    }

    private function applyApprovedAddRequest(int $studentId, array $sectionIds): void
    {
        foreach ($sectionIds as $sectionId) {
            $existing = $this->fetchOne(
                'SELECT enrollment_id, enrollment_status FROM enrollments WHERE student_id = ? AND section_id = ? LIMIT 1',
                [$studentId, $sectionId]
            );

            if ($existing) {
                $status = strtolower((string) ($existing['enrollment_status'] ?? ''));
                if ($status !== 'enrolled') {
                    $this->buildUpdate('enrollments', ['enrollment_status' => 'enrolled'], 'enrollment_id', (int) $existing['enrollment_id']);
                }
            } else {
                $payload = [
                    'enrollment_id' => $this->nextNumericId('enrollments', 'enrollment_id', 3001),
                    'student_id' => $studentId,
                    'section_id' => $sectionId,
                    'enrollment_status' => 'enrolled',
                ];
                $timestampColumn = $this->firstExistingColumn('enrollments', ['created_at', 'enrolled_at', 'registered_at']);
                if ($timestampColumn) {
                    $payload[$timestampColumn] = date('Y-m-d H:i:s');
                }
                $this->buildInsert('enrollments', $payload);
            }

            if ($this->hasColumn('course_sections', 'seat_taken')) {
                $this->execute(
                    'UPDATE course_sections SET seat_taken = seat_taken + 1 WHERE section_id = ? AND seat_taken < seat_limit',
                    [$sectionId]
                );
            }
        }
    }

    private function applyApprovedDropRequest(int $studentId, array $sectionIds): void
    {
        foreach ($sectionIds as $sectionId) {
            $existing = $this->fetchOne(
                'SELECT enrollment_id FROM enrollments WHERE student_id = ? AND section_id = ? AND enrollment_status = ? LIMIT 1',
                [$studentId, $sectionId, 'enrolled']
            );

            if ($existing) {
                $payload = ['enrollment_status' => 'dropped'];
                $timestampColumn = $this->firstExistingColumn('enrollments', ['updated_at', 'dropped_at']);
                if ($timestampColumn) {
                    $payload[$timestampColumn] = date('Y-m-d H:i:s');
                }
                $this->buildUpdate('enrollments', $payload, 'enrollment_id', (int) $existing['enrollment_id']);
            }

            if ($this->hasColumn('course_sections', 'seat_taken')) {
                $this->execute(
                    'UPDATE course_sections SET seat_taken = GREATEST(seat_taken - 1, 0) WHERE section_id = ?',
                    [$sectionId]
                );
            }
        }
    }

    private function notifyStudentForDecision(array $request, string $status): void
    {
        $message = $status === 'approved'
            ? "Your {$request['request_type']} request for {$request['course_code']} section {$request['section_name']} has been approved."
            : "Your {$request['request_type']} request for {$request['course_code']} section {$request['section_name']} has been rejected.";

        $this->buildInsert('notifications', [
            'user_id' => (int) $request['student_user_id'],
            'title' => 'Registration Request ' . ucfirst($status),
            'message' => $message,
            'is_read' => 0,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    private function assertCreditLimitForApproval(int $requestId): void
    {
        $request = $this->fetchOne(
            "SELECT rr.request_id, rr.request_type, rr.request_status, rr.student_id, s.max_credit_limit
             FROM registration_requests rr
             INNER JOIN students s ON rr.student_id = s.student_id
             WHERE rr.request_id = ?
             LIMIT 1",
            [$requestId]
        );

        if (!$request || $request['request_type'] !== 'add' || $request['request_status'] !== 'pending') {
            return;
        }

        $maxCreditLimit = (float) ($request['max_credit_limit'] ?? 0);
        if ($maxCreditLimit <= 0) {
            return;
        }

        $currentCredits = $this->currentEnrolledCredits((int) $request['student_id']);
        $requestedCredits = $this->requestCredits($requestId);
        $projectedCredits = $currentCredits + $requestedCredits;

        if ($projectedCredits > $maxCreditLimit) {
            throw new RuntimeException(sprintf(
                'Cannot approve request. Credit limit would be exceeded: %.1f / %.1f.',
                $projectedCredits,
                $maxCreditLimit
            ));
        }
    }

    private function currentEnrolledCredits(int $studentId): float
    {
        $row = $this->fetchOne(
            "SELECT COALESCE(SUM(c.credit), 0) AS total_credits
             FROM enrollments e
             INNER JOIN course_sections cs ON e.section_id = cs.section_id
             INNER JOIN courses c ON cs.course_id = c.course_id
             WHERE e.student_id = ?
               AND e.enrollment_status = 'enrolled'",
            [$studentId]
        );

        return (float) ($row['total_credits'] ?? 0);
    }

    private function requestCredits(int $requestId): float
    {
        $row = $this->fetchOne(
            "SELECT COALESCE(SUM(c.credit), 0) AS total_credits
             FROM registration_request_details rrd
             INNER JOIN course_sections cs ON rrd.section_id = cs.section_id
             INNER JOIN courses c ON cs.course_id = c.course_id
             WHERE rrd.request_id = ?",
            [$requestId]
        );

        return (float) ($row['total_credits'] ?? 0);
    }
}
