
<?php
session_start();

$conn = new mysqli("localhost", "root", "", "shopease");

if ($conn->connect_error) {
    die("Database connection failed.");
}

$conn->set_charset("utf8mb4");

if (empty($_SESSION['cart']) && !isset($_GET['success'])) {
    header("Location: cart.php");
    exit;
}

$message = "";
$couponMessage = "";
$subtotal = 0;
$discount = 0;
$total = 0;
$couponCode = $_SESSION['coupon'] ?? "";

// Calculate subtotal from database prices
if (!empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $productId = (int)$item['id'];
        $quantity = (int)$item['quantity'];

        if ($quantity <= 0) {
            continue;
        }

        $stmt = $conn->prepare(
            "SELECT price FROM products WHERE id = ?"
        );
        $stmt->bind_param("i", $productId);
        $stmt->execute();

        $product = $stmt->get_result()->fetch_assoc();

        if ($product) {
            $subtotal += (float)$product['price'] * $quantity;
        }
    }
}

// Apply coupon
if ($_SERVER["REQUEST_METHOD"] === "POST" &&
    isset($_POST['apply_coupon'])) {

    $enteredCode = strtoupper(trim($_POST['coupon_code'] ?? ''));

    if ($enteredCode === "") {
        $couponMessage = "Please enter a coupon code.";
    } else {
        $stmt = $conn->prepare(
            "SELECT discount_type, discount_value,
                    minimum_amount, expiry_date
             FROM coupons
             WHERE code = ? AND active = 1"
        );

        $stmt->bind_param("s", $enteredCode);
        $stmt->execute();

        $coupon = $stmt->get_result()->fetch_assoc();

        if (!$coupon) {
            unset($_SESSION['coupon']);
            $couponCode = "";
            $couponMessage = "Invalid coupon code.";
        } elseif (
            $coupon['expiry_date'] !== null &&
            $coupon['expiry_date'] < date('Y-m-d')
        ) {
            unset($_SESSION['coupon']);
            $couponCode = "";
            $couponMessage = "Coupon expired.";
        } elseif ($subtotal < (float)$coupon['minimum_amount']) {
            unset($_SESSION['coupon']);
            $couponCode = "";
            $couponMessage = "Minimum purchase is ₹" .
                number_format($coupon['minimum_amount'], 2);
        } else {
            $_SESSION['coupon'] = $enteredCode;
            $couponCode = $enteredCode;
            $couponMessage = "Coupon applied successfully!";
        }
    }
}

// Remove coupon
if ($_SERVER["REQUEST_METHOD"] === "POST" &&
    isset($_POST['remove_coupon'])) {

    unset($_SESSION['coupon']);
    $couponCode = "";
    $couponMessage = "Coupon removed successfully.";
}

// Recalculate discount for saved coupon
if (!empty($_SESSION['coupon'])) {
    $couponCode = $_SESSION['coupon'];

    $stmt = $conn->prepare(
        "SELECT discount_type, discount_value,
                minimum_amount, expiry_date
         FROM coupons
         WHERE code = ? AND active = 1"
    );

    $stmt->bind_param("s", $couponCode);
    $stmt->execute();

    $coupon = $stmt->get_result()->fetch_assoc();

    if (
        !$coupon ||
        ($coupon['expiry_date'] !== null &&
         $coupon['expiry_date'] < date('Y-m-d')) ||
        $subtotal < (float)$coupon['minimum_amount']
    ) {
        unset($_SESSION['coupon']);
        $couponCode = "";
        $couponMessage = "Coupon is invalid or no longer eligible.";
    } else {
        if ($coupon['discount_type'] === 'percentage') {
            $discount = $subtotal *
                ((float)$coupon['discount_value'] / 100);
        } else {
            $discount = (float)$coupon['discount_value'];
        }

        $discount = min($discount, $subtotal);
    }
}

$total = max(0, $subtotal - $discount);

