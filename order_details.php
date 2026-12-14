
<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "shopease");

if ($conn->connect_error) {
    die("Database connection failed");
}

$user_id = (int)$_SESSION["user_id"];
$order_id = (int)($_GET["id"] ?? 0);

$stmt = $conn->prepare("SELECT email FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    die("User not found");
}

$stmt = $conn->prepare(
    "SELECT * FROM orders WHERE id = ? AND email = ?"
);
$stmt->bind_param("is", $order_id, $user["email"]);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$order) {
    die("Order not found");
}

$stmt = $conn->prepare(
    "SELECT product_name, price, quantity
     FROM order_items WHERE order_id = ?"
);
$stmt->bind_param("i", $order_id);
$stmt->execute();
$items = $stmt->get_result();

$status = $order["status"];

$steps = ["Pending", "Processing", "Shipped", "Delivered"];

$cancelled = ($status === "Cancelled");

$current = array_search($status, $steps, true);

if ($current === false) {
    $current = 0;
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Order Tracking</title>

<style>
body {
    font-family: Arial;
    background: #f4f4f4;
    padding: 30px;
}

.container {
    max-width: 850px;
    margin: auto;
    background: white;
    padding: 30px;
    border-radius: 12px;
}

.progress {
    display: flex;
    justify-content: space-between;
    margin: 35px 0;
}

.step {
    text-align: center;
    flex: 1;
    color: #999;
}

.circle {
    width: 35px;
    height: 35px;
    line-height: 35px;
    margin: auto;
    border-radius: 50%;
    background: #ddd;
    color: white;
}

.active {
    color: #198754;
}

.active .circle {
    background: #198754;
}

table {
    width: 100%;
    border-collapse: collapse;
}

th, td {
    padding: 12px;
    border: 1px solid #ddd;
    text-align: center;
}

th {
    background: #222;
    color: white;
}

.cancelled {
    color: red;
    font-weight: bold;
}
</style>
</head>

<body>

<div class="container">

<h1>Order Tracking</h1>

<p><b>Order ID:</b> <?php echo $order["id"]; ?></p>

<p><b>Current Status:</b>
<?php echo htmlspecialchars($status); ?>
</p>

<?php if ($cancelled) { ?>

<p class="cancelled">This order has been cancelled.</p>

<?php } else { ?>

<div class="progress">

<?php foreach ($steps as $index => $step) { ?>

<div class="step <?php echo ($index <= $current) ? "active" : ""; ?>">

<div class="circle">
<?php echo ($index <= $current) ? "✓" : ($index + 1); ?>
</div>

<p><?php echo $step; ?></p>

</div>

<?php } ?>

</div>

<?php } ?>

<h2>Products</h2>

<table>
<tr>
<th>Product</th>
<th>Price</th>
<th>Quantity</th>
<th>Subtotal</th>
</tr>

<?php while ($item = $items->fetch_assoc()) { ?>

<tr>
<td><?php echo htmlspecialchars($item["product_name"]); ?></td>
<td>₹<?php echo number_format($item["price"], 2); ?></td>
<td><?php echo $item["quantity"]; ?></td>
<td>₹<?php echo number_format($item["price"] * $item["quantity"], 2); ?></td>
</tr>

<?php } ?>

</table>

<h3>Total: ₹<?php echo number_format($order["total"], 2); ?></h3>

<p><b>Delivery Address:</b>
<?php echo nl2br(htmlspecialchars($order["address"])); ?>
</p>

<a href="my_orders.php">Back to My Orders</a>

</div>

</body>
</html>
