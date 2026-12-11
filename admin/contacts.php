
<?php
session_start();
require_once __DIR__ . "/../db.php";

if (empty($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit;
}

$adminName = $_SESSION["admin_username"] ?? "Admin";
$contacts = [];
$error = "";

try {
    $stmt = $conn->query("SELECT * FROM contact ORDER BY id DESC");
    $contacts = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log($e->getMessage());
    $error = "Unable to load contact records. Please check your contact table.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Records | Elite Escape</title>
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
            <a href="contacts.php" class="active"><span>▤</span> Contact Records</a>
            <a href="bookings.php"><span>▣</span> Bookings</a>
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
                <h1>Contact Records</h1>
                <p>Manage customer contact enquiries</p>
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
                    <p>Total Contact Records</p>
                    <h2><?= count($contacts) ?></h2>
                    <small>Customer enquiries received</small>
                </div>
                <div class="stat-icon gold">▤</div>
            </div>
        </section>

        <section class="table-card">

            <div class="table-header">
                <div>
                    <h2>All Customer Enquiries</h2>
                    <p>Contact form submissions</p>
                </div>

                <input
                    type="text"
                    id="search"
                    placeholder="Search name, mobile or email..."
                >
            </div>

            <div class="table-scroll">
                <table id="contactTable">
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
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>
                    <?php if (!empty($contacts)): ?>

                        <?php foreach ($contacts as $row): ?>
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
                                    <?= htmlspecialchars($row["Guests"] ?? "") ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row["No_Rooms"] ?? "") ?>
                                </td>

                                <td class="actions">
                                    <a
                                        href="view.php?id=<?= (int)$row["id"] ?>"
                                        class="view-btn"
                                    >View</a>

                                    <a
                                        href="delete.php?id=<?= (int)$row["id"] ?>"
                                        class="delete-btn"
                                        onclick="return confirm('Are you sure you want to delete this contact record?')"
                                    >Delete</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                    <?php else: ?>
                        <tr>
                            <td colspan="10" class="empty">
                                No customer contact records found.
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

    document.querySelectorAll("#contactTable tbody tr").forEach(row => {
        row.style.display = row.innerText.toLowerCase().includes(value)
            ? ""
            : "none";
    });
});
</script>

</body>
</html>
