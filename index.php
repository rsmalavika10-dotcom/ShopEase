
<?php
session_start();

$conn = new mysqli("localhost", "root", "", "shopease");

if ($conn->connect_error) {
    die("Database connection failed");
}

$conn->set_charset("utf8mb4");

// Cart count
$cartCount = 0;

if (isset($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $cartCount += (int)$item['quantity'];
    }
}

// Search and category filters
$search = trim($_GET['search'] ?? '');
$categoryId = filter_input(INPUT_GET, 'category', FILTER_VALIDATE_INT);

if (!$categoryId || $categoryId < 1) {
    $categoryId = 0;
}

// Fetch categories
$categories = $conn->query(
    "SELECT id, name FROM categories ORDER BY name ASC"
);

// Product query
$sql = "SELECT p.*, c.name AS category_name
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        WHERE 1=1";

if ($search !== '') {
    $sql .= " AND (p.name LIKE ? OR p.description LIKE ?)";
}

if ($categoryId > 0) {
    $sql .= " AND p.category_id = ?";
}

$sql .= " ORDER BY p.id DESC";

$stmt = $conn->prepare($sql);

if ($search !== '' && $categoryId > 0) {
    $keyword = "%" . $search . "%";
    $stmt->bind_param("ssi", $keyword, $keyword, $categoryId);
} elseif ($search !== '') {
    $keyword = "%" . $search . "%";
    $stmt->bind_param("ss", $keyword, $keyword);
} elseif ($categoryId > 0) {
    $stmt->bind_param("i", $categoryId);
}

$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>ShopEase - Online Shopping</title>

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    background: #f5f6fa;
    color: #222;
    line-height: 1.6;
}

/* Header */

header {
    background: #1e272e;
    color: white;
    padding: 18px 6%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
}

header h1 {
    color: #00d2d3;
    font-size: 28px;
}

nav {
    display: flex;
    align-items: center;
    gap: 18px;
    flex-wrap: wrap;
}

nav a {
    color: white;
    text-decoration: none;
    font-size: 15px;
    transition: 0.3s;
}

nav a:hover {
    color: #00d2d3;
}

/* Hero */

.hero {
    text-align: center;
    padding: 75px 20px;
    background: linear-gradient(135deg, #00d2d3, #0984e3);
    color: white;
}

.hero h2 {
    font-size: clamp(26px, 4vw, 42px);
    margin-bottom: 12px;
}

.hero p {
    font-size: 17px;
}

/* Products */

.products {
    padding: 45px 6%;
    max-width: 1500px;
    margin: auto;
}

.products h2 {
    text-align: center;
    margin-bottom: 30px;
    font-size: 30px;
}

/* Search */

.search-form {
    display: flex;
    justify-content: center;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 35px;
}

.search-form input,
.search-form select {
    padding: 13px;
    width: 240px;
    max-width: 100%;
    border: 1px solid #ccc;
    border-radius: 6px;
    background: white;
    font-size: 15px;
}

.search-form button,
.reset-btn {
    padding: 13px 20px;
    background: #0984e3;
    color: white;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    text-decoration: none;
    font-size: 15px;
    transition: 0.3s;
}

.search-form button:hover {
    background: #0769b2;
}

.reset-btn {
    background: #636e72;
}

/* Product grid */

.product-container {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 25px;
}

.product-card {
    background: white;
    padding: 20px;
    border-radius: 12px;
    text-align: center;
    box-shadow: 0 4px 12px rgba(0,0,0,0.08);
    transition: transform 0.3s, box-shadow 0.3s;
    overflow-wrap: anywhere;
}

.product-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 20px rgba(0,0,0,0.12);
}

.product-card img {
    width: 100%;
    height: 190px;
    object-fit: contain;
    margin-bottom: 15px;
}

.product-card h3 {
    margin-bottom: 10px;
    font-size: 19px;
}

.product-card p {
    margin-bottom: 12px;
    color: #555;
}

.category-label {
    display: inline-block;
    padding: 6px 12px;
    background: #eaf5ff;
    color: #0984e3 !important;
    border-radius: 20px;
    font-size: 13px;
}

.price {
    font-size: 21px;
    font-weight: bold;
    color: #0984e3 !important;
}

/* Buttons */

.add-btn,
.review-btn,
.wish-btn {
    display: inline-block;
    margin-top: 12px;
    padding: 11px 15px;
    color: white;
    text-decoration: none;
    border-radius: 6px;
    transition: 0.3s;
}

.add-btn {
    background: #00b894;
}

.review-btn {
    background: #0984e3;
}

.wish-btn {
    background: #e84393;
}

.add-btn:hover,
.review-btn:hover,
.wish-btn:hover {
    opacity: 0.85;
}

/* Empty results */

.no-products {
    text-align: center;
    grid-column: 1 / -1;
    padding: 40px 20px;
    background: white;
    border-radius: 10px;
}

/* Footer */

footer {
    background: #1e272e;
    color: white;
    text-align: center;
    padding: 22px;
    margin-top: 40px;
}

/* Tablet */

@media (max-width: 1100px) {

    .product-container {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }

}

/* Small tablet */

