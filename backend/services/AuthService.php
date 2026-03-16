<?php

require_once __DIR__ . '/BaseService.php';

class AuthService extends BaseService
{
    public function login(string $email, string $password): ?array
    {
        $email = strtolower(trim($email));
        $password = trim($password);

        $this->ensureDemoAccounts();

        $passwordColumn = $this->firstExistingColumn('users', ['password_hash', 'password']);
        if (!$passwordColumn) {
            throw new RuntimeException('No password column found in users table.');
        }

        $user = $this->fetchOne(
            "SELECT user_id, full_name, email, {$passwordColumn} AS password_value, role, status FROM users WHERE LOWER(email) = ? LIMIT 1",
            [$email]
        );

        if (!$user) {
            return null;
        }

        if (($user['status'] ?? '') !== 'active') {
            throw new RuntimeException('User account is not active.');
        }

        $passwordHash = trim((string) ($user['password_value'] ?? ''));
        $isValid = false;

        if ($passwordHash !== '' && password_verify($password, $passwordHash)) {
            $isValid = true;
        } elseif ($passwordHash !== '' && hash_equals($passwordHash, $password)) {
            $isValid = true;
        } elseif ($passwordHash !== '' && hash_equals(md5($password), $passwordHash)) {
            $isValid = true;
        }

        if (!$isValid) {
            return null;
        }

        return [
            'user_id' => (int) $user['user_id'],
            'full_name' => $user['full_name'],
            'email' => $user['email'],
            'role' => $user['role'],
        ];
    }

    public function me(int $userId): ?array
    {
        $user = $this->fetchOne(
            'SELECT user_id, full_name, email, role FROM users WHERE user_id = ? LIMIT 1',
            [$userId]
        );

        if (!$user) {
            return null;
        }

        $user['user_id'] = (int) $user['user_id'];
        return $user;
    }

    public function getRegistrationOptions(): array
    {
        return [
            'departments' => $this->fetchAll(
                'SELECT department_id, department_name, department_code FROM departments ORDER BY department_name ASC'
            ),
            'advisors' => $this->fetchAll(
                "SELECT
                    a.advisor_id,
                    u.full_name,
                    d.department_id,
                    d.department_name
                 FROM advisors a
                 INNER JOIN users u ON a.user_id = u.user_id
                 LEFT JOIN departments d ON a.department_id = d.department_id
                 WHERE u.status = 'active'
                 ORDER BY u.full_name ASC"
            ),
            'active_semester' => $this->activeSemester(),
            'academic_levels' => $this->academicLevels(),
            'academic_plan' => $this->academicPlans(),
        ];
    }

    public function registerStudent(array $payload): array
    {
        foreach (['full_name', 'email', 'password', 'student_id_no', 'department_id'] as $field) {
            if (empty($payload[$field])) {
                throw new RuntimeException("{$field} is required.");
            }
        }

        $departmentId = (int) $payload['department_id'];
        if ($departmentId <= 0) {
            throw new RuntimeException('Valid department_id is required.');
        }

        $studentIdNo = trim((string) $payload['student_id_no']);
        $existingStudent = $this->fetchOne('SELECT student_id FROM students WHERE student_id_no = ? LIMIT 1', [$studentIdNo]);
        if ($existingStudent) {
            throw new RuntimeException('Student ID already exists.');
        }

        $semester = $this->activeSemester();
        $academicLevel = $this->normalizeAcademicLevel((string) ($payload['academic_level'] ?? '1.1'));

        $this->begin();
        try {
            $userId = $this->createUserAccount([
                'full_name' => $payload['full_name'],
                'email' => $payload['email'],
                'password' => $payload['password'],
                'phone' => $payload['phone'] ?? null,
                'role' => 'student',
            ]);

            $studentPayload = [
                'user_id' => $userId,
                'student_id_no' => $studentIdNo,
                'department_id' => $departmentId,
                'advisor_id' => $this->resolveAdvisorIdForDepartment(
                    $departmentId,
                    !empty($payload['advisor_id']) ? (int) $payload['advisor_id'] : null
                ),
                'semester_id' => $semester['semester_id'] ?? null,
                'completed_credits' => $this->completedCreditsForAcademicLevel($academicLevel),
                'cgpa' => 0,
                'max_credit_limit' => $payload['max_credit_limit'] ?? 15,
            ];
            if ($this->hasColumn('students', 'semester')) {
                $studentPayload['semester'] = $academicLevel;
            }

            $this->buildInsert('students', $studentPayload);

            $student = $this->fetchOne('SELECT student_id FROM students WHERE user_id = ? LIMIT 1', [$userId]);
            if ($student) {
                $this->seedCompletedCoursesForAcademicLevel((int) $student['student_id'], $departmentId, $academicLevel);
            }

            $this->commit();
        } catch (Throwable $exception) {
            $this->rollback();
            throw $exception;
        }

        return [
            'message' => 'Student registration completed successfully.',
            'role' => 'student',
        ];
    }

