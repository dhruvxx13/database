<?php
require_once 'db_connect.php';
header("Content-Type: application/json");

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin && preg_match('#^https?://(localhost|127\.0\.0\.1)(:\d+)?$#', $origin)) {
    header("Access-Control-Allow-Origin: " . $origin);
    header("Access-Control-Allow-Credentials: true");
} else {
    header("Access-Control-Allow-Origin: http://localhost:5173");
    header("Access-Control-Allow-Credentials: true");
}
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

function normalize_indian_phone(string $rawPhone): string {
    $digits = preg_replace('/\D+/', '', $rawPhone);
    if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
        return substr($digits, 2);
    }
    if (strlen($digits) === 11 && str_starts_with($digits, '0')) {
        return substr($digits, 1);
    }
    return $digits;
}

try {
    $raw = file_get_contents("php://input");
    $input = json_decode($raw, true);
    $data = (is_array($input) && !empty($input)) ? $input : $_POST;
    $type = trim($data['form_type'] ?? '');

    if ($type === 'room_booking') {
        $room_name  = trim($data['room_name'] ?? '');
        $guest_name = trim($data['guest_name'] ?? '');
        $email      = trim($data['email'] ?? '');
        $phone_raw  = trim($data['phone'] ?? '');
        $check_in   = trim($data['check_in'] ?? '');
        $check_out  = trim($data['check_out'] ?? '');
        $rate       = floatval($data['price_per_night'] ?? 4500);

        $phone = normalize_indian_phone($phone_raw);

        if ($room_name === '' || $guest_name === '' || $phone === '' || $check_in === '' || $check_out === '') {
            http_response_code(400);
            echo json_encode(["success" => false, "message" => "Please fill all reservation fields."]);
            exit;
        }

        if (!preg_match('/^[6-9]\d{9}$/', $phone)) {
            http_response_code(400);
            echo json_encode(["success" => false, "message" => "Please enter a valid 10-digit mobile number."]);
            exit;
        }

        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            http_response_code(400);
            echo json_encode(["success" => false, "message" => "Please enter a valid email address."]);
            exit;
        }

        $d1 = DateTime::createFromFormat('Y-m-d', $check_in);
        $d2 = DateTime::createFromFormat('Y-m-d', $check_out);
        if (!$d1 || !$d2) {
            $d1 = new DateTime($check_in);
            $d2 = new DateTime($check_out);
        }
        if ($d2 <= $d1) {
            http_response_code(400);
            echo json_encode(["success" => false, "message" => "Check-Out Date must be after Check-In Date."]);
            exit;
        }

        $roomRow = null;
        $stmtR = $conn->prepare("SELECT id, room_type, price_per_night FROM rooms WHERE room_type = ? LIMIT 1");
        if ($stmtR) {
            $stmtR->bind_param("s", $room_name);
            $stmtR->execute();
            $roomRow = $stmtR->get_result()->fetch_assoc();
            $stmtR->close();
        }

        if (!$roomRow) {
            $resAny = $conn->query("SELECT id, room_type, price_per_night FROM rooms ORDER BY id ASC LIMIT 1");
            if ($resAny && $resAny->num_rows > 0) {
                $roomRow = $resAny->fetch_assoc();
            }
        }

        if (!$roomRow) {
            http_response_code(400);
            echo json_encode(["success" => false, "message" => "No room found in rooms table."]);
            exit;
        }

        $room_id = intval($roomRow['id']);
        $resolved_room_type = !empty($roomRow['room_type']) ? $roomRow['room_type'] : $room_name;

        $nightRate = $rate > 0 ? $rate : floatval($roomRow['price_per_night']);
        if ($nightRate <= 0) {
            $nightRate = 4500;
        }

        $nights = max(1, $d1->diff($d2)->days);

        // Check overlapping active bookings using check_in and nights
        $chk = $conn->prepare("
            SELECT id FROM room_bookings
            WHERE room_id = ?
              AND booking_status != 'Checked-Out'
              AND check_in < ?
              AND DATE_ADD(check_in, INTERVAL nights DAY) > ?
        ");
        if ($chk === false) {
            http_response_code(500);
            echo json_encode(["success" => false, "message" => "SQL Check Error: " . $conn->error]);
            exit;
        }
        $chk->bind_param("iss", $room_id, $check_out, $check_in);
        $chk->execute();
        if ($chk->get_result()->num_rows > 0) {
            http_response_code(409);
            echo json_encode(["success" => false, "message" => "$resolved_room_type is already booked for selected dates."]);
            exit;
        }
        $chk->close();

        $room_total = $nights * $nightRate;
        $guest_display = $email !== '' ? ($guest_name . " (" . $email . ")") : $guest_name;
        $phone_clean = substr($phone, 0, 15);

        $stmt = $conn->prepare("
            INSERT INTO room_bookings (room_id, guest_name, phone, check_in, nights, room_total, booking_status)
            VALUES (?, ?, ?, ?, ?, ?, 'Booked')
        ");
        if ($stmt === false) {
            http_response_code(500);
            echo json_encode(["success" => false, "message" => "SQL Prepare Error: " . $conn->error]);
            exit;
        }
        $stmt->bind_param("isssid", $room_id, $guest_display, $phone_clean, $check_in, $nights, $room_total);
        $stmt->execute();
        $stmt->close();

        $upd = $conn->prepare("UPDATE rooms SET status = 'Occupied' WHERE id = ?");
        if ($upd) {
            $upd->bind_param("i", $room_id);
            $upd->execute();
            $upd->close();
        }

        echo json_encode([
            "success" => true,
            "message" => "Booking confirmed for $resolved_room_type ($nights night(s), ₹" . number_format($room_total, 0) . ")!"
        ]);
        exit;
    }

    if ($type === 'food_order') {
        $order_target = trim($data['order_target'] ?? 'Table 01');
        $room_id      = !empty($data['room_id']) ? intval($data['room_id']) : null;
        $guest_email  = trim($data['email'] ?? '');
        $guest_phone  = normalize_indian_phone(trim($data['phone'] ?? ''));

        if ($order_target === '') {
            http_response_code(400);
            echo json_encode(["success" => false, "message" => "Please enter Room or Table target."]);
            exit;
        }

        if ($guest_email !== '' && !filter_var($guest_email, FILTER_VALIDATE_EMAIL)) {
            http_response_code(400);
            echo json_encode(["success" => false, "message" => "Please enter a valid email address."]);
            exit;
        }

        if ($guest_phone !== '' && !preg_match('/^[6-9]\d{9}$/', $guest_phone)) {
            http_response_code(400);
            echo json_encode(["success" => false, "message" => "Please enter a valid 10-digit mobile number."]);
            exit;
        }

        $requested_items = [];
        if (!empty($data['items']) && is_array($data['items'])) {
            foreach ($data['items'] as $entry) {
                $mid    = intval($entry['menu_id'] ?? $entry['id'] ?? 0);
                $iname  = trim($entry['item_name'] ?? $entry['name'] ?? '');
                $iprice = floatval($entry['price'] ?? 0);
                $q      = max(1, intval($entry['qty'] ?? 1));

                if ($mid > 0 || $iname !== '') {
                    $requested_items[] = [
                        'menu_id'   => $mid,
                        'item_name' => $iname,
                        'price'     => $iprice,
                        'qty'       => $q,
                    ];
                }
            }
        } elseif (!empty($data['menu_id'])) {
            $requested_items[] = [
                'menu_id'   => intval($data['menu_id']),
                'item_name' => trim($data['item_name'] ?? ''),
                'price'     => floatval($data['price'] ?? 0),
                'qty'       => max(1, intval($data['qty'] ?? 1)),
            ];
        }

        if (empty($requested_items)) {
            http_response_code(400);
            echo json_encode(["success" => false, "message" => "Please select at least one dish."]);
            exit;
        }

        $stmtById   = $conn->prepare("SELECT item_name, price, is_available FROM menu_items WHERE id = ? LIMIT 1");
        $stmtByName = $conn->prepare("SELECT item_name, price, is_available FROM menu_items WHERE LOWER(TRIM(item_name)) = LOWER(TRIM(?)) LIMIT 1");

        $summary_parts = [];
        $total_bill = 0.0;

        foreach ($requested_items as $req) {
            $dish = null;

            if ($req['menu_id'] > 0 && $stmtById) {
                $stmtById->bind_param("i", $req['menu_id']);
                $stmtById->execute();
                $dish = $stmtById->get_result()->fetch_assoc();
            }

            if (!$dish && $req['item_name'] !== '' && $stmtByName) {
                $stmtByName->bind_param("s", $req['item_name']);
                $stmtByName->execute();
                $dish = $stmtByName->get_result()->fetch_assoc();
            }

            if ($dish) {
                if (intval($dish['is_available']) !== 1) {
                    if ($stmtById) $stmtById->close();
                    if ($stmtByName) $stmtByName->close();
                    http_response_code(400);
                    echo json_encode(["success" => false, "message" => $dish['item_name'] . " is currently unavailable."]);
                    exit;
                }
                $final_name  = $dish['item_name'];
                $final_price = floatval($dish['price']);
            } else {
                $final_name  = $req['item_name'];
                $final_price = $req['price'];
            }

            if ($final_name === '' || $final_price <= 0) {
                if ($stmtById) $stmtById->close();
                if ($stmtByName) $stmtByName->close();
                http_response_code(400);
                echo json_encode(["success" => false, "message" => "Selected dish not found."]);
                exit;
            }

            $summary_parts[] = $final_name . " x" . $req['qty'];
            $total_bill += $final_price * $req['qty'];
        }

        if ($stmtById) $stmtById->close();
        if ($stmtByName) $stmtByName->close();

        $summary = implode(", ", $summary_parts);

        $stmt = $conn->prepare("INSERT INTO food_orders (order_target, room_id, items_summary, total_bill, order_status) VALUES (?, ?, ?, ?, 'Pending')");
        if ($stmt === false) {
            http_response_code(500);
            echo json_encode(["success" => false, "message" => "SQL Order Error: " . $conn->error]);
            exit;
        }
        $stmt->bind_param("sisd", $order_target, $room_id, $summary, $total_bill);
        $stmt->execute();
        $stmt->close();

        echo json_encode([
            "success" => true,
            "message" => "Order placed for $order_target ($summary — ₹" . number_format($total_bill, 2) . ")!"
        ]);
        exit;
    }

    if ($type === 'contact_inquiry') {
        $customer_name = trim($data['customer_name'] ?? $data['name'] ?? '');
        $email         = trim($data['email'] ?? '');
        $phone         = normalize_indian_phone(trim($data['phone'] ?? ''));
        $subject       = trim($data['subject'] ?? '');
        $message       = trim($data['message'] ?? '');

        if ($subject === '') {
            $subject = 'Website Contact Inquiry';
        }

        if ($customer_name === '' || mb_strlen($customer_name) < 2) {
            http_response_code(400);
            echo json_encode(["success" => false, "message" => "Please enter a valid name (at least 2 characters)."]);
            exit;
        }

        if (!preg_match('/^[a-zA-Z]+(?:\s+[a-zA-Z]+)*$/', $customer_name)) {
            http_response_code(400);
            echo json_encode(["success" => false, "message" => "Name must contain only letters and spaces."]);
            exit;
        }

        if ($phone === '' || !preg_match('/^[6-9]\d{9}$/', $phone)) {
            http_response_code(400);
            echo json_encode(["success" => false, "message" => "Please enter a valid 10-digit mobile number."]);
            exit;
        }

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            http_response_code(400);
            echo json_encode(["success" => false, "message" => "Please enter a valid email address."]);
            exit;
        }

        if ($message === '' || mb_strlen($message) < 10) {
            http_response_code(400);
            echo json_encode(["success" => false, "message" => "Message must be at least 10 characters long."]);
            exit;
        }

        $customer_name = substr($customer_name, 0, 120);
        $email         = substr($email, 0, 120);
        $phone_clean   = substr($phone, 0, 15);
        $subject       = substr($subject, 0, 120);
        $message       = substr($message, 0, 2000);

        $stmt = $conn->prepare("
            INSERT INTO contact_inquiries (customer_name, email, phone, subject, message, status)
            VALUES (?, ?, ?, ?, ?, 'New')
        ");
        if ($stmt === false) {
            http_response_code(500);
            echo json_encode(["success" => false, "message" => "SQL Inquiry Error: " . $conn->error]);
            exit;
        }
        $stmt->bind_param("sssss", $customer_name, $email, $phone_clean, $subject, $message);
        $stmt->execute();
        $stmt->close();

        echo json_encode([
            "success" => true,
            "message" => "Your message has been saved! We will contact you shortly."
        ]);
        exit;
    }

    http_response_code(400);
    echo json_encode(["success" => false, "message" => "Invalid form_type."]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Server error: " . $e->getMessage()]);
}
?>