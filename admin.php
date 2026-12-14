<?php
require_once 'api/db_connect.php';

if (empty($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit;
}

function hasColumn(mysqli $conn, string $table, string $column): bool {
    $t = $conn->real_escape_string($table);
    $c = $conn->real_escape_string($column);
    $res = $conn->query("SHOW COLUMNS FROM `{$t}` LIKE '{$c}'");
    return ($res && $res->num_rows > 0);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_action'])) {
    header("Content-Type: application/json");
    $act = trim($_POST['ajax_action']);

    if ($act === 'update_order_status') {
        $status = trim($_POST['status'] ?? '');
        $id     = intval($_POST['id'] ?? 0);
        if ($id <= 0 || $status === '') {
            http_response_code(400);
            echo json_encode(["success" => false, "message" => "Invalid order data."]);
            exit;
        }
        $stmt = $conn->prepare("UPDATE food_orders SET order_status = ? WHERE id = ?");
        $stmt->bind_param("si", $status, $id);
        $stmt->execute();
        $stmt->close();
        echo json_encode(["success" => true]);
        exit;
    }

    if ($act === 'toggle_menu') {
        $avail = intval($_POST['is_available'] ?? 0) === 1 ? 1 : 0;
        $id    = intval($_POST['id'] ?? 0);
        if ($id <= 0) {
            http_response_code(400);
            echo json_encode(["success" => false, "message" => "Invalid menu item."]);
            exit;
        }
        $stmt = $conn->prepare("UPDATE menu_items SET is_available = ? WHERE id = ?");
        $stmt->bind_param("ii", $avail, $id);
        $stmt->execute();
        $stmt->close();
        echo json_encode(["success" => true]);
        exit;
    }

    if ($act === 'checkout_guest') {
        $bid = intval($_POST['booking_id'] ?? 0);
        $rid = intval($_POST['room_id'] ?? 0);

        if ($bid <= 0) {
            http_response_code(400);
            echo json_encode(["success" => false, "message" => "Invalid booking ID."]);
            exit;
        }

        if (hasColumn($conn, 'room_bookings', 'check_out')) {
            $today = date('Y-m-d');
            $stmt = $conn->prepare("UPDATE room_bookings SET booking_status = 'Checked-Out', check_out = ? WHERE id = ?");
            $stmt->bind_param("si", $today,$bid);
        } else {
            $stmt =$conn->prepare("UPDATE room_bookings SET booking_status = 'Checked-Out' WHERE id = ?");
            $stmt->bind_param("i", $bid);
        }
        $stmt->execute();$stmt->close();

        if ($rid > 0) {
            $upd =$conn->prepare("UPDATE rooms SET status = 'Available' WHERE id = ?");
            $upd->bind_param("i", $rid);
            $upd->execute();$upd->close();
        }

        echo json_encode(["success" => true]);
        exit;
    }
}

function fetchValue(mysqli $conn, string $sql, string$key, $default = 0) {$res = $conn->query($sql);
    if ($res === false) {
        error_log("SQL Error: " . $conn->error . " | Query: " . $sql);
        return $default;
    }
    $row =$res->fetch_assoc();
    return ($row && array_key_exists($key, $row) &&$row[$key] !== null) ?$row[$key] :$default;
}

function fetchRows(mysqli $conn, string $sql): array {$res = $conn->query($sql);
    if ($res === false) {
        error_log("SQL Error: " . $conn->error . " | Query: " . $sql);
        return [];
    }
    $rows = [];
    while ($row =$res->fetch_assoc()) {
        $rows[] =$row;
    }
    return $rows;
}

$avail_rooms   = intval(fetchValue($conn, "SELECT COUNT(*) AS c FROM rooms WHERE status='Available'", 'c', 0));
$total_rooms   = intval(fetchValue($conn, "SELECT COUNT(*) AS c FROM rooms", 'c', 0));
$active_orders = intval(fetchValue($conn, "SELECT COUNT(*) AS c FROM food_orders WHERE order_status != 'Paid'", 'c', 0));
$room_rev      = floatval(fetchValue($conn, "SELECT COALESCE(SUM(room_total),0) AS s FROM room_bookings", 's', 0));
$food_rev      = floatval(fetchValue($conn, "SELECT COALESCE(SUM(total_bill),0) AS s FROM food_orders", 's', 0));

$bookings_list = fetchRows($conn, "
    SELECT b.*, r.room_no, r.room_type
    FROM room_bookings b
    LEFT JOIN rooms r ON b.room_id = r.id
    WHERE b.booking_status != 'Checked-Out'
    ORDER BY b.id DESC
");

$orders_list    = fetchRows($conn, "SELECT * FROM food_orders WHERE order_status != 'Paid' ORDER BY id DESC");
$inquiries_list = fetchRows($conn, "SELECT * FROM contact_inquiries ORDER BY id DESC");
$menu_list      = fetchRows($conn, "SELECT * FROM menu_items ORDER BY category ASC, item_name ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard | Elite Escape</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #fcf9f2; color: #2c1e16; margin: 0; padding: 24px 32px; }
        .top { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .top a { background: #2c1e16; color: #f5ebd9; text-decoration: none; padding: 8px 14px; border-radius: 6px; font-size: 13px; margin-left: 8px; }
        .kpis { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 24px; }
        .kpi { background: #fff; border: 1px solid #e5dac6; padding: 16px; border-radius: 10px; }
        .box { background: #fff; border: 1px solid #e5dac6; border-radius: 10px; padding: 18px; margin-bottom: 22px; }
        .box-head { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 12px; }
        h3 { margin: 0; font-size: 16px; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th, td { padding: 10px; border-bottom: 1px solid #eee4d3; text-align: left; }
        th { background: #f5ebd9; }
        select, button, input { padding: 6px 10px; border-radius: 6px; border: 1px solid #d5c7b2; cursor: pointer; }
        input[type="text"] { cursor: text; }
        .btn-settle { background: #2e7d32; color: #fff; border: none; font-weight: 600; }
        .stock-wrap { max-height: 420px; overflow-y: auto; }
    </style>
</head>
<body>
<div class="top">
    <div>
        <h2>Elite Escape — Admin Dashboard</h2>
        <small>Logged in as <?= htmlspecialchars($_SESSION['admin_user']) ?></small>
    </div>
    <div>
        <a href="logout.php">Logout</a>
    </div>
</div>

<div class="kpis">
    <div class="kpi"><small>Available Rooms</small><h2><?= $avail_rooms ?> / <?= $total_rooms ?></h2></div>
    <div class="kpi"><small>Active Food Orders</small><h2><?= $active_orders ?></h2></div>
    <div class="kpi"><small>Room Revenue</small><h2>₹<?= number_format($room_rev, 0) ?></h2></div>
    <div class="kpi"><small>Total Revenue</small><h2>₹<?= number_format($room_rev +$food_rev, 0) ?></h2></div>
</div>

<div class="box">
    <div class="box-head"><h3>Website Room Bookings</h3></div>
    <table>
        <thead>
            <tr><th>ID</th><th>Room / Suite</th><th>Guest</th><th>Phone</th><th>Check-In</th><th>Check-Out</th><th>Nights & Bill</th><th>Status</th><th>Action</th></tr>
        </thead>
        <tbody>
            <?php if (!empty($bookings_list)): foreach ($bookings_list as$b):
                $inDate  =$b['check_in'] ?? '';
                $nCount  = intval($b['nights'] ?? 1);
                $outDate = !empty($b['check_out'])
                    ? $b['check_out']
                    : (($inDate !== '') ? date('Y-m-d', strtotime($inDate . " +{$nCount} days")) : '-');
                $roomLabel = !empty($b['room_type'])
                    ? ($b['room_type'] . (!empty($b['room_no']) ? ' #' . $b['room_no'] : ''))
                    : 'Deluxe Courtyard Room';
            ?>
            <tr>
                <td>#<?= intval($b['id']) ?></td>
                <td><strong><?= htmlspecialchars($roomLabel) ?></strong></td>
                <td><?= htmlspecialchars($b['guest_name'] ?? '') ?></td>
                <td><?= htmlspecialchars($b['phone'] ?? '') ?></td>
                <td><?= htmlspecialchars($inDate) ?></td>
                <td><?= htmlspecialchars($outDate) ?></td>
                <td><?= $nCount ?>N — ₹<?= number_format(floatval($b['room_total'] ?? 0), 2) ?></td>
                <td><?= htmlspecialchars($b['booking_status'] ?? '') ?></td>
                <td>
                    <?php if (($b['booking_status'] ?? '') !== 'Checked-Out'): ?>
                    <button class="btn-settle" onclick="postAct({ajax_action:'checkout_guest', booking_id:<?= intval($b['id']) ?>, room_id:<?= intval($b['room_id'] ?? 0) ?>})">Checkout</button>
                    <?php else: ?>Checked-Out<?php endif; ?>
                </td>
            </tr>
            <?php endforeach; else: ?>
            <tr><td colspan="9">No active room bookings.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<div class="box">
    <div class="box-head"><h3>Website Food Orders</h3></div>
    <table>
        <thead><tr><th>ID</th><th>Target</th><th>Items</th><th>Bill</th><th>Status</th></tr></thead>
        <tbody>
            <?php if (!empty($orders_list)): foreach ($orders_list as$o): ?>
            <tr>
                <td>#<?= intval($o['id']) ?></td>
                <td><strong><?= htmlspecialchars($o['order_target'] ?? '') ?></strong></td>
                <td><?= htmlspecialchars($o['items_summary'] ?? '') ?></td>
                <td>₹<?= number_format(floatval($o['total_bill'] ?? 0), 2) ?></td>
                <td>
                    <select onchange="postAct({ajax_action:'update_order_status', id:<?= intval($o['id']) ?>, status:this.value})">
                        <option value="Pending" <?= ($o['order_status'] ?? '')=='Pending'?'selected':'' ?>>Pending</option>
                        <option value="Preparing" <?= ($o['order_status'] ?? '')=='Preparing'?'selected':'' ?>>Preparing</option>
                        <option value="Served" <?= ($o['order_status'] ?? '')=='Served'?'selected':'' ?>>Served</option>
                        <option value="Paid" <?= ($o['order_status'] ?? '')=='Paid'?'selected':'' ?>>Paid</option>
                    </select>
                </td>
            </tr>
            <?php endforeach; else: ?>
            <tr><td colspan="5">No active food orders.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<div class="box">
    <div class="box-head">
        <h3>Menu Stock Control (<?= count($menu_list) ?> Items)</h3>
        <input type="text" id="menuSearchInput" placeholder="Search dish or category..." onkeyup="filterMenuStock()">
    </div>
    <div class="stock-wrap">
        <table id="menuStockTable">
            <thead><tr><th>Dish</th><th>Category</th><th>Price</th><th>Availability</th></tr></thead>
            <tbody>
                <?php if (!empty($menu_list)): foreach ($menu_list as$m): ?>
                <tr class="menu-stock-row">
                    <td><?= htmlspecialchars($m['item_name'] ?? '') ?></td>
                    <td><?= htmlspecialchars($m['category'] ?? '-') ?></td>
                    <td>₹<?= number_format(floatval($m['price'] ?? 0), 2) ?></td>
                    <td>
                        <select onchange="postAct({ajax_action:'toggle_menu', id:<?= intval($m['id']) ?>, is_available:this.value})">
                            <option value="1" <?= intval($m['is_available'] ?? 0)==1?'selected':'' ?>>Available</option>
                            <option value="0" <?= intval($m['is_available'] ?? 0)==0?'selected':'' ?>>Out of Stock</option>
                        </select>
                    </td>
                </tr>
                <?php endforeach; else: ?>
                <tr><td colspan="4">No menu items found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="box">
    <div class="box-head"><h3>Website Contact Inquiries</h3></div>
    <table>
        <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Subject</th><th>Message</th><th>Time</th></tr></thead>
        <tbody>
            <?php if (!empty($inquiries_list)): foreach ($inquiries_list as$q): ?>
            <tr>
                <td><?= htmlspecialchars($q['customer_name'] ?? '') ?></td>
                <td><?= htmlspecialchars($q['email'] ?? '-') ?></td>
                <td><?= htmlspecialchars($q['phone'] ?? '') ?></td>
                <td><?= htmlspecialchars($q['subject'] ?? 'General Inquiry') ?></td>
                <td><?= htmlspecialchars($q['message'] ?? '') ?></td>
                <td><?= htmlspecialchars($q['created_at'] ?? '') ?></td>
            </tr>
            <?php endforeach; else: ?>
            <tr><td colspan="6">No contact inquiries yet.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<script>
function postAct(payload) {
    const fd = new FormData();
    for (const k in payload) fd.append(k, payload[k]);
    fetch('admin.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(res => { if (res.success) location.reload(); });
}

function filterMenuStock() {
    const q = (document.getElementById('menuSearchInput')?.value || '').toLowerCase().trim();
    const rows = document.querySelectorAll('#menuStockTable tbody tr.menu-stock-row');
    rows.forEach((row) => {
        const txt = row.innerText.toLowerCase();
        row.style.display = txt.includes(q) ? '' : 'none';
    });
}
</script>
</body>
</html>