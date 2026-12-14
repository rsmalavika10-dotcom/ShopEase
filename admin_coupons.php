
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

// Create coupon
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add_coupon"])) {

    $code = strtoupper(trim($_POST["code"] ?? ""));
    $type = $_POST["discount_type"] ?? "";
    $value = filter_input(INPUT_POST, "discount_value", FILTER_VALIDATE_FLOAT);
    $minimum = filter_input(INPUT_POST, "minimum_amount", FILTER_VALIDATE_FLOAT);
    $expiry = $_POST["expiry_date"] ?? "";
    $active = isset($_POST["active"]) ? 1 : 0;

    if (
        $code === "" ||
        !preg_match('/^[A-Z0-9_-]+$/', $code) ||
        !in_array($type, ["percentage", "fixed"], true) ||
        $value === false || $value === null || $value <= 0 ||
        $minimum === false || $minimum === null || $minimum < 0 ||
        $expiry === ""
    ) {
        $message = "Please enter valid coupon details.";
        $messageType = "error";
    } elseif ($type === "percentage" && $value > 100) {
        $message = "Percentage discount cannot exceed 100%.";
        $messageType = "error";
    } else {

        $stmt = $conn->prepare(
            "INSERT INTO coupons
            (code, discount_type, discount_value, minimum_amount, expiry_date, active)
            VALUES (?, ?, ?, ?, ?, ?)"
        );

        $stmt->bind_param("ssddsi", $code, $type, $value, $minimum, $expiry, $active);

        if ($stmt->execute()) {
            $message = "Coupon created successfully!";
        } else {
            $message = "Coupon code already exists or could not be created.";
            $messageType = "error";
        }

        $stmt->close();
    }
}

// Toggle coupon status
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["toggle_coupon"])) {

    $couponId = filter_input(INPUT_POST, "coupon_id", FILTER_VALIDATE_INT);

    if ($couponId) {
        $stmt = $conn->prepare(
            "UPDATE coupons SET active = IF(active = 1, 0, 1) WHERE id = ?"
        );

        $stmt->bind_param("i", $couponId);
        $stmt->execute();

        $message = "Coupon status updated.";
        $stmt->close();
    }
}

// Delete coupon
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_coupon"])) {

    $couponId = filter_input(INPUT_POST, "coupon_id", FILTER_VALIDATE_INT);

    if ($couponId) {
        $stmt = $conn->prepare("DELETE FROM coupons WHERE id = ?");
        $stmt->bind_param("i", $couponId);

        if ($stmt->execute()) {
            $message = "Coupon deleted.";
        } else {
            $message = "Unable to delete coupon.";
            $messageType = "error";
        }

        $stmt->close();
    }
}

// Fetch coupons with usage statistics
$coupons = $conn->query("
    SELECT
        c.*,
        COUNT(o.id) AS usage_count,
        COALESCE(SUM(o.discount), 0) AS total_discount
    FROM coupons c
    LEFT JOIN orders o ON o.coupon_code = c.code
    GROUP BY c.id
    ORDER BY c.id DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>ShopEase Coupon Management</title>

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

.box {
    background: white;
    padding: 25px;
    border-radius: 10px;
    margin-bottom: 30px;
    box-shadow: 0 3px 10px #ddd;
}

input, select {
    width: 100%;
    padding: 11px;
    margin: 8px 0 18px;
    border: 1px solid #ccc;
    border-radius: 5px;
}

button, .edit-btn {
    padding: 10px 14px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    color: white;
    text-decoration: none;
    display: inline-block;
    margin: 2px;
}

.add-btn {
    background: #00b894;
}

.toggle-btn {
    background: #0984e3;
}

.delete-btn {
    background: #d63031;
}

.edit-btn {
    background: #6c5ce7;
}

.message {
    padding: 12px;
    background: #d1fae5;
    color: #065f46;
    border-radius: 5px;
}

.error {
    background: #fee2e2;
    color: #991b1b;
}

.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    background: white;
    min-width: 1000px;
}

