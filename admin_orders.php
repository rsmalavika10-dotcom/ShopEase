
<?php
session_start();

if (!isset($_SESSION["admin_id"])) {
    header("Location: admin_login.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "shopease");

if ($conn->connect_error) {
    die("Database connection failed");
}

$conn->set_charset("utf8mb4");

$message = "";

$allowed_status = [
    "Pending",
    "Processing",
    "Shipped",
    "Delivered",
    "Cancelled"
];

// Update order status
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $order_id = filter_input(
        INPUT_POST,
        "order_id",
        FILTER_VALIDATE_INT
    );

    $status = $_POST["status"] ?? "";

    if ($order_id && in_array($status, $allowed_status, true)) {

        $check = $conn->prepare(
            "SELECT id FROM orders WHERE id = ?"
        );

        $check->bind_param("i", $order_id);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {

            $stmt = $conn->prepare(
                "UPDATE orders SET status = ? WHERE id = ?"
            );

            $stmt->bind_param("si", $status, $order_id);

            if ($stmt->execute()) {
                $message = "Order status updated successfully!";
            } else {
                $message = "Unable to update order status.";
            }

            $stmt->close();

        } else {
            $message = "Order not found.";
        }

        $check->close();

    } else {
        $message = "Invalid order status or order ID.";
    }
}

// Search and filter
$search = trim($_GET["search"] ?? "");
$filterStatus = $_GET["status"] ?? "";

$sql = "SELECT * FROM orders WHERE 1=1";
$params = [];
$types = "";

if ($search !== "") {

    $sql .= " AND (customer_name LIKE ? OR email LIKE ? OR id = ?)";

    $searchLike = "%" . $search . "%";
    $searchId = ctype_digit($search) ? (int)$search : 0;

    $params[] = $searchLike;
    $params[] = $searchLike;
    $params[] = $searchId;

    $types .= "ssi";
}

if (in_array($filterStatus, $allowed_status, true)) {

    $sql .= " AND status = ?";

    $params[] = $filterStatus;
    $types .= "s";
}

$sql .= " ORDER BY id DESC";

$stmt = $conn->prepare($sql);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();

$result = $stmt->get_result();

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
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>Manage Orders - ShopEase</title>

<style>

* {
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    background: #f4f4f4;
    padding: 25px;
    margin: 0;
}

h1 {
    text-align: center;
}

.top-link {
    display: inline-block;
    margin-bottom: 20px;
    text-decoration: none;
    color: #0984e3;
}

.message {
    text-align: center;
    color: #008000;
    font-weight: bold;
}

.filters {
    background: white;
    padding: 20px;
    border-radius: 8px;
    margin-bottom: 20px;
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.filters input,
.filters select,
.filters button {
    padding: 10px;
}

.filters button {
    background: #0984e3;
    color: white;
    border: none;
    cursor: pointer;
}

table {
    width: 100%;
    background: white;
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

select, button {
    padding: 8px;
}

.update-btn {
    background: #28a745;
    color: white;
    border: none;
    cursor: pointer;
    border-radius: 4px;
}

.status {
    display: inline-block;
    padding: 6px 10px;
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

.view-link {
    color: #0984e3;
    text-decoration: none;
}

@media(max-width:900px) {

    body {
        padding: 10px;
    }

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

<h1>Manage Orders</h1>

<a class="top-link" href="admin_dashboard.php">
    ← Back to Dashboard
</a>

<p class="message">
    <?php echo htmlspecialchars($message); ?>
</p>

<form method="GET" class="filters">

    <input
        type="text"
        name="search"
        placeholder="Search customer, email or order ID"
        value="<?php echo htmlspecialchars($search); ?>"
    >

    <select name="status">

        <option value="">All Statuses</option>

        <?php foreach ($allowed_status as $option) { ?>

            <option
                value="<?php echo htmlspecialchars($option); ?>"
                <?php echo $filterStatus === $option ? "selected" : ""; ?>
            >

                <?php echo htmlspecialchars($option); ?>

            </option>

        <?php } ?>

    </select>

    <button type="submit">
        Search / Filter
    </button>

    <a href="admin_orders.php">
        Clear
    </a>

</form>

<div style="overflow-x:auto">

<table>

<tr>
    <th>Order ID</th>
    <th>Customer</th>
    <th>Email</th>
    <th>Total</th>
    <th>Date</th>
    <th>Status</th>
    <th>Update Status</th>
    <th>Details</th>
</tr>

<?php if ($result && $result->num_rows > 0) { ?>

    <?php while ($order = $result->fetch_assoc()) { ?>

    <tr>

        <td>
            <?php echo (int)$order["id"]; ?>
        </td>

        <td>
            <?php echo htmlspecialchars($order["customer_name"]); ?>
        </td>

        <td>
            <?php echo htmlspecialchars($order["email"]); ?>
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

        <td>

            <form method="POST">

                <input
                    type="hidden"
                    name="order_id"
                    value="<?php echo (int)$order["id"]; ?>"
                >

                <select name="status">

                    <?php foreach ($allowed_status as $option) { ?>

                        <option
                            value="<?php echo htmlspecialchars($option); ?>"
                            <?php
                            if ($order["status"] === $option) {
                                echo "selected";
                            }
                            ?>
                        >

                            <?php echo htmlspecialchars($option); ?>

                        </option>

                    <?php } ?>

                </select>

                <button class="update-btn" type="submit">
                    Update
                </button>

            </form>

        </td>

        <td>

            <a
                class="view-link"
                href="admin_order_details.php?id=<?php echo (int)$order["id"]; ?>"
            >
                View
            </a>

        </td>

    </tr>

    <?php } ?>

<?php } else { ?>

    <tr>

        <td colspan="8">
            No matching orders found.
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
