
<?php

require_once __DIR__ . "/../db.php";

$message = "";
$type = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($username === "" || strlen($password) < 8) {

        $message = "Username and minimum 8 character password required.";
        $type = "error";

    } else {

        try {

            // Check existing username
            $check = $conn->prepare(
                "SELECT id FROM admin_users WHERE username = ? LIMIT 1"
            );

            $check->execute([$username]);

            if ($check->fetch()) {

                $message = "Username already exists.";
                $type = "error";

            } else {

                // Secure password hash
                $hash = password_hash($password, PASSWORD_DEFAULT);

                // Save admin record
                $insert = $conn->prepare(
                    "INSERT INTO admin_users (username, password)
                     VALUES (?, ?)"
                );

                $insert->execute([$username, $hash]);

                $message = "Admin account saved successfully!";
                $type = "success";
            }

        } catch (PDOException $e) {

            error_log($e->getMessage());

            $message = "Database error: " . $e->getMessage();
            $type = "error";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Admin - Elite Escape</title>

    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
            background: #30291c;
            font-family: Arial, sans-serif;
        }

        .card {
            width: 100%;
            max-width: 450px;
            padding: 35px;
            background: white;
            border-radius: 15px;
        }

        h1 { color: #b18b32; }

        label {
            display: block;
            margin: 18px 0 8px;
        }

        input {
            width: 100%;
            padding: 14px;
            border: 1px solid #ddd;
            border-radius: 6px;
        }

        button {
            width: 100%;
            padding: 14px;
            margin-top: 25px;
            background: #b18b32;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: bold;
        }

        .message {
            padding: 12px;
            margin: 15px 0;
            border-radius: 6px;
            overflow-wrap: anywhere;
        }

        .success {
            background: #e2f5e8;
            color: #176b32;
        }

        .error {
            background: #fde8e8;
            color: #a32222;
        }
    </style>
</head>

<body>

<div class="card">

    <h1>Elite Escape</h1>
    <p>CREATE ADMIN ACCOUNT</p>

    <?php if ($message !== ""): ?>
        <div class="message <?= htmlspecialchars($type) ?>">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <label>Admin Username</label>

        <input
            type="text"
            name="username"
            placeholder="Enter username"
            maxlength="100"
            required
        >

        <label>Admin Password</label>

        <input
            type="password"
            name="password"
            placeholder="Minimum 8 characters"
            minlength="8"
            required
        >

        <button type="submit">Create Admin</button>

    </form>

</div>

</body>
</html>
