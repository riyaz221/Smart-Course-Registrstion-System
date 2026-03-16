<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Student-Id');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Only GET method is allowed.']);
    exit;
}

require_once __DIR__ . '/../../db_connect';

function respond_error($message, $code = 400) {
    http_response_code($code);
    echo json_encode(['success' => false, 'message' => $message]);
    exit;
}

function run_query($conn, $sql, $types = '', $params = []) {
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        respond_error('Failed to prepare query.', 500);
    }
    if ($types !== '' && !empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $rows = [];
    while ($row = $result->fetch_assoc()) {
        $rows[] = $row;
    }
    $stmt->close();
    return $rows;
}

function has_column($conn, $table, $column) {
    $safeTable = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
    $stmt = $conn->prepare("SHOW COLUMNS FROM `{$safeTable}` LIKE ?");
    if (!$stmt) {
        return false;
    }
    $stmt->bind_param('s', $column);
    $stmt->execute();
    $result = $stmt->get_result();
    $exists = $result->num_rows > 0;
    $stmt->close();
    return $exists;
}

$studentId = isset($_GET['student_id']) ? (int)$_GET['student_id'] : 0;
if ($studentId <= 0 && isset($_SERVER['HTTP_X_STUDENT_ID'])) {
    $studentId = (int)$_SERVER['HTTP_X_STUDENT_ID'];
}
if ($studentId <= 0) {
    respond_error('Authenticated student id is required.');
}

$semesterRows = run_query(
    $conn,
    "SELECT semester_id, semester_name, year
     FROM semesters
     WHERE LOWER(status) IN ('running', 'active')
     ORDER BY year DESC, semester_id DESC
     LIMIT 1"
);

if (count($semesterRows) === 0) {
    $semesterRows = run_query(
        $conn,
        "SELECT semester_id, semester_name, year
         FROM semesters
         ORDER BY year DESC, semester_id DESC
         LIMIT 1"
    );
}

$currentSemesterId = count($semesterRows) ? (int)$semesterRows[0]['semester_id'] : 0;
$courseCreditColumn = has_column($conn, 'courses', 'credits') ? 'credits' : (has_column($conn, 'courses', 'credit') ? 'credit' : null);
$studentPkColumn = has_column($conn, 'students', 'student_id') ? 'student_id' : (has_column($conn, 'students', 'id') ? 'id' : null);
$sectionSemesterColumn = has_column($conn, 'course_sections', 'semester_id');
$requestDateColumn = has_column($conn, 'registration_requests', 'requested_at') ? 'requested_at' : (has_column($conn, 'registration_requests', 'created_at') ? 'created_at' : null);

if ($courseCreditColumn === null || $studentPkColumn === null || $requestDateColumn === null) {
    respond_error('Required schema columns are missing for dashboard query.', 500);
}

$enrolledSql = "SELECT
    COALESCE(c.course_code, 'N/A') AS course_code,
    COALESCE(c.course_title, 'N/A') AS course_title,
    COALESCE(c.{$courseCreditColumn}, 0) AS credits,
    COALESCE(cs.section_name, 'N/A') AS section_name,
    COALESCE(cs.day_of_week, 'N/A') AS day_of_week,
    COALESCE(cs.start_time, 'N/A') AS start_time,
    COALESCE(cs.end_time, 'N/A') AS end_time,
    COALESCE(cs.room_no, 'N/A') AS room_no
 FROM enrollments e
 INNER JOIN course_sections cs ON cs.section_id = e.section_id
 INNER JOIN courses c ON c.course_id = cs.course_id
 WHERE e.student_id = ?
   AND LOWER(COALESCE(e.enrollment_status, 'enrolled')) IN ('enrolled', 'approved', 'active')";

$enrolledTypes = 'i';
$enrolledParams = [$studentId];
if ($sectionSemesterColumn && $currentSemesterId > 0) {
    $enrolledSql .= " AND cs.semester_id = ?";
    $enrolledTypes .= 'i';
    $enrolledParams[] = $currentSemesterId;
}
$enrolledSql .= " ORDER BY c.course_code ASC";

