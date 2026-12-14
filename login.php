<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'api/db_connect.php';

if (!empty($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header("Location: admin.php");
    exit;
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($username === "" || $password === "") {
        $error = "Please enter both username and password.";
    } else {
        $stmt = $conn->prepare("SELECT id, username, password FROM admin_user WHERE username = ? LIMIT 1");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($row = $result->fetch_assoc()) {
            if (password_verify($password, $row['password']) || $password === $row['password']) {
                session_regenerate_id(true);
                $_SESSION['admin_logged_in'] = true;
                $_SESSION['admin_user'] = $row['username'];
                header("Location: admin.php");
                exit;
            } else {
                $error = "Incorrect password.";
            }
        } else {
            $error = "Admin account not found.";
        }

        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login | Elite Escape</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Segoe UI', sans-serif;
        }

        body {
            background: #fcf9f2;
            color: #2c1e16;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .card {
            width: 100%;
            max-width: 390px;
            background: #ffffff;
            border: 1px solid #e5dac6;
            border-radius: 14px;
            padding: 32px;
            box-shadow: 0 8px 24px rgba(44, 30, 22, 0.08);
        }

        h2 {
            text-align: center;
            margin-bottom: 6px;
            letter-spacing: 0.5px;
        }

        p {
            text-align: center;
            font-size: 13px;
            color: #7a6a58;
            margin-bottom: 22px;
        }

        label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 6px;
        }

        input {
            width: 100%;
            padding: 11px;
            border: 1px solid #d5c7b2;
            border-radius: 8px;
            margin-bottom: 16px;
            background: #fcf9f2;
            color: #2c1e16;
            font-size: 14px;
        }

        input:focus {
            outline: none;
            border-color: #c59d5f;
        }

        button {
            width: 100%;
            padding: 12px;
            background: #2c1e16;
            color: #f5ebd9;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            transition: background 0.2s ease, color 0.2s ease;
        }

        button:hover {
            background: #c59d5f;
            color: #2c1e16;
        }

        .err {
            background: #fdecea;
            color: #b71c1c;
            padding: 10px;
            border-radius: 8px;
            font-size: 13px;
            margin-bottom: 14px;
            text-align: center;
        }

        .link {
            display: block;
            text-align: center;
            margin-top: 16px;
            font-size: 13px;
            color: #7a6a58;
            text-decoration: none;
        }

        .link:hover {
            color: #2c1e16;
        }
    </style>
</head>
<body>
    <div class="card">
        <h2>ELITE ESCAPE</h2>
        <p>Solo Admin Login</p>

        <?php if ($error !== ""): ?>
            <div class="err"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="login.php" autocomplete="off">
            <label for="username">Username</label>
            <input id="username" type="text" name="username" placeholder="admin" required>

            <label for="password">Password</label>
            <input id="password" type="password" name="password" placeholder="admin123" required>

            <button type="submit">Login</button>
        </form>

        <a class="link" href="index.php">← Back to Website</a>
    </div>
</body>
</html>