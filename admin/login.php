
<?php

session_start();

require_once __DIR__ . "/../db.php";

// Already logged in
if (isset($_SESSION["admin_id"])) {
    header("Location: dashboard.php");
    exit;
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($username === "" || $password === "") {

        $error = "Please enter username and password.";

    } else {

        try {

            $stmt = $conn->prepare("
                SELECT id, username, password
                FROM admin_users
                WHERE username = :username
                LIMIT 1
            ");

            $stmt->execute([
                ":username" => $username
            ]);

            $admin = $stmt->fetch();

            if (
                $admin &&
                password_verify($password, $admin["password"])
            ) {

                session_regenerate_id(true);

                $_SESSION["admin_id"] = $admin["id"];
                $_SESSION["admin_username"] = $admin["username"];

                header("Location: dashboard.php");
                exit;

            } else {

                $error = "Invalid username or password.";

            }

        } catch (PDOException $e) {

            error_log($e->getMessage());

            $error = "Login database error. Please try again.";

        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Login - Elite Escape</title>

    <style>

        * {
            box-sizing: border-box;
        }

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

        .login-card {
            width: 100%;
            max-width: 500px;
            padding: 45px;
            background: white;
            border-radius: 16px;
        }

        h1 {
            margin: 0;
            color: #b18b32;
            font-size: 38px;
        }

        .subtitle {
            margin: 10px 0 30px;
            font-size: 19px;
            color: #222;
        }

        .error {
            color: #a32222;
            background: #fde8e8;
            padding: 12px;
            margin-bottom: 18px;
            border-radius: 6px;
        }

        label {
            display: block;
            margin: 18px 0 8px;
            font-size: 17px;
        }

        input {
            width: 100%;
            padding: 15px;
            border: 1px solid #ddd;
            border-radius: 7px;
            font-size: 16px;
        }

        button {
            width: 100%;
            padding: 16px;
            margin-top: 28px;
            background: #b18b32;
            color: white;
            border: none;
            border-radius: 7px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
        }

        button:hover {
            background: #927024;
        }

    </style>

</head>

<body>

<div class="login-card">

    <h1>Elite Escape</h1>

    <p class="subtitle">ADMIN PORTAL</p>

    <?php if ($error !== ""): ?>

        <div class="error">
            <?= htmlspecialchars($error) ?>
        </div>

    <?php endif; ?>

    <form method="POST">

        <label>Username</label>

        <input
            type="text"
            name="username"
            placeholder="Enter username"
            autocomplete="username"
            required
        >

        <label>Password</label>

        <input
            type="password"
            name="password"
            placeholder="Enter password"
            autocomplete="current-password"
            required
        >

        <button type="submit">
            Login to Dashboard
        </button>

    </form>

</div>

</body>
</html>