    public function registerAdvisor(array $payload): array
    {
        foreach (['full_name', 'email', 'password', 'department_id'] as $field) {
            if (empty($payload[$field])) {
                throw new RuntimeException("{$field} is required.");
            }
        }

        $departmentId = (int) $payload['department_id'];
        if ($departmentId <= 0) {
            throw new RuntimeException('Valid department_id is required.');
        }

        $this->begin();
        try {
            $userId = $this->createUserAccount([
                'full_name' => $payload['full_name'],
                'email' => $payload['email'],
                'password' => $payload['password'],
                'phone' => $payload['phone'] ?? null,
                'role' => 'advisor',
            ]);

            $this->buildInsert('advisors', [
                'user_id' => $userId,
                'department_id' => $departmentId,
                'designation' => $payload['designation'] ?? 'Advisor',
            ]);

            $this->commit();
        } catch (Throwable $exception) {
            $this->rollback();
            throw $exception;
        }

        return [
            'message' => 'Advisor registration completed successfully.',
            'role' => 'advisor',
        ];
    }

    private function ensureDemoAccounts(): void
    {
        $demoUsers = [
            [
                'full_name' => 'Mahmudul Hasan',
                'email' => 'student@scrs.com',
                'role' => 'student',
                'phone' => '01711111111',
            ],
            [
                'full_name' => 'Dr. Farhana Rahman',
                'email' => 'advisor@scrs.com',
                'role' => 'advisor',
                'phone' => '01722222222',
            ],
            [
                'full_name' => 'Saiful Islam Riyaz',
                'email' => 'admin@scrs.com',
                'role' => 'admin',
                'phone' => '01733333333',
            ],
        ];

        $passwordColumn = $this->firstExistingColumn('users', ['password_hash', 'password']);
        if (!$passwordColumn) {
            return;
        }

        foreach ($demoUsers as $demoUser) {
            $existing = $this->fetchOne('SELECT user_id, role FROM users WHERE LOWER(email) = ? LIMIT 1', [strtolower($demoUser['email'])]);
            if ($existing) {
                $this->buildUpdate('users', [
                    'full_name' => $demoUser['full_name'],
                    'role' => $demoUser['role'],
                    'phone' => $demoUser['phone'],
                    'status' => 'active',
                    $passwordColumn => '123456',
                ], 'user_id', $existing['user_id']);
                continue;
            }

            $this->buildInsert('users', [
                'full_name' => $demoUser['full_name'],
                'email' => $demoUser['email'],
                $passwordColumn => '123456',
                'role' => $demoUser['role'],
                'phone' => $demoUser['phone'],
                'status' => 'active',
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        }
    }

    private function createUserAccount(array $payload): int
    {
        $email = strtolower(trim((string) ($payload['email'] ?? '')));
        if ($email === '') {
            throw new RuntimeException('Email is required.');
        }

        $existingUser = $this->fetchOne('SELECT user_id FROM users WHERE LOWER(email) = ? LIMIT 1', [$email]);
        if ($existingUser) {
            throw new RuntimeException('Email already exists.');
        }

        $password = (string) ($payload['password'] ?? '');
        if ($password === '') {
            throw new RuntimeException('Password is required.');
        }

        $passwordColumn = $this->firstExistingColumn('users', ['password_hash', 'password']);
        if (!$passwordColumn) {
            throw new RuntimeException('No password column found in users table.');
        }

        $userData = [
            'full_name' => trim((string) ($payload['full_name'] ?? '')),
            'email' => $email,
            'role' => $payload['role'] ?? 'student',
            'phone' => $payload['phone'] ?? null,
            'status' => 'active',
            'created_at' => date('Y-m-d H:i:s'),
        ];

        $userData[$passwordColumn] = $passwordColumn === 'password_hash'
            ? password_hash($password, PASSWORD_DEFAULT)
            : $password;

        return $this->buildInsert('users', $userData);
    }

    private function resolveAdvisorIdForDepartment(int $departmentId, ?int $advisorId = null): ?int
    {
        if ($advisorId) {
            $advisor = $this->fetchOne(
                'SELECT advisor_id FROM advisors WHERE advisor_id = ? LIMIT 1',
                [$advisorId]
            );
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

    private function academicLevels(): array
    {
        $config = require __DIR__ . '/../config/academic_plan.php';
        return $config['levels'] ?? [];
    }

    private function academicPlans(): array
    {
        $config = require __DIR__ . '/../config/academic_plan.php';
        return $config['plans'] ?? [];
    }

    private function normalizeAcademicLevel(string $academicLevel): string
    {
        $academicLevel = trim($academicLevel);
        return in_array($academicLevel, $this->academicLevels(), true) ? $academicLevel : '1.1';
    }

    private function completedCreditsForAcademicLevel(string $academicLevel): float
    {
        $levels = $this->academicLevels();
        $index = array_search($academicLevel, $levels, true);
        if ($index === false) {
            return 0;
        }

        return (float) ($index * 15);
    }

    private function seedCompletedCoursesForAcademicLevel(int $studentId, int $departmentId, string $academicLevel): void
    {
        $department = $this->fetchOne('SELECT department_code FROM departments WHERE department_id = ? LIMIT 1', [$departmentId]);
        $departmentCode = strtoupper((string) ($department['department_code'] ?? ''));
        $plans = $this->academicPlans();
        $levels = $this->academicLevels();
        $targetIndex = array_search($academicLevel, $levels, true);
        if ($targetIndex === false || $targetIndex <= 0 || empty($plans[$departmentCode])) {
            return;
        }

        $previousCourseCodes = [];
        for ($index = 0; $index < $targetIndex; $index += 1) {
            foreach ($plans[$departmentCode][$levels[$index]] ?? [] as $courseCode) {
                $previousCourseCodes[] = $courseCode;
            }
        }

        if (!$previousCourseCodes) {
            return;
        }

        $placeholders = implode(', ', array_fill(0, count($previousCourseCodes), '?'));
        $courses = $this->fetchAll(
            "SELECT course_id
             FROM courses
             WHERE department_id = ?
               AND course_code IN ({$placeholders})",
            array_merge([$departmentId], $previousCourseCodes)
        );

        foreach ($courses as $course) {
            $exists = $this->fetchOne(
                'SELECT completed_id FROM student_completed_courses WHERE student_id = ? AND course_id = ? LIMIT 1',
                [$studentId, $course['course_id']]
            );
            if ($exists) {
                continue;
            }

            $this->buildInsert('student_completed_courses', [
                'completed_id' => $this->nextNumericId('student_completed_courses', 'completed_id', 1),
                'student_id' => $studentId,
                'course_id' => $course['course_id'],
                'grade' => 'A',
            ]);
        }
    }
}