$enrolledRows = run_query($conn, $enrolledSql, $enrolledTypes, $enrolledParams);

$registeredItems = [];
$creditItems = [];
$totalCredits = 0.0;

foreach ($enrolledRows as $row) {
    $courseCode = $row['course_code'] ?: 'N/A';
    $courseTitle = $row['course_title'] ?: 'N/A';
    $creditValue = (float)$row['credits'];
    $sectionName = $row['section_name'] ?: 'N/A';
    $registeredItems[] = [
        'courseCode' => $courseCode,
        'courseTitle' => $courseTitle,
        'section' => $sectionName
    ];
    $creditItems[] = [
        'courseCode' => $courseCode,
        'credits' => $creditValue
    ];
    $totalCredits += $creditValue;
}

$todayName = date('l');
$todaySql = "SELECT
    COALESCE(c.course_code, 'N/A') AS course_code,
    COALESCE(c.course_title, 'N/A') AS course_title,
    COALESCE(cs.section_name, 'N/A') AS section_name,
    COALESCE(cs.day_of_week, 'N/A') AS day_of_week,
    COALESCE(cs.start_time, 'N/A') AS start_time,
    COALESCE(cs.end_time, 'N/A') AS end_time,
    COALESCE(cs.room_no, 'N/A') AS room_no
 FROM enrollments e
 INNER JOIN course_sections cs ON cs.section_id = e.section_id
 INNER JOIN courses c ON c.course_id = cs.course_id
 WHERE e.student_id = ?
   AND LOWER(COALESCE(e.enrollment_status, 'enrolled')) IN ('enrolled', 'approved', 'active')
   AND LOWER(COALESCE(cs.day_of_week, '')) = LOWER(?)";
$todayTypes = 'is';
$todayParams = [$studentId, $todayName];
if ($sectionSemesterColumn && $currentSemesterId > 0) {
    $todaySql .= " AND cs.semester_id = ?";
    $todayTypes = 'isi';
    $todayParams = [$studentId, $todayName, $currentSemesterId];
}
$todaySql .= " ORDER BY cs.start_time ASC";
$todaysClassesRows = run_query($conn, $todaySql, $todayTypes, $todayParams);

$requestSql = "SELECT
    rr.request_id,
    rr.request_type,
    rr.request_status,
    rr.{$requestDateColumn} AS request_date,
    COALESCE(c.course_code, 'N/A') AS course_code,
    COALESCE(c.course_title, 'N/A') AS course_title,
    COALESCE(cs.section_name, 'N/A') AS section_name
 FROM registration_requests rr
 INNER JOIN registration_request_details rrd ON rrd.request_id = rr.request_id
 INNER JOIN course_sections cs ON cs.section_id = rrd.section_id
 INNER JOIN courses c ON c.course_id = cs.course_id
 WHERE rr.student_id = ?";
$requestTypes = 'i';
$requestParams = [$studentId];
if ($sectionSemesterColumn && $currentSemesterId > 0) {
    $requestSql .= " AND cs.semester_id = ?";
    $requestTypes .= 'i';
    $requestParams[] = $currentSemesterId;
}
$requestSql .= " ORDER BY rr.{$requestDateColumn} DESC LIMIT 5";
$recentRequestsRows = run_query($conn, $requestSql, $requestTypes, $requestParams);

$pendingSql = "SELECT
    rr.request_type,
    rr.request_status,
    COALESCE(c.course_code, 'N/A') AS course_code,
    COALESCE(c.course_title, 'N/A') AS course_title,
    COALESCE(cs.section_name, 'N/A') AS section_name
 FROM registration_requests rr
 INNER JOIN registration_request_details rrd ON rrd.request_id = rr.request_id
 INNER JOIN course_sections cs ON cs.section_id = rrd.section_id
 INNER JOIN courses c ON c.course_id = cs.course_id
 WHERE rr.student_id = ?
   AND LOWER(rr.request_status) = 'pending'";
