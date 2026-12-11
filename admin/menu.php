
<?php
session_start();

require_once __DIR__ . "/../db.php";

// Admin Login Check
if (!isset($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit;
}

// CSRF Token
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

$message = "";
$error = "";

// Handle POST Actions
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        die("Invalid request. Please refresh the page.");
    }

    $action = $_POST["action"] ?? "";

    try {

        // ADD CATEGORY
        if ($action === "add_category") {

            $name = trim($_POST["category_name"] ?? "");
            $image = trim($_POST["category_image"] ?? "");

            if ($name === "") {
                throw new Exception("Category name is required.");
            }

            $stmt = $conn->prepare(
                "INSERT INTO menu_categories
                (category_name, category_image)
                VALUES (?, ?)"
            );

            $stmt->execute([$name, $image ?: null]);

            $message = "Category added successfully.";
        }

        // ADD ITEM
        elseif ($action === "add_item") {

            $category_id = (int)($_POST["category_id"] ?? 0);
            $item_name = trim($_POST["item_name"] ?? "");
            $price = $_POST["price"] ?? "";

            if ($category_id <= 0 || $item_name === "" ||
                !is_numeric($price) || $price < 0) {
                throw new Exception("Please enter valid item details.");
            }

            $check = $conn->prepare(
                "SELECT id FROM menu_categories
                 WHERE id = ? AND is_active = 1"
            );
            $check->execute([$category_id]);

            if (!$check->fetch()) {
                throw new Exception("Please select a valid category.");
            }

            $stmt = $conn->prepare(
                "INSERT INTO menu_items
                (category_id, item_name, price)
                VALUES (?, ?, ?)"
            );

            $stmt->execute([$category_id, $item_name, $price]);

            $message = "Menu item added successfully.";
        }

        // EDIT ITEM
        elseif ($action === "edit_item") {

            $id = (int)($_POST["id"] ?? 0);
            $category_id = (int)($_POST["category_id"] ?? 0);
            $item_name = trim($_POST["item_name"] ?? "");
            $price = $_POST["price"] ?? "";

            if ($id <= 0 || $category_id <= 0 ||
                $item_name === "" || !is_numeric($price) || $price < 0) {
                throw new Exception("Please enter valid details.");
            }

            $stmt = $conn->prepare(
                "UPDATE menu_items
                 SET category_id = ?, item_name = ?, price = ?
                 WHERE id = ?"
            );

            $stmt->execute([
                $category_id,
                $item_name,
                $price,
                $id
            ]);

            $message = "Menu item updated successfully.";
        }

        // DELETE ITEM
        elseif ($action === "delete_item") {

            $id = (int)($_POST["id"] ?? 0);

            if ($id <= 0) {
                throw new Exception("Invalid item ID.");
            }

            $stmt = $conn->prepare(
                "DELETE FROM menu_items WHERE id = ?"
            );

            $stmt->execute([$id]);

            $message = "Menu item deleted successfully.";
        }

    } catch (Exception $ex) {
        $error = $ex->getMessage();
    }
}

// Fetch Categories
$categories = $conn->query(
    "SELECT * FROM menu_categories
     WHERE is_active = 1
     ORDER BY sort_order ASC, category_name ASC"
)->fetchAll();

// Edit Item Details
$editItem = null;

if (isset($_GET["edit"])) {

    $editId = (int)$_GET["edit"];

    $stmt = $conn->prepare(
        "SELECT * FROM menu_items WHERE id = ?"
    );

    $stmt->execute([$editId]);
    $editItem = $stmt->fetch();
}

// Category Filter
$filter = (int)($_GET["category"] ?? 0);

$sql = "
    SELECT
        mi.*,
        mc.category_name
    FROM menu_items mi
    INNER JOIN menu_categories mc
        ON mi.category_id = mc.id
";

if ($filter > 0) {
    $sql .= " WHERE mi.category_id = ?";
}

$sql .= " ORDER BY mc.sort_order ASC, mi.sort_order ASC, mi.id DESC";

$stmt = $conn->prepare($sql);

