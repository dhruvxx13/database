
<?php
session_start();
require_once __DIR__ . "/../db.php";

if (empty($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit;
}

$adminName = $_SESSION["admin_username"] ?? "Admin";

try {
    $stmt = $conn->query("SELECT * FROM contact ORDER BY id DESC");
    $contacts = $stmt->fetchAll();
    $totalContacts = count($contacts);
    $dbError = "";
} catch (PDOException $e) {
    error_log($e->getMessage());
    $contacts = [];
    $totalContacts = 0;
    $dbError = "Unable to load contact records.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | Elite Escape</title>
    <link rel="stylesheet" href="admin.css">
</head>

<body>

<div class="admin-layout">

    <!-- SIDEBAR -->
    <aside class="sidebar">

        <div class="brand">
            <h2>ELITE ESCAPE</h2>
            <p>HOTEL & RESTAURANT</p>
        </div>

        <div class="sidebar-heading">MAIN MENU</div>

        <nav>

            <a href="dashboard.php" class="active">
                <span>▦</span> Dashboard
            </a>

            <a href="contacts.php">
                <span>▤</span> Contact Records
            </a>

            <a href="bookings.php">
                <span>▣</span> Bookings
            </a>

            <a href="menu.php">
                <span>🍽</span> Menu Management
            </a>

            <!-- DIRECT WEBSITE LINK -->
            <a href="http://localhost:3000/" target="_blank" rel="noopener noreferrer">
                <span>🌐</span> Visit Website
            </a>

        </nav>

        <div class="sidebar-bottom">
            <a href="logout.php" class="logout-link">
                <span>↪</span> Logout
            </a>
        </div>

    </aside>


    <!-- MAIN CONTENT -->
    <main class="main-content">

        <!-- TOPBAR -->
        <header class="topbar">

            <div>
                <h1>Dashboard</h1>
                <p>Welcome to Elite Escape Admin Panel</p>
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


        <?php if ($dbError): ?>
            <div class="error-message">
                <?= htmlspecialchars($dbError) ?>
            </div>
        <?php endif; ?>


        <!-- STATISTICS -->
        <section class="stats">

            <div class="stat-card">
                <div class="stat-info">
                    <p>Total Contact Records</p>
                    <h2><?= (int)$totalContacts ?></h2>
                    <small>All customer enquiries</small>
                </div>
                <div class="stat-icon gold">▤</div>
            </div>

            <div class="stat-card">
                <div class="stat-info">
                    <p>Admin Account</p>
                    <h2>Active</h2>
                    <small>Login session verified</small>
                </div>
                <div class="stat-icon green">✓</div>
            </div>

            <div class="stat-card">
                <div class="stat-info">
                    <p>Menu Management</p>
                    <h2>Available</h2>
                    <small>Manage food items and prices</small>
                </div>
                <div class="stat-icon gold">🍽</div>
            </div>

        </section>


        <!-- CONTACT TABLE -->
        <section class="table-card">

            <div class="table-header">
                <div>
                    <h2>Recent Customer Enquiries</h2>
                    <p>Manage contact form submissions</p>
                </div>

                <input
                    type="text"
                    id="search"
                    placeholder="Search customer..."
                >
            </div>

            <div class="table-scroll">

                <table id="contactTable">

                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Customer Name</th>
                            <th>Mobile Number</th>
                            <th>Email</th>
                            <th>Check In</th>
                            <th>Check Out</th>
                            <th>Room Type</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (!empty($contacts)): ?>

                        <?php foreach ($contacts as $row): ?>

                            <tr>
                                <td><?= (int)$row["id"] ?></td>
                                <td><?= htmlspecialchars($row["Full_Name"] ?? "") ?></td>
                                <td><?= htmlspecialchars($row["Mobile_No"] ?? "") ?></td>
                                <td><?= htmlspecialchars($row["Email_Address"] ?? "") ?></td>
                                <td><?= htmlspecialchars($row["Check_In"] ?? "") ?></td>
                                <td><?= htmlspecialchars($row["Check_Out"] ?? "") ?></td>
                                <td><?= htmlspecialchars($row["Room_Type"] ?? "") ?></td>

                                <td class="actions">
                                    <a href="view.php?id=<?= (int)$row["id"] ?>" class="view-btn">
                                        View
                                    </a>

                                    <a
                                        href="delete.php?id=<?= (int)$row["id"] ?>"
                                        class="delete-btn"
                                        onclick="return confirm('Delete this record?')"
                                    >
                                        Delete
                                    </a>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="8" class="empty">
                                No customer contact records found.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>
                </table>

            </div>
        </section>


        <!-- FOOTER -->
        <footer class="dashboard-footer">
            © <?= date("Y") ?> Elite Escape Hotel & Restaurant. All Rights Reserved.
        </footer>

    </main>

</div>


<!-- SEARCH -->
<script>
const searchInput = document.getElementById("search");

searchInput.addEventListener("input", function () {

    const searchValue = this.value.toLowerCase();

    document.querySelectorAll("#contactTable tbody tr").forEach(row => {
        row.style.display = row.innerText.toLowerCase().includes(searchValue)
            ? ""
            : "none";
    });

});
</script>

</body>
</html>
