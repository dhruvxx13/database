<?php
require_once 'db_connect.php';
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: http://localhost:5173");
header("Access-Control-Allow-Credentials: true");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$input = json_decode(file_get_contents("php://input"), true) ?? [];
$action = $input['action'] ?? $_POST['action'] ?? '';

if ($action === 'login') {
    $username = trim($input['username'] ?? $_POST['username'] ?? '');
    $password = trim($input['password'] ?? $_POST['password'] ?? '');

    $stmt = $conn->prepare("SELECT id, username, password FROM admin_user WHERE username = ? LIMIT 1");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    if ($user && ($password === $user['password'] || password_verify($password, $user['password']))) {
        session_regenerate_id(true);
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_user'] = $user['username'];
        echo json_encode(["success" => true, "user" => $user['username']]);
    } else {
        http_response_code(401);
        echo json_encode(["success" => false, "message" => "Invalid username or password."]);
    }
    exit;
}

if ($action === 'logout') {
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params["path"], $params["domain"], $params["secure"], $params["httponly"]);
    }
    session_destroy();
    echo json_encode(["success" => true]);
    exit;
}

if ($action === 'check_session') {
    echo json_encode(["success" => !empty($_SESSION['admin_logged_in']), "user" => $_SESSION['admin_user'] ?? null]);
    exit;
}
?>