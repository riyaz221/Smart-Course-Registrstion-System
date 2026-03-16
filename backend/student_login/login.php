<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Only POST method is allowed.'
    ]);
    exit;
}

require_once __DIR__ . '/../db_connect';

$rawInput = file_get_contents('php://input');
$payload = json_decode($rawInput, true);

if (!is_array($payload)) {
    $payload = $_POST;
}

$identity = isset($payload['identity']) ? trim($payload['identity']) : '';
$password = isset($payload['password']) ? (string)$payload['password'] : '';

if ($identity === '' || $password === '') {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'identity and password are required.'
    ]);
    exit;
}

$sql = "SELECT id, name, student_id, email, password FROM students WHERE student_id = ? OR email = ? LIMIT 1";
$stmt = $conn->prepare($sql);

if (!$stmt) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error while preparing login query.'
    ]);
    exit;
}

$stmt->bind_param("ss", $identity, $identity);
$stmt->execute();
$result = $stmt->get_result();
$student = $result->fetch_assoc();
$stmt->close();

if (!$student) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Invalid credentials.'
    ]);
    exit;
}

$isValidPassword = false;

if (password_verify($password, $student['password'])) {
    $isValidPassword = true;
} elseif ($password === $student['password']) {
    $isValidPassword = true;
}

if (!$isValidPassword) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Invalid credentials.'
    ]);
    exit;
}

echo json_encode([
    'success' => true,
    'message' => 'Login successful.',
    'student' => [
        'id' => (int)$student['id'],
        'name' => $student['name'],
        'student_id' => $student['student_id'],
        'email' => $student['email']
    ]
]);

