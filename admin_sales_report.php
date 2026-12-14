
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

// Overall statistics
$statsQuery = $conn->query("
    SELECT
        COUNT(*) AS total_orders,
        COALESCE(SUM(total), 0) AS total_revenue,
        COALESCE(SUM(discount), 0) AS total_discount
    FROM orders
");

$stats = $statsQuery->fetch_assoc();

// Daily sales - last 7 days
$dailySales = $conn->query("
    SELECT
        DATE(order_date) AS sale_date,
        COUNT(*) AS order_count,
        SUM(total) AS revenue
    FROM orders
    WHERE order_date >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
    GROUP BY DATE(order_date)
    ORDER BY sale_date DESC
");

// Monthly sales - last 12 months
$monthlySales = $conn->query("
    SELECT
        DATE_FORMAT(order_date, '%Y-%m') AS sale_month,
        COUNT(*) AS order_count,
        SUM(total) AS revenue
    FROM orders
    WHERE order_date >= DATE_SUB(CURDATE(), INTERVAL 11 MONTH)
    GROUP BY DATE_FORMAT(order_date, '%Y-%m')
    ORDER BY sale_month DESC
");

// Best-selling products
$bestProducts = $conn->query("
    SELECT
        product_name,
        SUM(quantity) AS total_sold,
        SUM(price * quantity) AS sales_amount
    FROM order_items
    GROUP BY product_id, product_name
    ORDER BY total_sold DESC
    LIMIT 10
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>ShopEase Sales Reports</title>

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
    margin: 0 0 15px;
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
    max-width: 1200px;
    margin: auto;
    padding: 25px;
}

.cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.card {
    background: white;
    padding: 25px;
    border-radius: 10px;
    box-shadow: 0 3px 12px #00000010;
}

.card h3 {
    color: #666;
    margin-top: 0;
}

.card p {
    font-size: 28px;
    font-weight: bold;
    color: #167d55;
    margin-bottom: 0;
}

.section {
    background: white;
    padding: 20px;
    border-radius: 10px;
    margin-bottom: 25px;
    box-shadow: 0 3px 12px #00000010;
}

.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 550px;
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

tr:hover {
    background: #f8f9fa;
}

.empty {
    color: #777;
    padding: 20px;
}

@media(max-width:600px) {
    .container {
        padding: 12px;
    }

    .card p {
        font-size: 23px;
    }
}
</style>
</head>

<body>

<header>
    <h2>ShopEase Admin - Sales Reports</h2>

    <nav>
        <a href="admin_dashboard.php">Dashboard</a>
        <a href="admin_orders.php">Orders</a>
        <a href="admin_coupons.php">Coupons</a>
        <a href="admin_coupon_orders.php">Coupon Orders</a>
        <a href="admin_sales_report.php">Sales Reports</a>
        <a href="admin_logout.php">Logout</a>
    </nav>
</header>

<div class="container">

    <h1>Sales Overview</h1>

    <div class="cards">

        <div class="card">
            <h3>Total Orders</h3>
            <p><?php echo (int)$stats["total_orders"]; ?></p>
        </div>

        <div class="card">
            <h3>Total Revenue</h3>
            <p>₹<?php echo number_format($stats["total_revenue"], 2); ?></p>
        </div>

        <div class="card">
            <h3>Total Discounts</h3>
            <p>₹<?php echo number_format($stats["total_discount"], 2); ?></p>
        </div>

    </div>

    <div class="section">
        <h2>Daily Sales - Last 7 Days</h2>

        <div class="table-wrap">
        <table>
            <tr>
                <th>Date</th>
                <th>Orders</th>
                <th>Revenue</th>
            </tr>

            <?php if ($dailySales->num_rows > 0): ?>
                <?php while ($row = $dailySales->fetch_assoc()): ?>
                <tr>
                    <td><?php echo htmlspecialchars($row["sale_date"]); ?></td>
                    <td><?php echo (int)$row["order_count"]; ?></td>
                    <td>₹<?php echo number_format($row["revenue"], 2); ?></td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="3" class="empty">No sales found.</td>
                </tr>
            <?php endif; ?>
        </table>
        </div>
    </div>

    <div class="section">
        <h2>Monthly Sales - Last 12 Months</h2>

        <div class="table-wrap">
        <table>
            <tr>
                <th>Month</th>
                <th>Orders</th>
                <th>Revenue</th>
            </tr>

            <?php if ($monthlySales->num_rows > 0): ?>
                <?php while ($row = $monthlySales->fetch_assoc()): ?>
                <tr>
                    <td><?php echo htmlspecialchars($row["sale_month"]); ?></td>
                    <td><?php echo (int)$row["order_count"]; ?></td>
                    <td>₹<?php echo number_format($row["revenue"], 2); ?></td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="3" class="empty">No monthly sales found.</td>
                </tr>
            <?php endif; ?>
        </table>
        </div>
    </div>

    <div class="section">
        <h2>Best-Selling Products</h2>

        <div class="table-wrap">
        <table>
            <tr>
                <th>Product</th>
                <th>Quantity Sold</th>
                <th>Sales Amount</th>
            </tr>

            <?php if ($bestProducts->num_rows > 0): ?>
                <?php while ($row = $bestProducts->fetch_assoc()): ?>
                <tr>
                    <td><?php echo htmlspecialchars($row["product_name"]); ?></td>
                    <td><?php echo (int)$row["total_sold"]; ?></td>
                    <td>₹<?php echo number_format($row["sales_amount"], 2); ?></td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="3" class="empty">No products sold yet.</td>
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