th, td {
    border: 1px solid #ddd;
    padding: 12px;
    text-align: left;
}

th {
    background: #0984e3;
    color: white;
}

form.inline {
    display: inline;
}

@media(max-width:750px) {
    .box {
        padding: 15px;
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
        <a href="index.php">Store</a>
        <a href="admin_logout.php">Logout</a>
    </nav>
</header>

<div class="container">

<h1>Coupon Management</h1>

<?php if ($message !== "") { ?>
    <p class="message <?php echo $messageType === 'error' ? 'error' : ''; ?>">
        <?php echo htmlspecialchars($message); ?>
    </p>
<?php } ?>

<div class="box">

<h2>Create New Coupon</h2>

<form method="POST">

    <label>Coupon Code</label>
    <input type="text" name="code"
           placeholder="Example: FESTIVE20"
           maxlength="50" required>

    <label>Discount Type</label>
    <select name="discount_type" required>
        <option value="percentage">Percentage</option>
        <option value="fixed">Fixed Amount</option>
    </select>

    <label>Discount Value</label>
    <input type="number" name="discount_value"
           min="0.01" step="0.01" required>

    <label>Minimum Order Amount (₹)</label>
    <input type="number" name="minimum_amount"
           min="0" step="0.01" value="0" required>

    <label>Expiry Date</label>
    <input type="date" name="expiry_date"
           min="<?php echo date('Y-m-d'); ?>" required>

    <label>
        <input type="checkbox" name="active" checked style="width:auto;">
        Active Coupon
    </label>

    <button type="submit" name="add_coupon" class="add-btn">
        Create Coupon
    </button>

</form>
</div>

<div class="box">

<h2>Existing Coupons & Usage Statistics</h2>

<div class="table-wrapper">
<table>

<tr>
    <th>ID</th>
    <th>Code</th>
    <th>Discount</th>
    <th>Minimum</th>
    <th>Expiry</th>
    <th>Usage Count</th>
    <th>Total Discount</th>
    <th>Status</th>
    <th>Actions</th>
</tr>

<?php if ($coupons && $coupons->num_rows > 0) { ?>

<?php while ($coupon = $coupons->fetch_assoc()) { ?>

<tr>

    <td><?php echo (int)$coupon['id']; ?></td>

    <td><?php echo htmlspecialchars($coupon['code']); ?></td>

    <td>
        <?php
        echo $coupon['discount_type'] === 'percentage'
            ? number_format($coupon['discount_value'], 2) . '%'
            : '₹' . number_format($coupon['discount_value'], 2);
        ?>
    </td>

    <td>₹<?php echo number_format($coupon['minimum_amount'], 2); ?></td>

    <td><?php echo htmlspecialchars($coupon['expiry_date'] ?? 'No expiry'); ?></td>

    <td>
        <?php echo (int)$coupon['usage_count']; ?> orders
    </td>

    <td>
        ₹<?php echo number_format($coupon['total_discount'], 2); ?>
    </td>

    <td><?php echo $coupon['active'] ? 'Active' : 'Inactive'; ?></td>

    <td>

        <a class="edit-btn"
           href="admin_edit_coupon.php?id=<?php echo (int)$coupon['id']; ?>">
           Edit
        </a>

        <form method="POST" class="inline">
            <input type="hidden" name="coupon_id"
                   value="<?php echo (int)$coupon['id']; ?>">

            <button type="submit" name="toggle_coupon" class="toggle-btn">
                <?php echo $coupon['active'] ? 'Deactivate' : 'Activate'; ?>
            </button>
        </form>

        <form method="POST" class="inline"
              onsubmit="return confirm('Delete this coupon?');">

            <input type="hidden" name="coupon_id"
                   value="<?php echo (int)$coupon['id']; ?>">

            <button type="submit" name="delete_coupon" class="delete-btn">
                Delete
            </button>
        </form>

    </td>
</tr>

<?php } ?>

<?php } else { ?>

<tr>
    <td colspan="9">No coupons available.</td>
</tr>

<?php } ?>

</table>
</div>
</div>

</div>

</body>
</html>
