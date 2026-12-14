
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

// Fetch orders that used coupons
$stmt = $conn->prepare("
    SELECT
        id,
        customer_name,
        email,
        total,
        coupon_code,
        discount,
        order_date,
        status
    FROM orders
    WHERE coupon_code IS NOT NULL
      AND coupon_code <> ''
    ORDER BY order_date DESC
");

$stmt->execute();
$orders = $stmt->get_result();

// Summary
$summary = $conn->query("
    SELECT
        COUNT(*) AS total_coupon_orders,
        COALESCE(SUM(discount), 0) AS total_discount
    FROM orders
    WHERE coupon_code IS NOT NULL
      AND coupon_code <> ''
")->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Coupon Orders | ShopEase Admin</title>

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

nav {
    display: flex;
    gap: 18px;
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
    max-width: 1400px;
    margin: auto;
    padding: 30px 20px;
}

.stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 20px;
    margin-bottom: 25px;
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
    font-size: 26px;
    font-weight: bold;
    color: #0984e3;
}

.table-wrapper {
    overflow-x: auto;
    background: white;
    border-radius: 8px;
}

table {
    width: 100%;
    min-width: 1000px;
    border-collapse: collapse;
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

.empty {
    background: white;
    padding: 20px;
    border-radius: 8px;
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
        <a href="admin_coupon_orders.php">Coupon Orders</a>
        <a href="index.php">Store</a>
        <a href="admin_logout.php">Logout</a>
    </nav>
</header>

<div class="container">

<h1>Coupon Order Tracking</h1>

<div class="stats">

    <div class="card">
        <h3>Total Coupon Orders</h3>
        <p>
            <?php echo (int)$summary["total_coupon_orders"]; ?>
        </p>
    </div>

    <div class="card">
        <h3>Total Discounts Given</h3>
        <p>
            ₹<?php echo number_format($summary["total_discount"], 2); ?>
        </p>
    </div>

</div>

<h2>Orders Using Coupons</h2>

<?php if ($orders && $orders->num_rows > 0) { ?>

<div class="table-wrapper">

<table>

<tr>
    <th>Order ID</th>
    <th>Customer</th>
    <th>Email</th>
    <th>Coupon</th>
    <th>Order Total</th>
    <th>Discount</th>
    <th>Order Date</th>
    <th>Status</th>
</tr>

<?php while ($order = $orders->fetch_assoc()) { ?>

<tr>

    <td><?php echo (int)$order["id"]; ?></td>

    <td>
        <?php echo htmlspecialchars($order["customer_name"]); ?>
    </td>

    <td>
        <?php echo htmlspecialchars($order["email"]); ?>
    </td>

    <td>
        <?php echo htmlspecialchars($order["coupon_code"]); ?>
    </td>

    <td>
        ₹<?php echo number_format($order["total"], 2); ?>
    </td>

    <td>
        ₹<?php echo number_format($order["discount"], 2); ?>
    </td>

    <td>
        <?php echo htmlspecialchars($order["order_date"]); ?>
    </td>

    <td>
        <?php echo htmlspecialchars($order["status"]); ?>
    </td>

</tr>

<?php } ?>

</table>

</div>

<?php } else { ?>

<p class="empty">No orders have used coupons yet.</p>

<?php } ?>

</div>

</body>
</html>
