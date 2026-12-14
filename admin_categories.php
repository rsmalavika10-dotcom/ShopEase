
<?php
session_start();

if (!isset($_SESSION["admin_id"])) {
    header("Location: admin_login.php");
    exit;
}

$conn = new mysqli("localhost", "root", "", "shopease");

if ($conn->connect_error) {
    die("Database connection failed.");
}

$conn->set_charset("utf8mb4");

$message = "";
$messageType = "success";

// Add category
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add_category"])) {
    $name = trim($_POST["name"]);

    if ($name === "") {
        $message = "Category name is required.";
        $messageType = "error";
    } else {
        $stmt = $conn->prepare("INSERT INTO categories (name) VALUES (?)");
        $stmt->bind_param("s", $name);

        if ($stmt->execute()) {
            $message = "Category added successfully.";
        } else {
            $message = "Category already exists or could not be added.";
            $messageType = "error";
        }

        $stmt->close();
    }
}

// Update category
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["update_category"])) {
    $id = (int)$_POST["category_id"];
    $name = trim($_POST["name"]);

    if ($id <= 0 || $name === "") {
        $message = "Invalid category details.";
        $messageType = "error";
    } else {
        $stmt = $conn->prepare("UPDATE categories SET name = ? WHERE id = ?");
        $stmt->bind_param("si", $name, $id);

        if ($stmt->execute() && $stmt->affected_rows >= 0) {
            $message = "Category updated successfully.";
        } else {
            $message = "Unable to update category.";
            $messageType = "error";
        }

        $stmt->close();
    }
}

// Delete category
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_category"])) {
    $id = (int)$_POST["category_id"];

    if ($id > 0) {
        $stmt = $conn->prepare("DELETE FROM categories WHERE id = ?");
        $stmt->bind_param("i", $id);

        if ($stmt->execute()) {
            $message = "Category deleted successfully.";
        } else {
            $message = "Unable to delete category.";
            $messageType = "error";
        }

        $stmt->close();
    }
}

// Fetch categories
$categories = $conn->query("
    SELECT id, name, created_at
    FROM categories
    ORDER BY id DESC
");

$editCategory = null;

if (isset($_GET["edit"])) {
    $editId = (int)$_GET["edit"];

    $stmt = $conn->prepare("SELECT id, name FROM categories WHERE id = ?");
    $stmt->bind_param("i", $editId);
    $stmt->execute();

    $result = $stmt->get_result();
    $editCategory = $result->fetch_assoc();

    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Manage Categories - ShopEase</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f4f6f9;
    color: #222;
}

header {
    background: #172337;
    color: white;
    padding: 20px;
}

header h2 {
    margin-top: 0;
}

nav {
    display: flex;
    flex-wrap: wrap;
    gap: 15px;
}

nav a {
    color: white;
    text-decoration: none;
}

nav a:hover {
    color: #ffc107;
}

.container {
    max-width: 1000px;
    margin: auto;
    padding: 25px;
}

.card {
    background: white;
    padding: 25px;
    border-radius: 10px;
    margin-bottom: 25px;
    box-shadow: 0 3px 12px #00000010;
}

input {
    width: 100%;
    padding: 12px;
    margin: 10px 0;
    border: 1px solid #ccc;
    border-radius: 5px;
}

button, .btn {
    padding: 10px 15px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    text-decoration: none;
    display: inline-block;
    margin: 3px;
}

.primary {
    background: #167d55;
    color: white;
}

.edit {
    background: #ffc107;
    color: #222;
}

.delete {
    background: #dc3545;
    color: white;
}

.cancel {
    background: #777;
    color: white;
}

.message {
    padding: 12px;
    background: #d4edda;
    color: #155724;
    margin-bottom: 20px;
    border-radius: 5px;
}

.error {
    background: #f8d7da;
    color: #721c24;
}

.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 600px;
}

th, td {
    padding: 13px;
    border-bottom: 1px solid #eee;
    text-align: left;
}

th {
    background: #172337;
    color: white;
}

@media(max-width:600px) {
    .container {
        padding: 12px;
    }
}
</style>
</head>

<body>

<header>
    <h2>ShopEase Admin</h2>

    <nav>
        <a href="admin_dashboard.php">Dashboard</a>
        <a href="admin_orders.php">Orders</a>
        <a href="admin_coupons.php">Coupons</a>
        <a href="admin_sales_report.php">Sales Reports</a>
        <a href="admin_categories.php">Categories</a>
        <a href="admin_logout.php">Logout</a>
    </nav>
</header>

<div class="container">

    <h1>Manage Categories</h1>

    <?php if ($message !== ""): ?>
        <div class="message <?php echo $messageType === "error" ? "error" : ""; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <div class="card">

        <?php if ($editCategory): ?>

            <h2>Edit Category</h2>

            <form method="POST">
                <input type="hidden" name="category_id"
                       value="<?php echo (int)$editCategory["id"]; ?>">

                <label>Category Name</label>

                <input type="text" name="name"
                       value="<?php echo htmlspecialchars($editCategory["name"]); ?>"
                       maxlength="100" required>

                <button class="primary" type="submit" name="update_category">
                    Update Category
                </button>

                <a href="admin_categories.php" class="btn cancel">
                    Cancel
                </a>
            </form>

        <?php else: ?>

            <h2>Add New Category</h2>

            <form method="POST">
                <label>Category Name</label>

                <input type="text" name="name"
                       placeholder="Enter category name"
                       maxlength="100" required>

                <button class="primary" type="submit" name="add_category">
                    Add Category
                </button>
            </form>

        <?php endif; ?>

    </div>

    <div class="card">
        <h2>Category List</h2>

        <div class="table-wrap">
        <table>
            <tr>
                <th>ID</th>
                <th>Category Name</th>
                <th>Created</th>
                <th>Actions</th>
            </tr>

            <?php if ($categories && $categories->num_rows > 0): ?>

                <?php while ($category = $categories->fetch_assoc()): ?>

                <tr>
                    <td><?php echo (int)$category["id"]; ?></td>

                    <td>
                        <?php echo htmlspecialchars($category["name"]); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($category["created_at"]); ?>
                    </td>

                    <td>
                        <a class="btn edit"
                           href="admin_categories.php?edit=<?php echo (int)$category["id"]; ?>">
                           Edit
                        </a>

                        <form method="POST" style="display:inline"
                              onsubmit="return confirm('Delete this category?');">

                            <input type="hidden" name="category_id"
                                   value="<?php echo (int)$category["id"]; ?>">

                            <button class="delete" type="submit"
                                    name="delete_category">
                                Delete
                            </button>
                        </form>
                    </td>
                </tr>

                <?php endwhile; ?>

            <?php else: ?>

                <tr>
                    <td colspan="4">No categories added yet.</td>
                </tr>

            <?php endif; ?>
        </table>
        </div>
    </div>

</div>

</body>
</html>

<?php
$conn->close();
?>
