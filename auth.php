<?php
require_once 'session.php';

header('Content-Type: application/json');
header('Cache-Control: no-store');

$action = isset($_GET['action']) ? trim($_GET['action']) : '';

if ($action === 'check') {
    if (is_logged_in()) {
        echo json_encode([
            "status" => "success",
            "logged_in" => true,
            "name" => $_SESSION['name'],
            "role" => $_SESSION['role']
        ]);
    } else {
        http_response_code(401);
        echo json_encode(["status" => "error", "logged_in" => false]);
    }
    exit;
}

if ($action === 'login') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(["status" => "error", "message" => "Method not allowed"]);
        exit;
    }

    $data = json_decode(file_get_contents('php://input'), true);
    $email    = isset($data['email']) ? trim($data['email']) : '';
    $password = isset($data['password']) ? $data['password'] : '';

    if ($email === '' || $password === '') {
        http_response_code(400);
        echo json_encode(["status" => "error", "message" => "Please enter your email and password"]);
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        http_response_code(400);
        echo json_encode(["status" => "error", "message" => "Invalid email format"]);
        exit;
    }

    $host = 'localhost';
    $username = 'project_admin';
    $dbpass = 'password123';
    $dbname = 'dolphin_crm';

    try {
        $conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $dbpass);
        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $stmt = $conn->prepare("SELECT id, firstname, lastname, password, Role FROM `Users` WHERE email = :email LIMIT 1");
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(["status" => "error", "message" => "Could not reach the database"]);
        exit;
    }

    if (!$user || !password_verify($password, $user['password'])) {
        http_response_code(401);
        echo json_encode(["status" => "error", "message" => "Invalid email or password"]);
        exit;
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['name']    = trim($user['firstname'] . ' ' . $user['lastname']);
    $_SESSION['role']    = $user['Role'];

    echo json_encode(["status" => "success", "message" => "Login successful", "redirect" => "dashboard.html"]);
    exit;
}

http_response_code(400);
echo json_encode(["status" => "error", "message" => "Unknown action"]);