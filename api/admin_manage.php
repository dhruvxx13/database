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

if (empty($_SESSION['admin_logged_in'])) {
    http_response_code(401);
    echo json_encode(["success" => false, "message" => "Unauthorized"]);
    exit;
}

$input = json_decode(file_get_contents("php://input"), true) ?? [];
$action = $input['action'] ?? $_POST['action'] ?? 'get_dashboard';

if ($action === 'get_dashboard') {
    $bookings = [];
    $resB = $conn->query("SELECT * FROM room_bookings ORDER BY id DESC");
    if ($resB) {
        while ($row = $resB->fetch_assoc()) $bookings[] = $row;
    }

    $orders = [];
    $resO = $conn->query("SELECT * FROM food_orders ORDER BY id DESC");
    if ($resO) {
        while ($row = $resO->fetch_assoc()) $orders[] = $row;
    }

    $inquiries = [];
    $resI = $conn->query("SELECT * FROM contact_inquiries ORDER BY id DESC");
    if ($resI) {
        while ($row = $resI->fetch_assoc()) $inquiries[] = $row;
    }

    $menu = [];
    $resM = $conn->query("SELECT * FROM menu_items ORDER BY item_name ASC");
    if ($resM) {
        while ($row = $resM->fetch_assoc()) $menu[] = $row;
    }

    $avail = $conn->query("SELECT COUNT(*) AS c FROM rooms WHERE status='Available'")->fetch_assoc()['c'] ?? 0;
    $totalRooms = $conn->query("SELECT COUNT(*) AS c FROM rooms")->fetch_assoc()['c'] ?? 0;
    $activeOrders = $conn->query("SELECT COUNT(*) AS c FROM food_orders WHERE order_status != 'Paid'")->fetch_assoc()['c'] ?? 0;
    $roomRev = $conn->query("SELECT COALESCE(SUM(total_amount),0) AS s FROM room_bookings")->fetch_assoc()['s'] ?? 0;
    $foodRev = $conn->query("SELECT COALESCE(SUM(total_bill),0) AS s FROM food_orders")->fetch_assoc()['s'] ?? 0;

    echo json_encode([
        "success" => true,
        "bookings" => $bookings,
        "orders" => $orders,
        "inquiries" => $inquiries,
        "menu" => $menu,
        "kpis" => [
            "available_rooms" => intval($avail),
            "total_rooms" => intval($totalRooms),
            "active_orders" => intval($activeOrders),
            "revenue" => floatval($roomRev) + floatval($foodRev)
        ]
    ]);
    exit;
}

if ($action === 'update_order_status') {
    $id = intval($input['id'] ?? $_POST['id'] ?? 0);
    $status = trim($input['status'] ?? $_POST['status'] ?? 'Pending');
    $stmt = $conn->prepare("UPDATE food_orders SET order_status = ? WHERE id = ?");
    $stmt->bind_param("si", $status, $id);
    $stmt->execute();
    echo json_encode(["success" => true]);
    exit;
}

if ($action === 'update_room_status') {
    $id = intval($input['id'] ?? $_POST['id'] ?? 0);
    $status = trim($input['status'] ?? $_POST['status'] ?? 'Available');
    $stmt = $conn->prepare("UPDATE rooms SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $status, $id);
    $stmt->execute();
    echo json_encode(["success" => true]);
    exit;
}

if ($action === 'toggle_menu') {
    $id = intval($input['id'] ?? $_POST['id'] ?? 0);
    $avail = intval($input['is_available'] ?? $_POST['is_available'] ?? 1);
    $stmt = $conn->prepare("UPDATE menu_items SET is_available = ? WHERE id = ?");
    $stmt->bind_param("ii", $avail, $id);
    $stmt->execute();
    echo json_encode(["success" => true]);
    exit;
}

if ($action === 'checkout_guest') {
    $booking_id = intval($input['booking_id'] ?? $_POST['booking_id'] ?? 0);
    $room_name = trim($input['room_name'] ?? $_POST['room_name'] ?? '');

    $stmt = $conn->prepare("UPDATE room_bookings SET booking_status = 'Checked-Out' WHERE id = ?");
    $stmt->bind_param("i", $booking_id);
    $stmt->execute();

    if ($room_name !== '') {
        $upd = $conn->prepare("UPDATE rooms SET status = 'Cleaning' WHERE room_type = ?");
        $upd->bind_param("s", $room_name);
        $upd->execute();
    }

    echo json_encode(["success" => true]);
    exit;
}

echo json_encode(["success" => false, "message" => "Unknown action"]);
?>