// Place order
if ($_SERVER["REQUEST_METHOD"] === "POST" &&
    isset($_POST['place_order'])) {

    $name = trim($_POST['customer_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $address = trim($_POST['address'] ?? '');

    if ($name === "" || $email === "" || $address === "") {
        $message = "Please fill in all fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Please enter a valid email.";
    } else {
        $conn->begin_transaction();

        try {
            $verifiedSubtotal = 0;
            $products = [];

            // Lock and validate products
            foreach ($_SESSION['cart'] as $item) {
                $productId = (int)$item['id'];
                $quantity = (int)$item['quantity'];

                if ($quantity <= 0) {
                    throw new Exception("Invalid quantity.");
                }

                $stockStmt = $conn->prepare(
                    "SELECT id, name, price, stock
                     FROM products
                     WHERE id = ? FOR UPDATE"
                );

                $stockStmt->bind_param("i", $productId);
                $stockStmt->execute();

                $product = $stockStmt->get_result()->fetch_assoc();

                if (!$product || $product['stock'] < $quantity) {
                    throw new Exception(
                        "Insufficient stock for " .
                        ($product['name'] ?? 'product')
                    );
                }

                $verifiedSubtotal +=
                    (float)$product['price'] * $quantity;

                $products[] = [
                    'product' => $product,
                    'quantity' => $quantity
                ];
            }

            // Validate coupon again during order
            $finalCoupon = null;
            $finalDiscount = 0;

            if (!empty($_SESSION['coupon'])) {
                $code = $_SESSION['coupon'];

                $couponStmt = $conn->prepare(
                    "SELECT discount_type, discount_value,
                            minimum_amount, expiry_date
                     FROM coupons
                     WHERE code = ? AND active = 1"
                );

                $couponStmt->bind_param("s", $code);
                $couponStmt->execute();

                $couponData = $couponStmt->get_result()->fetch_assoc();

                if (
                    $couponData &&
                    ($couponData['expiry_date'] === null ||
                     $couponData['expiry_date'] >= date('Y-m-d')) &&
                    $verifiedSubtotal >=
                        (float)$couponData['minimum_amount']
                ) {
                    if ($couponData['discount_type'] === 'percentage') {
                        $finalDiscount = $verifiedSubtotal *
                            ((float)$couponData['discount_value'] / 100);
                    } else {
                        $finalDiscount =
                            (float)$couponData['discount_value'];
                    }

                    $finalDiscount = min(
                        $finalDiscount,
                        $verifiedSubtotal
                    );

                    $finalCoupon = $code;
                }
            }

            $finalTotal = $verifiedSubtotal - $finalDiscount;

            // Insert order
            $orderStmt = $conn->prepare(
                "INSERT INTO orders
                 (customer_name, email, address, total, coupon_code, discount)
                 VALUES (?, ?, ?, ?, ?, ?)"
            );

            $orderStmt->bind_param(
                "sssdsd",
                $name,
                $email,
                $address,
                $finalTotal,
                $finalCoupon,
                $finalDiscount
            );

            $orderStmt->execute();
            $orderId = $conn->insert_id;

            // Insert order items and update stock
            foreach ($products as $entry) {
                $product = $entry['product'];
                $quantity = $entry['quantity'];

                $productId = (int)$product['id'];
                $productName = $product['name'];
                $price = (float)$product['price'];

                $itemStmt = $conn->prepare(
                    "INSERT INTO order_items
                     (order_id, product_id, product_name, price, quantity)
                     VALUES (?, ?, ?, ?, ?)"
                );

                $itemStmt->bind_param(
                    "iisdi",
                    $orderId,
                    $productId,
                    $productName,
                    $price,
                    $quantity
                );

                $itemStmt->execute();

                $updateStmt = $conn->prepare(
                    "UPDATE products
                     SET stock = stock - ?
                     WHERE id = ? AND stock >= ?"
                );

                $updateStmt->bind_param(
                    "iii",
                    $quantity,
                    $productId,
                    $quantity
                );

                $updateStmt->execute();

                if ($updateStmt->affected_rows !== 1) {
                    throw new Exception("Stock update failed.");
                }
            }

            $conn->commit();

            $_SESSION['cart'] = [];
            unset($_SESSION['coupon']);

            header("Location: checkout.php?success=" . $orderId);
            exit;

        } catch (Throwable $e) {
            $conn->rollback();
            $message = "Order failed: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>ShopEase Checkout</title>

<style>
* {
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #f3f4f6;
    padding: 30px;
}

.container {
    max-width: 600px;
    margin: auto;
    background: white;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 4px 15px rgba(0,0,0,.08);
}

h1 {
    text-align: center;
}

input, textarea {
    width: 100%;
    padding: 12px;
    margin: 10px 0 20px;
    border: 1px solid #ccc;
    border-radius: 6px;
}

button {
    width: 100%;
    padding: 14px;
    background: #111827;
    color: white;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    margin-top: 8px;
}

button:hover {
    background: #facc15;
    color: black;
}

.coupon-box {
    background: #f9fafb;
    padding: 18px;
    border-radius: 8px;
    margin: 20px 0;
}

.message {
    color: #dc2626;
}

.coupon-message {
    color: #047857;
}

.success {
    color: green;
    text-align: center;
}

.total {
    font-weight: bold;
    font-size: 20px;
}

a {
    display: inline-block;
    margin-top: 20px;
}
</style>
</head>

<body>

<div class="container">

<?php if (isset($_GET['success'])) { ?>

    <h1 class="success">Order Placed Successfully!</h1>

    <p>Order ID: <?php echo (int)$_GET['success']; ?></p>

    <p>Thank you for shopping with ShopEase.</p>

    <a href="index.php">Continue Shopping</a>

<?php } else { ?>

    <h1>Checkout</h1>

    <?php if ($message !== "") { ?>
        <p class="message">
            <?php echo htmlspecialchars($message); ?>
        </p>
    <?php } ?>

    <p>Subtotal: ₹<?php echo number_format($subtotal, 2); ?></p>
    <p>Discount: -₹<?php echo number_format($discount, 2); ?></p>

    <p class="total">
        Total: ₹<?php echo number_format($total, 2); ?>
    </p>

    <div class="coupon-box">
        <h3>Coupon</h3>

        <?php if ($couponMessage !== "") { ?>
            <p class="coupon-message">
                <?php echo htmlspecialchars($couponMessage); ?>
            </p>
        <?php } ?>

        <form method="POST">
            <label>Coupon Code</label>

            <input type="text"
                   name="coupon_code"
                   placeholder="WELCOME10"
                   value="<?php echo htmlspecialchars($couponCode); ?>">

            <button type="submit" name="apply_coupon">
                Apply Coupon
            </button>
        </form>

        <?php if (!empty($_SESSION['coupon'])) { ?>
            <form method="POST">
                <button type="submit" name="remove_coupon">
                    Remove Coupon
                </button>
            </form>
        <?php } ?>
    </div>

    <form method="POST">
        <label>Full Name</label>
        <input type="text" name="customer_name" required>

        <label>Email Address</label>
        <input type="email" name="email" required>

        <label>Delivery Address</label>
        <textarea name="address" rows="4" required></textarea>

        <button type="submit" name="place_order">
            Place Order
        </button>
    </form>

    <a href="cart.php">Back to Cart</a>

<?php } ?>

</div>

</body>
</html>
