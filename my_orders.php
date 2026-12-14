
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

$conn->set_charset("utf8mb4");

$user_id = (int)$_SESSION["user_id"];

// Get logged-in user's email
$stmt = $conn->prepare("SELECT email FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();

$user_result = $stmt->get_result();
$user = $user_result->fetch_assoc();

$stmt->close();

if (!$user) {
    die("User not found");
}

// Fetch orders belonging to this customer
$stmt = $conn->prepare(
    "SELECT id, total, order_date, status
     FROM orders
     WHERE email = ?
     ORDER BY id DESC"
);

$stmt->bind_param("s", $user["email"]);
$stmt->execute();

$orders = $stmt->get_result();

// Status badge class
function statusClass($status) {
    switch ($status) {
        case "Pending":
            return "pending";
        case "Processing":
            return "processing";
        case "Shipped":
            return "shipped";
        case "Delivered":
            return "delivered";
        case "Cancelled":
            return "cancelled";
        default:
            return "unknown";
    }
}

// Progress step
function progressStep($status) {
    switch ($status) {
        case "Pending":
            return 1;
        case "Processing":
            return 2;
        case "Shipped":
            return 3;
        case "Delivered":
            return 4;
        default:
            return 0;
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>My Orders - ShopEase</title>

<style>

* {
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    background: #f4f4f4;
    padding: 30px;
    margin: 0;
}

h1 {
    text-align: center;
    color: #222;
}

.back-link {
    display: inline-block;
    margin-bottom: 20px;
    color: #0984e3;
    text-decoration: none;
}

table {
    width: 100%;
    background: white;
    border-collapse: collapse;
}

th, td {
    padding: 15px;
    border: 1px solid #ddd;
    text-align: center;
}

th {
    background: #222;
    color: white;
}

.status {
    display: inline-block;
    padding: 7px 12px;
    border-radius: 5px;
    font-weight: bold;
}

.pending {
    background: #fff3cd;
    color: #856404;
}

.processing {
    background: #cce5ff;
    color: #004085;
}

.shipped {
    background: #e2d5f8;
    color: #54278f;
}

.delivered {
    background: #d4edda;
    color: #155724;
}

.cancelled {
    background: #f8d7da;
    color: #721c24;
}

.unknown {
    background: #eee;
    color: #333;
}

.details-link {
    color: #0984e3;
    text-decoration: none;
}

.tracking {
    min-width: 220px;
    padding: 10px 5px;
}

.steps {
    display: flex;
    justify-content: space-between;
    align-items: center;
    position: relative;
    margin: 10px 0;
}

.steps::before {
    content: "";
    position: absolute;
    top: 12px;
    left: 10%;
    right: 10%;
    height: 4px;
    background: #ddd;
    z-index: 0;
}

.step {
    position: relative;
    z-index: 1;
    text-align: center;
    width: 25%;
    font-size: 11px;
    color: #888;
}

.circle {
    width: 25px;
    height: 25px;
    border-radius: 50%;
    background: #ddd;
    color: #555;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 5px;
    font-weight: bold;
}

.step.active .circle {
    background: #00b894;
    color: white;
}

.step.active {
    color: #008b6b;
    font-weight: bold;
}

.cancel-message {
    color: #d63031;
    font-weight: bold;
}

@media(max-width:800px) {

    body {
        padding: 10px;
    }

    table {
        font-size: 12px;
    }

    th, td {
        padding: 8px;
    }
}

</style>

</head>

<body>

<h1>My Orders</h1>

<p>
    <a class="back-link" href="index.php">
        ← Back to Store
    </a>
</p>

<div style="overflow-x:auto">

<table>

<tr>
    <th>Order ID</th>
    <th>Total</th>
    <th>Order Date</th>
    <th>Status</th>
    <th>Order Progress</th>
    <th>Details</th>
</tr>

<?php if ($orders->num_rows > 0) { ?>

    <?php while ($order = $orders->fetch_assoc()) { ?>

    <?php $step = progressStep($order["status"]); ?>

    <tr>

        <td>
            #<?php echo (int)$order["id"]; ?>
        </td>

        <td>
            ₹<?php echo number_format((float)$order["total"], 2); ?>
        </td>

        <td>
            <?php echo htmlspecialchars($order["order_date"]); ?>
        </td>

        <td>

            <span class="status <?php echo statusClass($order["status"]); ?>">

                <?php echo htmlspecialchars($order["status"]); ?>

            </span>

        </td>

        <td class="tracking">

            <?php if ($order["status"] === "Cancelled") { ?>

                <p class="cancel-message">
                    ✖ Order Cancelled
                </p>

            <?php } elseif ($step > 0) { ?>

                <div class="steps">

                    <?php
                    $labels = [
                        1 => "Pending",
                        2 => "Processing",
                        3 => "Shipped",
                        4 => "Delivered"
                    ];
                    ?>

                    <?php foreach ($labels as $number => $label) { ?>

                        <div class="step <?php echo $number <= $step ? "active" : ""; ?>">

                            <div class="circle">
                                <?php echo $number <= $step ? "✓" : $number; ?>
                            </div>

                            <?php echo $label; ?>

                        </div>

                    <?php } ?>

                </div>

            <?php } else { ?>

                <p>Status unavailable</p>

            <?php } ?>

        </td>

        <td>

            <a class="details-link"
               href="order_details.php?id=<?php echo (int)$order["id"]; ?>">

                View Details

            </a>

        </td>

    </tr>

    <?php } ?>

<?php } else { ?>

    <tr>

        <td colspan="6">
            You have not placed any orders yet.
        </td>

    </tr>

<?php } ?>

</table>

</div>

</body>
</html>

<?php
$stmt->close();
$conn->close();
?>