$pendingTypes = 'i';
$pendingParams = [$studentId];
if ($sectionSemesterColumn && $currentSemesterId > 0) {
    $pendingSql .= " AND cs.semester_id = ?";
    $pendingTypes .= 'i';
    $pendingParams[] = $currentSemesterId;
}
$pendingSql .= " ORDER BY rr.{$requestDateColumn} DESC";
$pendingRows = run_query($conn, $pendingSql, $pendingTypes, $pendingParams);

$pendingRequestItems = array_map(function ($row) {
    return [
        'type' => strtolower((string)$row['request_type']),
        'courseCode' => $row['course_code'] ?: 'N/A',
        'courseTitle' => $row['course_title'] ?: 'N/A',
        'section' => $row['section_name'] ?: 'N/A',
        'status' => $row['request_status'] ?: 'N/A'
    ];
}, $pendingRows);

$studentUserRows = run_query(
    $conn,
    "SELECT user_id FROM students WHERE {$studentPkColumn} = ? LIMIT 1",
    'i',
    [$studentId]
);

$studentUserId = count($studentUserRows) ? (int)$studentUserRows[0]['user_id'] : 0;
$recentNotificationsRows = [];
$notificationsCount = 0;

if ($studentUserId > 0) {
    $countRows = run_query(
        $conn,
        "SELECT COUNT(*) AS total_notifications FROM notifications WHERE user_id = ?",
        'i',
        [$studentUserId]
    );
    $notificationsCount = count($countRows) ? (int)$countRows[0]['total_notifications'] : 0;

    $recentNotificationsRows = run_query(
        $conn,
        "SELECT
            n.notification_id,
            n.title,
            n.message,
            n.is_read,
            n.created_at
         FROM notifications n
         WHERE n.user_id = ?
         ORDER BY n.created_at DESC
         LIMIT 5",
        'i',
        [$studentUserId]
    );
}

$response = [
    'registeredCourses' => [
        'count' => count($registeredItems),
        'items' => $registeredItems
    ],
    'totalCredits' => [
        'total' => $totalCredits,
        'items' => $creditItems
    ],
    'pendingRequests' => [
        'count' => count($pendingRequestItems),
        'items' => $pendingRequestItems
    ],
    'todaysClasses' => array_map(function ($row) {
        return [
            'course_code' => $row['course_code'] ?: 'N/A',
            'course_title' => $row['course_title'] ?: 'N/A',
            'section_name' => $row['section_name'] ?: 'N/A',
            'day_of_week' => $row['day_of_week'] ?: 'N/A',
            'start_time' => $row['start_time'] ?: 'N/A',
            'end_time' => $row['end_time'] ?: 'N/A',
            'room_no' => $row['room_no'] ?: 'N/A'
        ];
    }, $todaysClassesRows),
    'recentNotifications' => array_map(function ($row) {
        return [
            'notification_id' => (int)$row['notification_id'],
            'title' => $row['title'] ?: 'N/A',
            'message' => $row['message'] ?: 'N/A',
            'is_read' => (bool)$row['is_read'],
            'created_at' => $row['created_at'] ?: 'N/A'
        ];
    }, $recentNotificationsRows),
    'notificationsCount' => $notificationsCount,
    'recentRequests' => array_map(function ($row) {
        return [
            'request_id' => (int)$row['request_id'],
            'request_type' => $row['request_type'] ?: 'N/A',
            'course_code' => $row['course_code'] ?: 'N/A',
            'course_title' => $row['course_title'] ?: 'N/A',
            'section_name' => $row['section_name'] ?: 'N/A',
            'requested_at' => $row['request_date'] ?: 'N/A',
            'request_status' => $row['request_status'] ?: 'N/A'
        ];
    }, $recentRequestsRows)
];

echo json_encode($response);