if ($filter > 0) {
    $stmt->execute([$filter]);
} else {
    $stmt->execute();
}

$items = $stmt->fetchAll();

$totalItems = $conn->query(
    "SELECT COUNT(*) FROM menu_items"
)->fetchColumn();

$totalCategories = $conn->query(
    "SELECT COUNT(*) FROM menu_categories"
)->fetchColumn();

?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Menu Management | Elite Escape</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #f5f3ee;
    color: #292929;
}

.container {
    max-width: 1250px;
    margin: auto;
    padding: 30px 20px;
}

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    margin-bottom: 25px;
}

.header h1 {
    color: #72502d;
    font-size: 28px;
}

.back-btn {
    text-decoration: none;
    background: #72502d;
    color: white;
    padding: 11px 18px;
    border-radius: 6px;
}

.stats {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 18px;
    margin-bottom: 25px;
}

.stat-card {
    background: white;
    padding: 22px;
    border-radius: 10px;
    box-shadow: 0 3px 12px #0000000c;
}

.stat-card h2 {
    color: #72502d;
    font-size: 28px;
    margin-top: 10px;
}

.panel {
    background: white;
    padding: 24px;
    border-radius: 10px;
    margin-bottom: 25px;
    box-shadow: 0 3px 12px #0000000c;
}

.panel h2 {
    color: #72502d;
    margin-bottom: 18px;
    font-size: 21px;
}

.forms-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 20px;
}

label {
    display: block;
    font-weight: 600;
    margin-bottom: 7px;
}

input, select {
    width: 100%;
    padding: 12px;
    border: 1px solid #ddd;
    border-radius: 6px;
    margin-bottom: 15px;
    font-size: 15px;
}

.btn {
    border: none;
    padding: 11px 17px;
    border-radius: 6px;
    cursor: pointer;
    font-size: 14px;
    font-weight: 600;
    text-decoration: none;
    display: inline-block;
}

.add-btn {
    background: #72502d;
    color: white;
}

.edit-btn {
    background: #e8a83e;
    color: #222;
}

.delete-btn {
    background: #c83d3d;
    color: white;
}

.cancel-btn {
    background: #777;
    color: white;
}

.message {
    background: #e2f5e8;
    color: #176b35;
    padding: 13px;
    border-radius: 6px;
    margin-bottom: 20px;
}

.error {
    background: #ffe7e7;
    color: #b00020;
    padding: 13px;
    border-radius: 6px;
    margin-bottom: 20px;
}

.filter {
    max-width: 300px;
}

.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 650px;
}

th, td {
    padding: 14px 12px;
    border-bottom: 1px solid #eee;
    text-align: left;
}

th {
    background: #72502d;
    color: white;
}

tr:hover {
    background: #faf8f3;
}

.actions {
    display: flex;
    gap: 7px;
}

@media(max-width: 700px) {
    .forms-grid {
        grid-template-columns: 1fr;
    }

    .stats {
        grid-template-columns: 1fr 1fr;
    }

    .container {
        padding: 18px 12px;
    }

    .panel {
        padding: 16px;
    }
}
</style>
</head>

<body>

