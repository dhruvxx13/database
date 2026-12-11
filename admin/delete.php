
<?php
session_start();

if (empty($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit;
}

require_once "../db.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: dashboard.php");
    exit;
}

$id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);

if ($id && $id > 0) {
    $stmt = $conn->prepare("DELETE FROM contact WHERE id = :id");
    $stmt->execute([":id" => $id]);
}

header("Location: dashboard.php");
exit;
