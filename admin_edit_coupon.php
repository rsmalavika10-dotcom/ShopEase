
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

$couponId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$couponId) {
    die("Invalid coupon ID.");
}

// Fetch coupon
$stmt = $conn->prepare("SELECT * FROM coupons WHERE id = ?");
$stmt->bind_param("i", $couponId);
$stmt->execute();

$result = $stmt->get_result();
$coupon = $result->fetch_assoc();
$stmt->close();

if (!$coupon) {
    die("Coupon not found.");
}

// Update coupon
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["update_coupon"])) {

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
        ($type === "percentage" && $value > 100) ||
        $expiry === ""
    ) {
        $message = "Please enter valid coupon details.";
    } else {

        $stmt = $conn->prepare(
            "UPDATE coupons
             SET code = ?, discount_type = ?, discount_value = ?,
                 minimum_amount = ?, expiry_date = ?, active = ?
             WHERE id = ?"
        );

        $stmt->bind_param(
            "ssddsii",
            $code,
            $type,
            $value,
            $minimum,
            $expiry,
            $active,
            $couponId
        );

        if ($stmt->execute()) {
            $message = "Coupon updated successfully!";

            $stmt->close();

            // Refresh coupon information
            $stmt = $conn->prepare("SELECT * FROM coupons WHERE id = ?");
            $stmt->bind_param("i", $couponId);
            $stmt->execute();

            $coupon = $stmt->get_result()->fetch_assoc();
            $stmt->close();
        } else {
            if ($conn->errno == 1062) {
                $message = "Coupon code already exists.";
            } else {
                $message = "Unable to update coupon.";
            }

            $stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Edit Coupon | ShopEase</title>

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
    flex-wrap: wrap;
}

header a {
    color: white;
    text-decoration: none;
    margin-left: 15px;
}

.container {
    max-width: 650px;
    margin: 40px auto;
    background: white;
    padding: 30px;
    border-radius: 10px;
    box-shadow: 0 3px 12px #ddd;
}

label {
    display: block;
    margin-top: 15px;
    font-weight: bold;
}

input, select {
    width: 100%;
    padding: 12px;
    margin-top: 7px;
    border: 1px solid #ccc;
    border-radius: 5px;
}

.checkbox {
    width: auto;
}

button {
    margin-top: 20px;
    padding: 12px 20px;
    background: #0984e3;
    color: white;
    border: none;
    border-radius: 5px;
    cursor: pointer;
}

.message {
    color: #0984e3;
    font-weight: bold;
}
</style>
</head>

<body>

<header>
    <h2>ShopEase Admin</h2>
    <nav>
        <a href="admin_dashboard.php">Dashboard</a>
        <a href="admin_coupons.php">Manage Coupons</a>
        <a href="admin_logout.php">Logout</a>
    </nav>
</header>

<div class="container">

<h1>Edit Coupon</h1>

<p class="message">
<?php echo htmlspecialchars($message); ?>
</p>

<form method="POST">

<label>Coupon Code</label>
<input type="text"
       name="code"
       required
       value="<?php echo htmlspecialchars($coupon["code"]); ?>">

<label>Discount Type</label>
<select name="discount_type" required>
    <option value="percentage"
        <?php if ($coupon["discount_type"] === "percentage") echo "selected"; ?>>
        Percentage
    </option>

    <option value="fixed"
        <?php if ($coupon["discount_type"] === "fixed") echo "selected"; ?>>
        Fixed Amount
    </option>
</select>

<label>Discount Value</label>
<input type="number"
       name="discount_value"
       step="0.01"
       min="0.01"
       max="100"
       required
       value="<?php echo htmlspecialchars($coupon["discount_value"]); ?>">

<label>Minimum Order Amount</label>
<input type="number"
       name="minimum_amount"
       step="0.01"
       min="0"
       required
       value="<?php echo htmlspecialchars($coupon["minimum_amount"]); ?>">

<label>Expiry Date</label>
<input type="date"
       name="expiry_date"
       required
       value="<?php echo htmlspecialchars($coupon["expiry_date"]); ?>">

<label>
    <input class="checkbox"
           type="checkbox"
           name="active"
           value="1"
           <?php if ($coupon["active"]) echo "checked"; ?>>
    Active Coupon
</label>

<button type="submit" name="update_coupon">
    Update Coupon
</button>

</form>

</div>

</body>
</html>
