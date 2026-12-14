
<?php
session_start();

$conn = new mysqli("localhost", "root", "", "shopease");

if ($conn->connect_error) {
    die("Database connection failed");
}

$conn->set_charset("utf8mb4");

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Add product
if (isset($_GET['add'])) {
    $id = (int)$_GET['add'];

    $stmt = $conn->prepare("SELECT id, name, price, stock FROM products WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();

    $product = $stmt->get_result()->fetch_assoc();

    if ($product && $product['stock'] > 0) {
        if (isset($_SESSION['cart'][$id])) {
            if ($_SESSION['cart'][$id]['quantity'] < $product['stock']) {
                $_SESSION['cart'][$id]['quantity']++;
            }
        } else {
            $_SESSION['cart'][$id] = [
                'id' => $product['id'],
                'name' => $product['name'],
                'price' => $product['price'],
                'quantity' => 1,
                'stock' => $product['stock']
            ];
        }
    }

    header("Location: cart.php");
    exit;
}

// Increase quantity
if (isset($_GET['increase'])) {
    $id = (int)$_GET['increase'];

    if (isset($_SESSION['cart'][$id])) {
        if ($_SESSION['cart'][$id]['quantity'] < $_SESSION['cart'][$id]['stock']) {
            $_SESSION['cart'][$id]['quantity']++;
        }
    }

    header("Location: cart.php");
    exit;
}

// Decrease quantity
if (isset($_GET['decrease'])) {
    $id = (int)$_GET['decrease'];

    if (isset($_SESSION['cart'][$id])) {
        $_SESSION['cart'][$id]['quantity']--;

        if ($_SESSION['cart'][$id]['quantity'] <= 0) {
            unset($_SESSION['cart'][$id]);
        }
    }

    header("Location: cart.php");
    exit;
}

// Remove product
if (isset($_GET['remove'])) {
    $id = (int)$_GET['remove'];
    unset($_SESSION['cart'][$id]);

    header("Location: cart.php");
    exit;
}

$total = 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>ShopEase Cart</title>

<style>
body {
    font-family: Arial;
    background: #f3f4f6;
    padding: 30px;
}

.cart {
    max-width: 750px;
    margin: auto;
    background: white;
    padding: 25px;
    border-radius: 12px;
}

.item {
    border-bottom: 1px solid #ddd;
    padding: 20px 0;
}

a {
    text-decoration: none;
    margin: 8px;
    color: #2563eb;
}

.quantity a {
    background: #e5e7eb;
    padding: 8px 12px;
    border-radius: 5px;
}

.remove {
    color: red;
}

.total {
    font-size: 25px;
    color: green;
}
</style>
</head>

<body>

<div class="cart">

<h1>🛒 My Shopping Cart</h1>

<?php if (empty($_SESSION['cart'])) { ?>

    <p>Your cart is empty.</p>

<?php } else { ?>

    <?php foreach ($_SESSION['cart'] as $item) { ?>

        <div class="item">

            <h3><?php echo htmlspecialchars($item['name']); ?></h3>

            <p>Price: ₹<?php echo number_format($item['price'], 2); ?></p>

            <div class="quantity">
                Quantity:

                <a href="cart.php?decrease=<?php echo $item['id']; ?>">−</a>

                <?php echo $item['quantity']; ?>

                <a href="cart.php?increase=<?php echo $item['id']; ?>">+</a>
            </div>

            <p>
                Subtotal:
                ₹<?php echo number_format($item['price'] * $item['quantity'], 2); ?>
            </p>

            <a class="remove" href="cart.php?remove=<?php echo $item['id']; ?>">
                Remove
            </a>

        </div>

        <?php
        $total += $item['price'] * $item['quantity'];
        ?>

    <?php } ?>

    <h2 class="total">
        Total: ₹<?php echo number_format($total, 2); ?>
    </h2>

    <a href="checkout.php">Proceed to Checkout</a>

<?php } ?>

<br><br>
<a href="index.php">← Continue Shopping</a>

</div>

</body>
</html>
