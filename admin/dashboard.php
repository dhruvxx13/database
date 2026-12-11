
<?php

session_start();

require_once __DIR__ . "/../db.php";

// Protect dashboard
if (empty($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit;
}

// Count contact records
$stmt = $conn->query("SELECT COUNT(*) FROM contact");
$totalContacts = $stmt->fetchColumn();

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard - Elite Escape</title>

    <style>
        body {
            margin: 0;
            background: #f4efe6;
            font-family: Arial, sans-serif;
        }

        header {
            padding: 22px 5%;
            background: #30291c;
            color: white;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }

        h1 {
            margin: 0;
            color: #d1a83c;
        }

        main {
            padding: 40px 5%;
        }

        .card {
            max-width: 350px;
            padding: 25px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 15px #00000012;
        }

        .number {
            font-size: 36px;
            color: #b18b32;
            font-weight: bold;
        }

        a {
            display: inline-block;
            padding: 12px 18px;
            margin-top: 15px;
            background: #b18b32;
            color: white;
            text-decoration: none;
            border-radius: 6px;
        }
    </style>
</head>

<body>

<header>
    <h1>Elite Escape Admin</h1>

    <div>
        Welcome, <?= htmlspecialchars($_SESSION["admin_username"]) ?>

        <a href="logout.php">Logout</a>
    </div>
</header>

<main>

    <h2>Dashboard</h2>

    <div class="card">

        <h3>Total Contact Records</h3>

        <div class="number">
            <?= (int)$totalContacts ?>
        </div>

        <a href="contacts.php">View Contact Records</a>

    </div>

</main>

</body>
</html>