<div class="container">

    <div class="header">
        <div>
            <h1>Menu Management</h1>
            <p>Elite Escape Hotel & Restaurant</p>
        </div>

        <a href="dashboard.php" class="back-btn">
            ← Dashboard
        </a>
    </div>

    <?php if ($message): ?>
        <div class="message"><?= e($message) ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="error"><?= e($error) ?></div>
    <?php endif; ?>

    <div class="stats">
        <div class="stat-card">
            Total Categories
            <h2><?= (int)$totalCategories ?></h2>
        </div>

        <div class="stat-card">
            Total Food Items
            <h2><?= (int)$totalItems ?></h2>
        </div>
    </div>

    <!-- ADD CATEGORY -->

    <div class="panel">
        <h2>Add New Category</h2>

        <form method="POST">
            <input type="hidden" name="csrf_token"
                   value="<?= e($_SESSION["csrf_token"]) ?>">

            <input type="hidden" name="action"
                   value="add_category">

            <div class="forms-grid">
                <div>
                    <label>Category Name</label>
                    <input type="text" name="category_name"
                           placeholder="Example: Pizza" required>
                </div>

                <div>
                    <label>Category Image URL</label>
                    <input type="url" name="category_image"
                           placeholder="https://example.com/image.jpg">
                </div>
            </div>

            <button class="btn add-btn">Add Category</button>
        </form>
    </div>

    <!-- ADD / EDIT ITEM -->

    <div class="panel">

        <h2>
            <?= $editItem ? "Edit Menu Item" : "Add New Food Item" ?>
        </h2>

        <form method="POST">

            <input type="hidden" name="csrf_token"
                   value="<?= e($_SESSION["csrf_token"]) ?>">

            <input type="hidden" name="action"
                   value="<?= $editItem ? "edit_item" : "add_item" ?>">

            <?php if ($editItem): ?>
                <input type="hidden" name="id"
                       value="<?= (int)$editItem["id"] ?>">
            <?php endif; ?>

            <div class="forms-grid">

                <div>
                    <label>Food Item Name</label>

                    <input type="text" name="item_name"
                           value="<?= e($editItem["item_name"] ?? "") ?>"
                           placeholder="Example: Cheese Pizza" required>
                </div>

                <div>
                    <label>Select Category</label>

                    <select name="category_id" required>
                        <option value="">Select Category</option>

                        <?php foreach ($categories as $category): ?>
                            <option
                                value="<?= (int)$category["id"] ?>"
                                <?= (
                                    (int)($editItem["category_id"] ?? 0)
                                    === (int)$category["id"]
                                ) ? "selected" : "" ?>
                            >
                                <?= e($category["category_name"]) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

            </div>

            <label>Food Price (₹)</label>

            <input type="number" name="price"
                   min="0" step="0.01"
                   value="<?= e($editItem["price"] ?? "") ?>"
                   placeholder="Example: 180" required>

            <button type="submit" class="btn add-btn">
                <?= $editItem ? "Update Item" : "Add Food Item" ?>
            </button>

            <?php if ($editItem): ?>
                <a href="menu.php" class="btn cancel-btn">
                    Cancel
                </a>
            <?php endif; ?>

        </form>
    </div>

    <!-- MENU ITEMS LIST -->

    <div class="panel">

        <h2>All Menu Items</h2>

        <form method="GET" class="filter">

            <label>Filter By Category</label>

            <select name="category" onchange="this.form.submit()">

                <option value="0">All Categories</option>

                <?php foreach ($categories as $category): ?>

                    <option
                        value="<?= (int)$category["id"] ?>"
                        <?= $filter === (int)$category["id"]
                            ? "selected" : "" ?>
                    >
                        <?= e($category["category_name"]) ?>
                    </option>

                <?php endforeach; ?>

            </select>

        </form>

        <div class="table-wrap">

            <table>

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Food Item</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (count($items) > 0): ?>

                    <?php foreach ($items as $item): ?>

                        <tr>
                            <td><?= (int)$item["id"] ?></td>

                            <td><?= e($item["item_name"]) ?></td>

                            <td><?= e($item["category_name"]) ?></td>

                            <td>₹<?= number_format((float)$item["price"], 2) ?></td>

                            <td>
                                <div class="actions">

                                    <a
                                        class="btn edit-btn"
                                        href="menu.php?edit=<?= (int)$item["id"] ?>"
                                    >
                                        Edit
                                    </a>

                                    <form method="POST"
                                          onsubmit="return confirm('Are you sure you want to delete this item?');">

                                        <input type="hidden" name="csrf_token"
                                               value="<?= e($_SESSION["csrf_token"]) ?>">

                                        <input type="hidden" name="action"
                                               value="delete_item">

                                        <input type="hidden" name="id"
                                               value="<?= (int)$item["id"] ?>">

                                        <button class="btn delete-btn"
                                                type="submit">
                                            Delete
                                        </button>

                                    </form>

                                </div>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="5">No menu items found.</td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

</body>
</html>
