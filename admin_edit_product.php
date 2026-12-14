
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

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id) {
    die("Invalid product ID");
}

// Fetch product
$stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows !== 1) {
    die("Product not found");
}

$product = $result->fetch_assoc();

$stmt->close();

$message = "";

// Fetch categories
$categories = $conn->query(
    "SELECT id, name FROM categories ORDER BY name ASC"
);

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

        // Verify category exists
        $categoryCheck = $conn->prepare(
            "SELECT id FROM categories WHERE id = ?"
        );

        $categoryCheck->bind_param("i", $category_id);
        $categoryCheck->execute();

        $categoryResult = $categoryCheck->get_result();

        if ($categoryResult->num_rows === 0) {

            $message = "Selected category does not exist.";

        } else {

            $update = $conn->prepare(
                "UPDATE products
                 SET name = ?, description = ?, price = ?,
                     image = ?, stock = ?, category_id = ?
                 WHERE id = ?"
            );

            $update->bind_param(
                "ssdsiii",
                $name,
                $description,
                $price,
                $image,
                $stock,
                $category_id,
                $id
            );

            if ($update->execute()) {

                $message = "Product updated successfully!";

                $refresh = $conn->prepare(
                    "SELECT * FROM products WHERE id = ?"
                );

                $refresh->bind_param("i", $id);
                $refresh->execute();

                $product = $refresh->get_result()->fetch_assoc();

                $refresh->close();

            } else {
                $message = "Unable to update product.";
            }

            $update->close();
        }

        $categoryCheck->close();
    }
}

// Re-fetch categories for dropdown
$categories = $conn->query(
    "SELECT id, name FROM categories ORDER BY name ASC"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Edit Product - ShopEase</title>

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
    background: #0984e3;
    color: white;
    border: none;
    cursor: pointer;
}

button:hover {
    background: #076bb5;
}

.message {
    color: green;
    padding: 10px;
}

a {
    display: inline-block;
    margin-top: 20px;
}
</style>
</head>

<body>

<div class="container">

<h2>Edit Product</h2>

<p class="message">
    <?php echo htmlspecialchars($message); ?>
</p>

<form method="POST">

    <input
        type="text"
        name="name"
        value="<?php echo htmlspecialchars($product["name"]); ?>"
        placeholder="Product Name"
        required
    >

    <textarea
        name="description"
        placeholder="Product Description"
    ><?php echo htmlspecialchars($product["description"] ?? ""); ?></textarea>

    <input
        type="number"
        name="price"
        value="<?php echo htmlspecialchars((string)$product["price"]); ?>"
        min="0.01"
        step="0.01"
        required
    >

    <input
        type="number"
        name="stock"
        value="<?php echo (int)$product["stock"]; ?>"
        min="0"
        required
    >

    <input
        type="text"
        name="image"
        value="<?php echo htmlspecialchars($product["image"] ?? ""); ?>"
        placeholder="Image filename"
    >

    <label>Select Category</label>

    <select name="category_id" required>
        <option value="">-- Choose Category --</option>

        <?php if ($categories): ?>
            <?php while ($category = $categories->fetch_assoc()): ?>

                <option
                    value="<?php echo (int)$category["id"]; ?>"
                    <?php
                    echo (
                        (int)($product["category_id"] ?? 0)
                        === (int)$category["id"]
                    ) ? "selected" : "";
                    ?>
                >
                    <?php echo htmlspecialchars($category["name"]); ?>
                </option>

            <?php endwhile; ?>
        <?php endif; ?>

    </select>

    <button type="submit">Update Product</button>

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
