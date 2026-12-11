
<?php
session_start();
require_once __DIR__ . "/../db.php";

if (empty($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit;
}

$adminName = $_SESSION["admin_username"] ?? "Admin";
$bookings = [];
$error = "";

try {
    $stmt = $conn->query("SELECT * FROM bookings ORDER BY id DESC");
    $bookings = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log($e->getMessage());
    $error = "Bookings table not found. Please create the bookings table first.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bookings | Elite Escape</title>
    <link rel="stylesheet" href="admin.css">
</head>
<body>

<div class="admin-layout">

    <aside class="sidebar">
        <div class="brand">
            <h2>ELITE ESCAPE</h2>
            <p>HOTEL & RESTAURANT</p>
        </div>

        <div class="sidebar-heading">MAIN MENU</div>

        <nav>
            <a href="dashboard.php"><span>▦</span> Dashboard</a>
            <a href="contacts.php"><span>▤</span> Contact Records</a>
            <a href="bookings.php" class="active"><span>▣</span> Bookings</a>
        </nav>

        <div class="sidebar-bottom">
            <a href="logout.php" class="logout-link">
                <span>↪</span> Logout
            </a>
        </div>
    </aside>

    <main class="main-content">

        <header class="topbar">
            <div>
                <h1>Bookings</h1>
                <p>Manage hotel booking records</p>
            </div>

            <div class="admin-profile">
                <div class="profile-icon">
                    <?= htmlspecialchars(strtoupper(substr($adminName, 0, 1))) ?>
                </div>
                <div>
                    <strong><?= htmlspecialchars($adminName) ?></strong>
                    <small>Administrator</small>
                </div>
            </div>
        </header>

        <?php if ($error): ?>
            <div class="error-message">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <section class="stats">
            <div class="stat-card">
                <div class="stat-info">
                    <p>Total Bookings</p>
                    <h2><?= count($bookings) ?></h2>
                    <small>All booking records</small>
                </div>
                <div class="stat-icon gold">▣</div>
            </div>

            <div class="stat-card">
                <div class="stat-info">
                    <p>Pending Bookings</p>
                    <h2>
                        <?php
                        $pending = 0;
                        foreach ($bookings as $booking) {
                            if (strtolower($booking["Status"] ?? "Pending") === "pending") {
                                $pending++;
                            }
                        }
                        echo $pending;
                        ?>
                    </h2>
                    <small>Awaiting confirmation</small>
                </div>
                <div class="stat-icon green">◷</div>
            </div>
        </section>

        <section class="table-card">

            <div class="table-header">
                <div>
                    <h2>All Hotel Bookings</h2>
                    <p>Customer booking information</p>
                </div>

                <input
                    type="text"
                    id="search"
                    placeholder="Search customer or mobile..."
                >
            </div>

            <div class="table-scroll">
                <table id="bookingTable">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Customer Name</th>
                            <th>Mobile</th>
                            <th>Email</th>
                            <th>Check In</th>
                            <th>Check Out</th>
                            <th>Room Type</th>
                            <th>Guests</th>
                            <th>Rooms</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>
                    <?php if (!empty($bookings)): ?>

                        <?php foreach ($bookings as $row): ?>
                            <tr>
                                <td><?= (int)$row["id"] ?></td>

                                <td>
                                    <?= htmlspecialchars($row["Full_Name"] ?? "") ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row["Mobile_No"] ?? "") ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row["Email_Address"] ?? "") ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row["Check_In"] ?? "") ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row["Check_Out"] ?? "") ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row["Room_Type"] ?? "") ?>
                                </td>

                                <td>
                                    <?= (int)($row["Guests"] ?? 1) ?>
                                </td>

                                <td>
                                    <?= (int)($row["No_Rooms"] ?? 1) ?>
                                </td>

                                <td>
                                    <span class="booking-status">
                                        <?= htmlspecialchars($row["Status"] ?? "Pending") ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                    <?php else: ?>
                        <tr>
                            <td colspan="10" class="empty">
                                No booking records found.
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>

        </section>

        <footer class="dashboard-footer">
            © <?= date("Y") ?> Elite Escape Hotel & Restaurant. All Rights Reserved.
        </footer>

    </main>
</div>

<script>
document.getElementById("search").addEventListener("input", function () {
    const value = this.value.toLowerCase();

    document.querySelectorAll("#bookingTable tbody tr").forEach(row => {
        row.style.display = row.innerText.toLowerCase().includes(value)
            ? ""
            : "none";
    });
});
</script>

</body>
</html>
