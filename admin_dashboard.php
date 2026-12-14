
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

// Delete product
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_product"])) {

    $productId = filter_input(INPUT_POST, "product_id", FILTER_VALIDATE_INT);

    if ($productId) {
        $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
        $stmt->bind_param("i", $productId);

        if ($stmt->execute() && $stmt->affected_rows > 0) {
            $message = "Product deleted successfully!";
        } else {
            $message = "Unable to delete product.";
        }

        $stmt->close();
    }
}

// Dashboard counts
$productCount = $conn->query(
    "SELECT COUNT(*) AS total FROM products"
)->fetch_assoc()["total"];

$orderCount = $conn->query(
    "SELECT COUNT(*) AS total FROM orders"
)->fetch_assoc()["total"];

$userCount = $conn->query(
    "SELECT COUNT(*) AS total FROM users"
)->fetch_assoc()["total"];

// Stock counts
$lowStockCount = $conn->query(
    "SELECT COUNT(*) AS total FROM products WHERE stock BETWEEN 1 AND 5"
)->fetch_assoc()["total"];

$outOfStockCount = $conn->query(
    "SELECT COUNT(*) AS total FROM products WHERE stock <= 0"
)->fetch_assoc()["total"];

// Low stock products
$lowStockProducts = $conn->query(
    "SELECT * FROM products WHERE stock BETWEEN 1 AND 5 ORDER BY stock ASC"
);

// Products
$products = $conn->query(
    "SELECT * FROM products ORDER BY id DESC"
);
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>ShopEase Admin Dashboard</title>

<style>

* {
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    margin: 0;
    background: #f1f2f6;
}

header {
    background: #1e272e;
    color: white;
    padding: 20px 5%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
}

header nav {
    display: flex;
    gap: 20px;
    flex-wrap: wrap;
}

header a {
    color: white;
    text-decoration: none;
}

header a:hover {
    color: #00d2d3;
}

.container {
    padding: 30px 5%;
}

.stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.card {
    background: white;
    padding: 25px;
    border-radius: 10px;
    box-shadow: 0 3px 10px #ddd;
}

.card h3 {
    color: #666;
}

.card p {
    font-size: 30px;
    color: #0984e3;
    font-weight: bold;
}

.low-card p {
    color: #e67e22;
}

.out-card p {
    color: #d63031;
}

.add-btn {
    display: inline-block;
    padding: 12px 18px;
    background: #00b894;
    color: white;
    text-decoration: none;
    border-radius: 5px;
    margin-bottom: 20px;
}

table {
    width: 100%;
    background: white;
    border-collapse: collapse;
    margin-bottom: 30px;
}

th, td {
    padding: 12px;
    border: 1px solid #ddd;
    text-align: left;
}

th {
    background: #0984e3;
    color: white;
}

.edit-btn {
    display: inline-block;
    background: #0984e3;
    color: white;
    padding: 7px 12px;
    text-decoration: none;
    border-radius: 4px;
}

.delete-btn {
    background: #d63031;
    color: white;
    padding: 7px 12px;
    border: none;
    border-radius: 4px;
    cursor: pointer;
}

.message {
    color: green;
    font-weight: bold;
}

.stock-badge {
    padding: 6px 10px;
    border-radius: 5px;
    font-weight: bold;
    display: inline-block;
}

.in-stock {
    background: #d4edda;
    color: #155724;
}

.low-stock {
    background: #fff3cd;
    color: #856404;
}

.out-stock {
    background: #f8d7da;
    color: #721c24;
}

.alert-section {
    background: #fff;
    padding: 20px;
    margin-bottom: 30px;
    border-radius: 10px;
    box-shadow: 0 3px 10px #ddd;
}

.alert-section h2 {
    color: #e67e22;
}

.no-alert {
    color: #00b894;
    font-weight: bold;
}

@media(max-width:700px) {

    table {
        font-size: 12px;
    }

    th, td {
        padding: 7px;
    }
}

</style>

</head>

<body>

