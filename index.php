<?php
require_once 'api/db_connect.php';
$menu_items = $conn->query("SELECT * FROM menu_items WHERE is_available = 1 ORDER BY item_name ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Elite Escape | Hotel & Restaurant</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #fcf9f2; color: #2c1e16; margin: 0; }
        header { background: #2c1e16; color: #f5ebd9; padding: 18px 40px; display: flex; justify-content: space-between; align-items: center; }
        header a { color: #c59d5f; text-decoration: none; font-weight: 600; border: 1px solid #c59d5f; padding: 8px 14px; border-radius: 6px; font-size: 13px; }
        .grid { max-width: 1100px; margin: 32px auto; padding: 0 20px; display: grid; grid-template-columns: repeat(3, 1fr); gap: 24px; }
        .card { background: #fff; border: 1px solid #e5dac6; border-radius: 12px; padding: 22px; }
        h2 { font-size: 18px; margin-bottom: 12px; }
        label { display: block; font-size: 13px; font-weight: 600; margin-top: 10px; }
        input, select, textarea { width: 100%; padding: 9px; margin-top: 4px; border: 1px solid #d5c7b2; border-radius: 6px; box-sizing: border-box; }
        button { width: 100%; margin-top: 14px; padding: 11px; background: #2c1e16; color: #f5ebd9; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; }
        .msg { margin-top: 10px; font-size: 13px; font-weight: 600; color: #2e7d32; }
    </style>
</head>
<body>
<header>
    <div><strong>ELITE ESCAPE</strong></div>
    <a href="login.php">Admin Login →</a>
</header>

<div class="grid">
    <div class="card">
        <h2>Direct Room Reservation</h2>
        <form onsubmit="submitApi(event, 'msg1')">
            <input type="hidden" name="form_type" value="room_booking">
            <label>Suite / Room</label>
            <select name="room_name">
                <option value="Heritage Canopy Suite" data-rate="6500">Heritage Canopy Suite (₹6500/night)</option>
                <option value="Deluxe Garden Suite" data-rate="4500">Deluxe Garden Suite (₹4500/night)</option>
                <option value="Royal Courtyard Villa" data-rate="8500">Royal Courtyard Villa (₹8500/night)</option>
            </select>
            <label>Full Name</label>
            <input type="text" name="guest_name" required>
            <label>Email Address</label>
            <input type="email" name="email" required>
            <label>Phone Number</label>
            <input type="text" name="phone" required>
            <label>Check-In Date</label>
            <input type="date" name="check_in" required>
            <label>Check-Out Date</label>
            <input type="date" name="check_out" required>
            <button type="submit">CONFIRM BOOKING</button>
            <div class="msg" id="msg1"></div>
        </form>
    </div>

    <div class="card">
        <h2>Order Food</h2>
        <form onsubmit="submitApi(event, 'msg2')">
            <input type="hidden" name="form_type" value="food_order">
            <label>Dish</label>
            <select name="menu_id">
                <?php if ($menu_items): while($m = $menu_items->fetch_assoc()): ?>
                <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['item_name']) ?> (₹<?= $m['price'] ?>)</option>
                <?php endwhile; endif; ?>
            </select>
            <label>Quantity</label>
            <input type="number" name="qty" min="1" value="1" required>
            <label>Table / Room</label>
            <input type="text" name="order_target" value="Table 01" required>
            <button type="submit">Place Order</button>
            <div class="msg" id="msg2"></div>
        </form>
    </div>

    <div class="card">
        <h2>Contact Us</h2>
        <form onsubmit="submitApi(event, 'msg3')">
            <input type="hidden" name="form_type" value="contact_inquiry">
            <label>Full Name</label>
            <input type="text" name="customer_name" required>
            <label>Email</label>
            <input type="email" name="email">
            <label>Phone</label>
            <input type="text" name="phone" required>
            <label>Message</label>
            <textarea name="message" rows="4" required></textarea>
            <button type="submit">Send Message</button>
            <div class="msg" id="msg3"></div>
        </form>
    </div>
</div>

<script>
function submitApi(e, targetId) {
    e.preventDefault();
    const form = e.target;
    const fd = new FormData(form);
    const roomSel = form.querySelector('select[name="room_name"]');
    if (roomSel) {
        const opt = roomSel.options[roomSel.selectedIndex];
        fd.append('price_per_night', opt.getAttribute('data-rate') || '6500');
    }
    fetch('api/website_submit.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(res => {
            document.getElementById(targetId).innerText = res.message;
            if (res.success) form.reset();
        });
}
</script>
</body>
</html>