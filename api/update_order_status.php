<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: POST");
header("Content-Type: application/json");

$conn = new mysqli("localhost", "root", "", "elite_escape");
$data = json_decode(file_get_contents("php://input"), true);

$id = intval($data['id']);
$status = $conn->real_escape_string($data['status']);

$sql = "UPDATE food_orders SET status='$status' WHERE id=$id";
if ($conn->query($sql)) {
    echo json_encode(["success" => true]);
} else {
    echo json_encode(["success" => false]);
}
$conn->close();
?>