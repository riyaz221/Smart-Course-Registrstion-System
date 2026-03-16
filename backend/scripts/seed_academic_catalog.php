<?php

require_once __DIR__ . '/../config/database.php';

$planConfig = require __DIR__ . '/../config/academic_plan.php';
$plans = $planConfig['plans'] ?? [];
$levels = $planConfig['levels'] ?? [];

$departmentNames = [
    'CSE' => 'Computer Science and Engineering',
    'SWE' => 'Software Engineering',
    'DS' => 'Data Science',
    'EEE' => 'Electrical and Electronic Engineering',
    'ETE' => 'Electronic and Telecommunication Engineering',
];

$courseTitles = [
    'CSE101' => 'Introduction to Programming',
    'CSE102' => 'Programming Lab',
    'CSE103' => 'Discrete Mathematics',
    'CSE104' => 'Computer Fundamentals',
    'CSE111' => 'Object Oriented Programming',
    'CSE112' => 'Object Oriented Programming Lab',
    'CSE113' => 'Data Structures',
    'CSE114' => 'Data Structures Lab',
    'CSE121' => 'Digital Logic Design',
    'CSE122' => 'Algorithms',
    'CSE123' => 'Algorithms Lab',
    'CSE124' => 'Theory of Computation',
    'CSE211' => 'Database Systems',
    'CSE212' => 'Database Systems Lab',
    'CSE213' => 'Operating Systems',
    'CSE214' => 'Operating Systems Lab',
    'CSE221' => 'Software Engineering',
    'CSE222' => 'Software Engineering Lab',
    'CSE223' => 'Computer Architecture',
    'CSE224' => 'Numerical Methods',
    'CSE231' => 'Artificial Intelligence',
    'CSE232' => 'Artificial Intelligence Lab',
    'CSE233' => 'Machine Learning',
    'CSE234' => 'Machine Learning Lab',
    'CSE311' => 'Database Systems',
    'CSE312' => 'Compiler Design',
    'CSE313' => 'Operating Systems',
    'CSE314' => 'Operating Systems Lab',
    'CSE321' => 'Computer Graphics',
    'CSE322' => 'Distributed Systems',
    'CSE323' => 'Information Security',
    'CSE324' => 'Cloud Computing',
    'CSE331' => 'Computer Networks',
    'CSE332' => 'Computer Networks Lab',
    'CSE333' => 'Web Engineering',
    'CSE334' => 'Mobile Application Development',
    'CSE411' => 'Data Mining',
    'CSE412' => 'Deep Learning',
    'CSE413' => 'Big Data Analytics',
    'CSE414' => 'Big Data Analytics Lab',
    'CSE421' => 'Thesis I',
    'CSE422' => 'Thesis II',
    'CSE423' => 'Cyber Security',
    'CSE424' => 'Internet of Things',
    'CSE431' => 'Project Management',
    'CSE432' => 'DevOps Engineering',
    'CSE433' => 'Parallel Computing',
    'CSE434' => 'Research Methodology',
    'EEE101' => 'Basic Electrical Circuits',
    'EEE102' => 'Electrical Circuits Lab',
    'EEE103' => 'Engineering Physics',
    'EEE104' => 'Calculus for Engineers',
    'EEE111' => 'Electronic Devices',
    'EEE112' => 'Electronic Devices Lab',
    'EEE113' => 'Signals and Systems',
    'EEE114' => 'Linear Algebra',
    'EEE121' => 'Electrical Machines I',
    'EEE122' => 'Electrical Machines I Lab',
    'EEE123' => 'Circuit Theory',
    'EEE124' => 'Differential Equations',
];

$pdo = Database::getConnection();
$pdo->beginTransaction();

try {
    $runningSemester = $pdo->query(
        "SELECT * FROM semesters WHERE LOWER(COALESCE(status, '')) IN ('running', 'active') ORDER BY year DESC, semester_id DESC LIMIT 1"
    )->fetch(PDO::FETCH_ASSOC);

    if (!$runningSemester) {
        throw new RuntimeException('No running or active semester found.');
    }

    foreach ($departmentNames as $code => $name) {
        $stmt = $pdo->prepare('SELECT department_id FROM departments WHERE department_code = ? LIMIT 1');
        $stmt->execute([$code]);
        $department = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$department) {
            $departmentId = (int) $pdo->query('SELECT COALESCE(MAX(department_id), 0) + 1 AS next_id FROM departments')->fetch(PDO::FETCH_ASSOC)['next_id'];
            $stmt = $pdo->prepare('INSERT INTO departments (department_id, department_name, department_code) VALUES (?, ?, ?)');
            $stmt->execute([$departmentId, $name, $code]);
        } else {
            $departmentId = (int) $department['department_id'];
        }

        foreach (($plans[$code] ?? []) as $level => $courseCodes) {
            $limit = min(count($courseCodes), 4);
            for ($index = 0; $index < $limit; $index += 1) {
                $courseCode = $courseCodes[$index];
                $stmt = $pdo->prepare('SELECT course_id FROM courses WHERE course_code = ? LIMIT 1');
                $stmt->execute([$courseCode]);
                $course = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$course) {
                    $courseId = (int) $pdo->query('SELECT COALESCE(MAX(course_id), 0) + 1 AS next_id FROM courses')->fetch(PDO::FETCH_ASSOC)['next_id'];
                    $title = $courseTitles[$courseCode] ?? ($code . ' Course ' . $level . ' - ' . ($index + 1));
                    $stmt = $pdo->prepare(
                        'INSERT INTO courses (course_id, department_id, course_code, course_title, credit, description, status) VALUES (?, ?, ?, ?, ?, ?, ?)'
                    );
                    $stmt->execute([$courseId, $departmentId, $courseCode, $title, 3.00, $level . ' planned course', 'active']);
                } else {
                    $courseId = (int) $course['course_id'];
                }

                $sectionName = chr(65 + ($index % 4));
                $stmt = $pdo->prepare(
                    'SELECT section_id FROM course_sections WHERE course_id = ? AND semester_id = ? AND section_name = ? LIMIT 1'
                );
                $stmt->execute([$courseId, $runningSemester['semester_id'], $sectionName]);
                $section = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$section) {
                    $sectionId = (int) $pdo->query('SELECT COALESCE(MAX(section_id), 1000) + 1 AS next_id FROM course_sections')->fetch(PDO::FETCH_ASSOC)['next_id'];
                    $dayNames = ['Sunday', 'Monday', 'Tuesday', 'Wednesday'];
                    $startTimes = ['09:00:00', '10:30:00', '12:00:00', '02:00:00'];
                    $endTimes = ['10:15:00', '11:45:00', '01:15:00', '03:15:00'];
                    $stmt = $pdo->prepare(
                        'INSERT INTO course_sections (section_id, course_id, semester_id, section_name, instructor_name, day_of_week, start_time, end_time, room_no, seat_limit, seat_taken, status)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                    );
                    $stmt->execute([
                        $sectionId,
                        $courseId,
                        $runningSemester['semester_id'],
                        $sectionName,
                        'Faculty ' . $code . ' ' . ($index + 1),
                        $dayNames[$index % count($dayNames)],
                        $startTimes[$index % count($startTimes)],
                        $endTimes[$index % count($endTimes)],
                        $code . '-R' . ($index + 1),
                        45,
                        rand(0, 20),
                        'open',
                    ]);
                }
            }
        }
    }

    $pdo->commit();
    echo "Academic catalog seed completed successfully.\n";
} catch (Throwable $exception) {
    $pdo->rollBack();
    throw $exception;
}
