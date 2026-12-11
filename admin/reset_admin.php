
<?php

require_once __DIR__ . "/../db.php";

$message = "";
$messageType = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $username = trim($_POST["username"] ?? "");
    $newPassword = $_POST["password"] ?? "";

    if ($username === "" || strlen($newPassword) < 8) {

        $message = "Username required. Password must be at least 8 characters.";
        $messageType = "error";

    } else {

        try {

            // Check admin username
            $check = $conn->prepare(
                "SELECT id FROM admin_users
                 WHERE username = :username LIMIT 1"
            );

            $check->execute([
                ":username" => $username
            ]);

            $admin = $check->fetch();

            if (!$admin) {

                $message = "Admin username not found. Create an admin account first.";
                $messageType = "error";

            } else {

                // Generate new secure password hash
                $hash = password_hash($newPassword, PASSWORD_DEFAULT);

                // Update password
                $update = $conn->prepare(
                    "UPDATE admin_users
                     SET password = :password
                     WHERE username = :username"
                );

                $update->execute([
                    ":password" => $hash,
                    ":username" => $username
                ]);

                $message = "Password updated successfully!";
                $messageType = "success";
            }

        } catch (PDOException $e) {

            error_log($e->getMessage());

            $message = "Database error. Check your database settings.";
            $messageType = "error";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Reset Admin Password - Elite Escape</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            margin: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
            background: #30291c;
            font-family: Arial, sans-serif;
        }

        .reset-card {
            width: 100%;
            max-width: 450px;
            padding: 35px;
            background: white;
            border-radius: 15px;
        }

        h1 {
            color: #b18b32;
            margin-bottom: 8px;
        }

        p {
            color: #555;
        }

        label {
            display: block;
            margin: 20px 0 8px;
        }

        input {
            width: 100%;
            padding: 14px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 15px;
        }

        button {
            width: 100%;
            padding: 15px;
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
            margin-top: 15px;
            border-radius: 6px;
        }

        .success {
            color: #176b32;
            background: #e2f5e8;
        }

        .error {
            color: #a32222;
            background: #fde8e8;
        }
    </style>
</head>

<body>

    <div class="reset-card">

        <h1>Elite Escape</h1>
        <p>Reset Admin Password</p>

        <?php if ($message !== ""): ?>
            <div class="message <?= htmlspecialchars($messageType) ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <label>Admin Username</label>

            <input
                type="text"
                name="username"
                placeholder="Enter existing username"
                required
            >

            <label>New Password</label>

            <input
                type="password"
                name="password"
                placeholder="Enter new password"
                minlength="8"
                required
            >

            <button type="submit">
                Update Admin Password
            </button>

        </form>

    </div>

</body>
</html>
