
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
$message = "";

// Add product to wishlist
if (isset($_GET["add"])) {
    $product_id = (int)$_GET["add"];

    $stmt = $conn->prepare(
        "INSERT IGNORE INTO wishlist (user_id, product_id)
         SELECT ?, id FROM products WHERE id = ?"
    );

    $stmt->bind_param("ii", $user_id, $product_id);
    $stmt->execute();
    $stmt->close();

    header("Location: wishlist.php");
    exit();
}

// Remove product from wishlist
if (isset($_GET["remove"])) {
    $product_id = (int)$_GET["remove"];

    $stmt = $conn->prepare(
        "DELETE FROM wishlist WHERE user_id = ? AND product_id = ?"
    );

    $stmt->bind_param("ii", $user_id, $product_id);
    $stmt->execute();
    $stmt->close();

    header("Location: wishlist.php");
    exit();
}

// Get wishlist products
$stmt = $conn->prepare(
    "SELECT products.*
     FROM wishlist
     JOIN products ON wishlist.product_id = products.id
     WHERE wishlist.user_id = ?
     ORDER BY wishlist.created_at DESC"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();
$products = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>My Wishlist - ShopEase</title>

<style>
body {
    font-family: Arial, sans-serif;
    background: #f5f6fa;
    margin: 0;
    padding: 30px;
}

h1 {
    text-align: center;
}

.container {
    max-width: 1000px;
    margin: auto;
}

.products {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 20px;
    margin-top: 30px;
}

.card {
    background: white;
    padding: 20px;
    border-radius: 10px;
    text-align: center;
    box-shadow: 0 3px 10px #ddd;
}

.card img {
    width: 100%;
    height: 170px;
    object-fit: contain;
}

.price {
    color: #0984e3;
    font-weight: bold;
    font-size: 20px;
}

a {
    display: inline-block;
    padding: 10px 15px;
    margin: 6px;
    text-decoration: none;
    border-radius: 5px;
    color: white;
    background: #0984e3;
}

.remove {
    background: #e84393;
}

.back {
    background: #222;
}
</style>
</head>

<body>

<div class="container">

<h1>❤️ My Wishlist</h1>

<a class="back" href="index.php">Continue Shopping</a>

<div class="products">

<?php if ($products->num_rows > 0) { ?>

    <?php while ($product = $products->fetch_assoc()) { ?>

    <div class="card">

        <img
            src="images/<?php echo htmlspecialchars($product["image"] ?? ""); ?>"
            alt="<?php echo htmlspecialchars($product["name"]); ?>"
        >

        <h3><?php echo htmlspecialchars($product["name"]); ?></h3>

        <p><?php echo htmlspecialchars($product["description"] ?? ""); ?></p>

        <p class="price">
            ₹<?php echo number_format((float)$product["price"], 2); ?>
        </p>

        <?php if ((int)$product["stock"] > 0) { ?>

            <a href="cart.php?add=<?php echo (int)$product["id"]; ?>">
                Add to Cart
            </a>

        <?php } else { ?>

            <p>Out of Stock</p>

        <?php } ?>

        <a class="remove"
           href="wishlist.php?remove=<?php echo (int)$product["id"]; ?>"
           onclick="return confirm('Remove this product from wishlist?')">
            Remove
        </a>

    </div>

    <?php } ?>

<?php } else { ?>

    <p>Your wishlist is empty.</p>

<?php } ?>

</div>
</div>

</body>
</html>
