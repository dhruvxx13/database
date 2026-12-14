<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: GET, POST");
header("Content-Type: application/json");

$conn = new mysqli("localhost", "root", "", "elite_escape");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents("php://input"), true);
    $id = intval($data['id']);
    $availability = $conn->real_escape_string($data['availability']);
    $conn->query("UPDATE menu_items SET availability='$availability' WHERE id=$id");
    echo json_encode(["success" => true]);
} else {
    $result = $conn->query("SELECT * FROM menu_items ORDER BY id ASC");
    $items = [];
    while ($row = $result->fetch_assoc()) {
        $items[] = $row;
    }
    echo json_encode($items);
}
$conn->close();
?>