
<?php
session_start();
require_once __DIR__ . "/../db.php";

if (empty($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit;
}

$_SESSION["menu_csrf"] = $_SESSION["menu_csrf"] ?? bin2hex(random_bytes(32));

$id = isset($_GET["id"]) ? (int)$_GET["id"] : 0;
$isEdit = $id > 0;

$item = [
    "item_name" => "",
    "category" => "",
    "price" => "",
    "old_price" => "",
    "tag" => "",
    "image" => ""
];

$error = "";

if ($isEdit) {
    $stmt = $conn->prepare("SELECT * FROM menu_items WHERE id = ?");
    $stmt->execute([$id]);
    $found = $stmt->fetch();

    if (!$found) {
        die("Menu item not found.");
    }

    $item = $found;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!hash_equals($_SESSION["menu_csrf"], $_POST["csrf_token"] ?? "")) {
        die("Invalid request. Please refresh the page.");
    }

    $itemName = trim($_POST["item_name"] ?? "");
    $category = trim($_POST["category"] ?? "");
    $price = $_POST["price"] ?? "";
    $oldPrice = $_POST["old_price"] ?? "";
    $tag = trim($_POST["tag"] ?? "");
    $image = $item["image"] ?? "";

    if ($itemName === "" || $category === "" || !is_numeric($price) || (float)$price < 0) {
        $error = "Please enter a valid item name, category and price.";
    } elseif ($oldPrice !== "" && (!is_numeric($oldPrice) || (float)$oldPrice < 0)) {
        $error = "Please enter a valid old price.";
    } else {

        if (!empty($_FILES["image"]["name"])) {

            if ($_FILES["image"]["error"] !== UPLOAD_ERR_OK) {
                $error = "Image upload failed.";
            } else {
                $allowed = [
                    "image/jpeg" => "jpg",
                    "image/png" => "png",
                    "image/webp" => "webp"
                ];

                $mime = mime_content_type($_FILES["image"]["tmp_name"]);

                if (!isset($allowed[$mime])) {
                    $error = "Only JPG, PNG and WEBP images are allowed.";
                } elseif ($_FILES["image"]["size"] > 3 * 1024 * 1024) {
                    $error = "Image size must be 3 MB or less.";
                } else {
                    $uploadDir = __DIR__ . "/uploads/menu/";

                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0755, true);
                    }

                    $fileName = bin2hex(random_bytes(12)) . "." . $allowed[$mime];
                    $destination = $uploadDir . $fileName;

                    if (move_uploaded_file($_FILES["image"]["tmp_name"], $destination)) {
                        $image = "uploads/menu/" . $fileName;
                    } else {
                        $error = "Could not save the uploaded image.";
                    }
                }
            }
        }

        if ($error === "") {
            try {
                if ($isEdit) {
                    $stmt = $conn->prepare("
                        UPDATE menu_items
                        SET item_name = ?, category = ?, price = ?,
                            old_price = ?, tag = ?, image = ?
                        WHERE id = ?
                    ");

                    $stmt->execute([
                        $itemName,
                        $category,
                        $price,
                        $oldPrice === "" ? null : $oldPrice,
                        $tag === "" ? null : $tag,
                        $image,
                        $id
                    ]);
                } else {
                    $stmt = $conn->prepare("
                        INSERT INTO menu_items
                        (item_name, category, price, old_price, tag, image)
                        VALUES (?, ?, ?, ?, ?, ?)
                    ");

                    $stmt->execute([
                        $itemName,
                        $category,
                        $price,
                        $oldPrice === "" ? null : $oldPrice,
                        $tag === "" ? null : $tag,
                        $image
                    ]);
                }

                header("Location: menu.php");
                exit;

            } catch (PDOException $e) {
                error_log($e->getMessage());
                $error = "Unable to save menu item.";
            }
        }
    }

    $item["item_name"] = $itemName;
    $item["category"] = $category;
    $item["price"] = $price;
    $item["old_price"] = $oldPrice;
    $item["tag"] = $tag;
    $item["image"] = $image;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $isEdit ? "Edit" : "Add" ?> Menu Item | Elite Escape</title>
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
            <a href="bookings.php"><span>▣</span> Bookings</a>
            <a href="menu.php" class="active"><span>☷</span> Menu Management</a>
        </nav>

        <div class="sidebar-bottom">
            <a href="logout.php" class="logout-link"><span>↪</span> Logout</a>
        </div>
    </aside>

    <main class="main-content">

        <header class="topbar">
            <div>
                <h1><?= $isEdit ? "Edit Menu Item" : "Add Menu Item" ?></h1>
                <p>Enter your restaurant dish details</p>
            </div>
        </header>

        <?php if ($error): ?>
            <div class="error-message"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <section class="table-card menu-form-card">

            <form method="POST" enctype="multipart/form-data">

                <input type="hidden" name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION["menu_csrf"]) ?>">

                <label>Item Name</label>
                <input type="text" name="item_name" required
                    value="<?= htmlspecialchars($item["item_name"]) ?>"
                    placeholder="Example: Paneer Tikka">

                <label>Category</label>
                <input type="text" name="category" required
                    list="menu-categories"
                    value="<?= htmlspecialchars($item["category"]) ?>"
                    placeholder="Example: Tandoori Khajana">

                <datalist id="menu-categories">
                    <option value="Tandoori Khajana">
                    <option value="Royal Indian Mains">
                    <option value="Artisan Pasta & Grill">
                    <option value="Oriental Wok & Starters">
                    <option value="Desserts">
                    <option value="Beverages">
                </datalist>

                <div class="menu-form-grid">
                    <div>
                        <label>Price (₹)</label>
                        <input type="number" name="price" min="0" step="0.01"
                            required value="<?= htmlspecialchars((string)$item["price"]) ?>">
                    </div>

                    <div>
                        <label>Old Price (₹) - Optional</label>
                        <input type="number" name="old_price" min="0" step="0.01"
                            value="<?= htmlspecialchars((string)($item["old_price"] ?? "")) ?>">
                    </div>
                </div>

                <label>Tag (Optional)</label>
                <select name="tag">
                    <option value="">No Tag</option>
                    <?php foreach (["Popular", "Latest", "Recommended", "Chef Special", "Bestseller"] as $tag): ?>
                        <option value="<?= htmlspecialchars($tag) ?>"
                            <?= ($item["tag"] ?? "") === $tag ? "selected" : "" ?>>
                            <?= htmlspecialchars($tag) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <label>Menu Item Image</label>
                <input type="file" name="image" accept=".jpg,.jpeg,.png,.webp">

                <?php if (!empty($item["image"])): ?>
                    <p class="current-image-label">Current image:</p>
                    <img class="form-menu-image"
                        src="<?= htmlspecialchars($item["image"]) ?>"
                        alt="Current menu item">
                <?php endif; ?>

                <div class="form-actions">
                    <button type="submit" class="add-menu-btn">
                        <?= $isEdit ? "Update Menu Item" : "Save Menu Item" ?>
                    </button>

                    <a href="menu.php" class="cancel-menu-btn">Cancel</a>
                </div>

            </form>

        </section>

    </main>
</div>

</body>
</html>