<header>

    <h2>ShopEase Admin</h2>

    <nav>
        <a href="admin_dashboard.php">Dashboard</a>
        <a href="admin_orders.php">Manage Orders</a>
        <a href="admin_add_product.php">Add Product</a>
        <a href="admin_coupons.php">Manage Coupons</a>
        <a href="admin_categories.php">Manage Categories</a>
        <a href="admin_sales_report.php">Sales Report</a>
        <a href="index.php">View Store</a>
        <a href="admin_logout.php">Logout</a>
    </nav>

</header>

<div class="container">

<h1>
Welcome,
<?php echo htmlspecialchars($_SESSION["admin_username"]); ?>!
</h1>

<p class="message">
<?php echo htmlspecialchars($message); ?>
</p>

<div class="stats">

    <div class="card">
        <h3>Total Products</h3>
        <p><?php echo (int)$productCount; ?></p>
    </div>

    <div class="card">
        <h3>Total Orders</h3>
        <p><?php echo (int)$orderCount; ?></p>
    </div>

    <div class="card">
        <h3>Total Users</h3>
        <p><?php echo (int)$userCount; ?></p>
    </div>

    <div class="card low-card">
        <h3>Low Stock Products</h3>
        <p><?php echo (int)$lowStockCount; ?></p>
    </div>

    <div class="card out-card">
        <h3>Out of Stock</h3>
        <p><?php echo (int)$outOfStockCount; ?></p>
    </div>

</div>

<!-- Low Stock Alert Section -->
<div class="alert-section">

<h2>⚠️ Low Stock Alerts</h2>

<?php if ($lowStockProducts && $lowStockProducts->num_rows > 0) { ?>

<table>

<tr>
    <th>Product ID</th>
    <th>Product Name</th>
    <th>Available Stock</th>
    <th>Status</th>
</tr>

<?php while ($lowProduct = $lowStockProducts->fetch_assoc()) { ?>

<tr>
    <td><?php echo (int)$lowProduct["id"]; ?></td>

    <td>
        <?php echo htmlspecialchars($lowProduct["name"]); ?>
    </td>

    <td>
        <?php echo (int)$lowProduct["stock"]; ?>
    </td>

    <td>
        <span class="stock-badge low-stock">
            Low Stock
        </span>
    </td>
</tr>

<?php } ?>

</table>

<?php } else { ?>

<p class="no-alert">All products have sufficient stock!</p>

<?php } ?>

</div>

<h2>Product Management</h2>

<a href="admin_add_product.php" class="add-btn">
    + Add New Product
</a>

<table>

<tr>
    <th>ID</th>
    <th>Product Name</th>
    <th>Price</th>
    <th>Stock</th>
    <th>Stock Status</th>
    <th>Actions</th>
</tr>

<?php if ($products && $products->num_rows > 0) { ?>

    <?php while ($product = $products->fetch_assoc()) { ?>

    <tr>

        <td><?php echo (int)$product["id"]; ?></td>

        <td>
            <?php echo htmlspecialchars($product["name"]); ?>
        </td>

        <td>
            ₹<?php echo number_format((float)$product["price"], 2); ?>
        </td>

        <td>
            <?php echo (int)$product["stock"]; ?>
        </td>

        <td>

            <?php if ((int)$product["stock"] <= 0) { ?>

                <span class="stock-badge out-stock">
                    Out of Stock
                </span>

            <?php } elseif ((int)$product["stock"] <= 5) { ?>

                <span class="stock-badge low-stock">
                    Low Stock
                </span>

            <?php } else { ?>

                <span class="stock-badge in-stock">
                    In Stock
                </span>

            <?php } ?>

        </td>

        <td>

            <a class="edit-btn"
               href="admin_edit_product.php?id=<?php echo (int)$product["id"]; ?>">
               Edit
            </a>

            <form method="POST"
                  style="display:inline"
                  onsubmit="return confirm('Are you sure you want to delete this product?');">

                <input type="hidden"
                       name="product_id"
                       value="<?php echo (int)$product["id"]; ?>">

                <button type="submit"
                        name="delete_product"
                        value="1"
                        class="delete-btn">
                    Delete
                </button>

            </form>

        </td>

    </tr>

    <?php } ?>

<?php } else { ?>

    <tr>
        <td colspan="6">No products available.</td>
    </tr>

<?php } ?>

</table>

</div>

</body>
</html>
