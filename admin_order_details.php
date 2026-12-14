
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

$orderId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$orderId) {
    die("Invalid order ID");
}

// Fetch order
$stmt = $conn->prepare("SELECT * FROM orders WHERE id = ?");
$stmt->bind_param("i", $orderId);
$stmt->execute();

$orderResult = $stmt->get_result();

if ($orderResult->num_rows !== 1) {
    die("Order not found");
}

$order = $orderResult->fetch_assoc();

// Fetch order items
$itemStmt = $conn->prepare(
    "SELECT product_name, price, quantity
     FROM order_items
     WHERE order_id = ?"
);

$itemStmt->bind_param("i", $orderId);
$itemStmt->execute();

$items = $itemStmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Order Details - ShopEase</title>

<style>
body {
    font-family: Arial, sans-serif;
    background: #f1f2f6;
    padding: 25px;
}

.container {
    max-width: 1000px;
    margin: auto;
}

.order-info {
    background: white;
    padding: 25px;
    border-radius: 10px;
    margin-bottom: 25px;
}

table {
    width: 100%;
    border-collapse: collapse;
    background: white;
}

th, td {
    padding: 14px;
    border: 1px solid #ddd;
    text-align: left;
}

th {
    background: #0984e3;
    color: white;
}

a {
    display: inline-block;
    margin-bottom: 20px;
}
</style>

</head>

<body>

<div class="container">

<h1>Order Details</h1>

<a href="admin_orders.php">← Back to Orders</a>

<div class="order-info">

<h2>Order #<?php echo (int)$order["id"]; ?></h2>

<p>
<strong>Customer:</strong>
<?php echo htmlspecialchars($order["customer_name"]); ?>
</p>

<p>
<strong>Email:</strong>
<?php echo htmlspecialchars($order["email"]); ?>
</p>

<p>
<strong>Address:</strong>
<?php echo nl2br(htmlspecialchars($order["address"])); ?>
</p>

<p>
<strong>Order Date:</strong>
<?php echo htmlspecialchars($order["order_date"]); ?>
</p>

<p>
<strong>Order Total:</strong>
₹<?php echo number_format($order["total"], 2); ?>
</p>

</div>

<h2>Purchased Products</h2>

<table>

<tr>
    <th>Product</th>
    <th>Price</th>
    <th>Quantity</th>
    <th>Subtotal</th>
</tr>

<?php if ($items && $items->num_rows > 0) { ?>

    <?php while ($item = $items->fetch_assoc()) { ?>

    <tr>

        <td>
            <?php echo htmlspecialchars($item["product_name"]); ?>
        </td>

        <td>
            ₹<?php echo number_format($item["price"], 2); ?>
        </td>

        <td>
            <?php echo (int)$item["quantity"]; ?>
        </td>

        <td>
            ₹<?php
            echo number_format(
                $item["price"] * $item["quantity"],
                2
            );
            ?>
        </td>

    </tr>

    <?php } ?>

<?php } else { ?>

    <tr>
        <td colspan="4">No order items found.</td>
    </tr>

<?php } ?>

</table>

</div>

</body>
</html>
