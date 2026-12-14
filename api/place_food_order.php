<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: POST");
header("Content-Type: application/json");

$conn = new mysqli("localhost", "root", "", "elite_escape"); // Apna DB name check karein

$data = json_decode(file_get_contents("php://input"), true);

if (!empty($data['target']) && !empty($data['items']) && isset($data['bill'])) {
    $target = $conn->real_escape_string($data['target']);
    $items = $conn->real_escape_string($data['items']);
    $bill = floatval($data['bill']);

    $sql = "INSERT INTO food_orders (target, items, bill, status) VALUES ('$target', '$items', '$bill', 'Pending')";
    
    if ($conn->query($sql)) {
        echo json_encode(["success" => true, "message" => "Order placed successfully!"]);
    } else {
        echo json_encode(["success" => false, "message" => $conn->error]);
    }
} else {
    echo json_encode(["success" => false, "message" => "Incomplete order details"]);
}
$conn->close();
?>