
<?php
session_start();
require_once __DIR__ . "/../db.php";

if (empty($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: menu.php");
    exit;
}

if (!hash_equals($_SESSION["menu_csrf"] ?? "", $_POST["csrf_token"] ?? "")) {
    die("Invalid request.");
}

$id = (int)($_POST["id"] ?? 0);

if ($id > 0) {
    $stmt = $conn->prepare("SELECT image FROM menu_items WHERE id = ?");
    $stmt->execute([$id]);
    $item = $stmt->fetch();

    $delete = $conn->prepare("DELETE FROM menu_items WHERE id = ?");
    $delete->execute([$id]);

    if ($item && !empty($item["image"])) {
        $imagePath = __DIR__ . "/" . $item["image"];

        if (is_file($imagePath)) {
            unlink($imagePath);
        }
    }
}

header("Location: menu.php");
exit;