@media (max-width: 800px) {

    header {
        flex-direction: column;
        text-align: center;
    }

    nav {
        justify-content: center;
    }

    .product-container {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .products {
        padding: 35px 4%;
    }

}

/* Mobile */

@media (max-width: 550px) {

    header {
        padding: 20px 15px;
    }

    header h1 {
        font-size: 25px;
    }

    nav {
        gap: 12px;
    }

    nav a {
        font-size: 14px;
    }

    .hero {
        padding: 50px 15px;
    }

    .hero p {
        font-size: 15px;
    }

    .products {
        padding: 30px 15px;
    }

    .products h2 {
        font-size: 25px;
    }

    .search-form {
        flex-direction: column;
        align-items: stretch;
    }

    .search-form input,
    .search-form select,
    .search-form button,
    .reset-btn {
        width: 100%;
    }

    .product-container {
        grid-template-columns: 1fr;
        gap: 20px;
    }

    .product-card {
        padding: 18px;
    }

    .product-card img {
        height: 210px;
    }

}

</style>
</head>

<body>

<header>

    <h1>ShopEase</h1>

    <nav>

        <a href="index.php">Home</a>

        <a href="cart.php">
            🛒 Cart (<?php echo $cartCount; ?>)
        </a>

        <?php if (isset($_SESSION['user_id'])) { ?>

            <a href="account.php">My Account</a>
            <a href="wishlist.php">❤️ Wishlist</a>
            <a href="logout.php">Logout</a>

        <?php } else { ?>

            <a href="login.php">Login</a>
            <a href="register.php">Register</a>

        <?php } ?>

    </nav>

</header>

<section class="hero">

    <h2>Welcome to ShopEase</h2>

    <p>Discover amazing products at affordable prices.</p>

</section>

<section class="products">

<h2>Our Products</h2>

<form method="GET" class="search-form">

    <input
        type="text"
        name="search"
        placeholder="Search products..."
        value="<?php echo htmlspecialchars($search); ?>"
    >

    <select name="category">

        <option value="">All Categories</option>

        <?php if ($categories): ?>

            <?php while ($category = $categories->fetch_assoc()) { ?>

                <option
                    value="<?php echo (int)$category['id']; ?>"
                    <?php echo $categoryId === (int)$category['id'] ? 'selected' : ''; ?>
                >
                    <?php echo htmlspecialchars($category['name']); ?>
                </option>

            <?php } ?>

        <?php endif; ?>

    </select>

    <button type="submit">Search / Filter</button>

    <a href="index.php" class="reset-btn">Reset</a>

</form>

<div class="product-container">

<?php if ($result && $result->num_rows > 0) { ?>

    <?php while ($product = $result->fetch_assoc()) { ?>

        <div class="product-card">

            <img
                src="images/<?php echo htmlspecialchars($product['image'] ?? ''); ?>"
                alt="<?php echo htmlspecialchars($product['name']); ?>"
                loading="lazy"
            >

            <h3>
                <?php echo htmlspecialchars($product['name']); ?>
            </h3>

            <?php if (!empty($product['category_name'])) { ?>

                <p class="category-label">
                    <?php echo htmlspecialchars($product['category_name']); ?>
                </p>

            <?php } ?>

            <p>
                <?php echo htmlspecialchars($product['description'] ?? ''); ?>
            </p>

            <p class="price">
                ₹<?php echo number_format((float)$product['price'], 2); ?>
            </p>

            <p>
                Stock: <?php echo (int)$product['stock']; ?>
            </p>

            <?php
            $ratingStmt = $conn->prepare(
                "SELECT AVG(rating) AS average_rating,
                        COUNT(*) AS review_count
                 FROM reviews
                 WHERE product_id = ?"
            );

            $ratingStmt->bind_param("i", $product['id']);
            $ratingStmt->execute();

            $ratingData = $ratingStmt->get_result()->fetch_assoc();
            $ratingStmt->close();

            $averageRating = $ratingData['average_rating'];
            $reviewCount = (int)$ratingData['review_count'];
            ?>

            <?php if ($reviewCount > 0) { ?>

                <p>
                    ⭐ <?php echo number_format((float)$averageRating, 1); ?>/5
                    (<?php echo $reviewCount; ?> reviews)
                </p>

            <?php } else { ?>

                <p>No reviews yet</p>

            <?php } ?>

            <?php if ((int)$product['stock'] > 0) { ?>

                <a
                    href="cart.php?add=<?php echo (int)$product['id']; ?>"
                    class="add-btn"
                >
                    Add to Cart
                </a>

            <?php } else { ?>

                <p>Out of Stock</p>

            <?php } ?>

            <br>

            <a
                href="review.php?product_id=<?php echo (int)$product['id']; ?>"
                class="review-btn"
            >
                View Reviews
            </a>

            <?php if (isset($_SESSION['user_id'])) { ?>

                <br>

                <a
                    href="wishlist.php?add=<?php echo (int)$product['id']; ?>"
                    class="wish-btn"
                >
                    ❤️ Add to Wishlist
                </a>

            <?php } ?>

        </div>

    <?php } ?>

<?php } else { ?>

    <div class="no-products">

        <h3>No products found.</h3>

        <p>Try another search or category.</p>

    </div>

<?php } ?>

</div>

</section>

<footer>

    <p>&copy; 2026 ShopEase. All rights reserved.</p>

</footer>

</body>
</html>

<?php
$stmt->close();
$conn->close();
?>
