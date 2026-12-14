
<?php
session_start();

if (!isset($_SESSION["admin_id"])) {
    header("Location: admin_login.php");
    exit;
}

$conn = new mysqli("localhost", "root", "", "shopease");

if ($conn->connect_error) {
    die("Database connection failed");
}

$conn->set_charset("utf8mb4");

$message = "";

// Fetch categories
$categories = $conn->query("SELECT id, name FROM categories ORDER BY name ASC");

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = trim($_POST["name"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $price = (float)($_POST["price"] ?? 0);
    $stock = (int)($_POST["stock"] ?? 0);
    $image = trim($_POST["image"] ?? "");
    $category_id = (int)($_POST["category_id"] ?? 0);

    if ($name === "" || $price <= 0 || $stock < 0 || $category_id <= 0) {
        $message = "Please enter valid product details and select a category.";
    } else {

        // Check selected category exists
        $categoryCheck = $conn->prepare(
            "SELECT id FROM categories WHERE id = ?"
        );

        $categoryCheck->bind_param("i", $category_id);
        $categoryCheck->execute();

        $categoryResult = $categoryCheck->get_result();

        if ($categoryResult->num_rows === 0) {
            $message = "Selected category does not exist.";
        } else {

            $stmt = $conn->prepare(
                "INSERT INTO products
                (name, description, price, image, stock, category_id)
                VALUES (?, ?, ?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "ssdsii",
                $name,
                $description,
                $price,
                $image,
                $stock,
                $category_id
            );

            if ($stmt->execute()) {
                $message = "Product added successfully!";
            } else {
                $message = "Failed to add product.";
            }

            $stmt->close();
        }

        $categoryCheck->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Add Product - ShopEase</title>

<style>
* {
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #f1f2f6;
    padding: 30px;
}

.container {
    max-width: 500px;
    margin: auto;
    background: white;
    padding: 30px;
    border-radius: 10px;
    box-shadow: 0 4px 15px #ddd;
}

input, textarea, select, button {
    width: 100%;
    padding: 12px;
    margin-top: 15px;
    border: 1px solid #ddd;
    border-radius: 5px;
}

textarea {
    height: 100px;
    resize: vertical;
}

button {
    background: #00b894;
    color: white;
    border: none;
    cursor: pointer;
    font-weight: bold;
}

button:hover {
    background: #009b7b;
}

.message {
    padding: 10px;
    background: #e8f8f1;
    border-radius: 5px;
}

a {
    display: inline-block;
    margin-top: 20px;
}
</style>
</head>

<body>

<div class="container">

<h2>Add New Product</h2>

<?php if ($message !== ""): ?>
    <p class="message">
        <?php echo htmlspecialchars($message); ?>
    </p>
<?php endif; ?>

<form method="POST">

    <input type="text" name="name"
           placeholder="Product Name" required>

    <textarea name="description"
              placeholder="Product Description"></textarea>

    <input type="number" name="price"
           placeholder="Price" min="0.01"
           step="0.01" required>

    <input type="number" name="stock"
           placeholder="Stock Quantity" min="0"
           required>

    <input type="text" name="image"
           placeholder="Image filename (example: phone.jpg)">

    <label for="category_id">Select Category</label>

    <select name="category_id" id="category_id" required>
        <option value="">-- Choose Category --</option>

        <?php if ($categories && $categories->num_rows > 0): ?>
            <?php while ($category = $categories->fetch_assoc()): ?>
                <option value="<?php echo (int)$category["id"]; ?>">
                    <?php echo htmlspecialchars($category["name"]); ?>
                </option>
            <?php endwhile; ?>
        <?php endif; ?>
    </select>

    <button type="submit">Add Product</button>

</form>

<a href="admin_dashboard.php">← Back to Dashboard</a>
<br>
<a href="admin_categories.php">Manage Categories</a>

</div>

</body>
</html>

<?php
$conn->close();
?>
