
<?php
session_start();

if (empty($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit;
}

require_once "../db.php";

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    exit("Invalid enquiry ID.");
}

$stmt = $conn->prepare("SELECT * FROM contact WHERE id = :id");
$stmt->execute([":id" => $id]);
$row = $stmt->fetch();

if (!$row) {
    exit("Enquiry not found.");
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Enquiry Details</title>
    <link rel="stylesheet" href="admin.css">
</head>
<body>

<div class="main-content details-page">
    <div class="table-card">
        <h1>Customer Enquiry Details</h1>

        <?php
        $fields = [
            "id" => "Enquiry ID",
            "Full_Name" => "Full Name",
            "Mobile_No" => "Phone Number",
            "Email_Address" => "Email Address",
            "Check_In" => "Check In",
            "Check_Out" => "Check Out",
            "Room_Type" => "Room Type",
            "Guests" => "Guests",
            "No_Rooms" => "Number of Rooms",
            "Request" => "Additional Message"
        ];

        foreach ($fields as $key => $label):
        ?>
            <div class="detail-row">
                <strong><?= htmlspecialchars($label) ?></strong>
                <span><?= htmlspecialchars((string)($row[$key] ?? "")) ?></span>
            </div>
        <?php endforeach; ?>

        <a class="view-btn"
           target="_blank"
           rel="noopener"
           href="https://wa.me/<?= htmlspecialchars($row["Mobile_No"], ENT_QUOTES, "UTF-8") ?>">
            Contact on WhatsApp
        </a>

        <a class="back-btn" href="dashboard.php">Back to Dashboard</a>
    </div>
</div>

</body>
</html>
