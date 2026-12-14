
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

$user_id = (int)$_SESSION["user_id"];
$message = "";

$product_id = (int)($_GET["product_id"] ?? $_POST["product_id"] ?? 0);

// Verify product exists
$stmt = $conn->prepare("SELECT name FROM products WHERE id = ?");
$stmt->bind_param("i", $product_id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$product) {
    die("Product not found");
}

// Submit review
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $rating = (int)($_POST["rating"] ?? 0);
    $review = trim($_POST["review"] ?? "");

    if ($rating < 1 || $rating > 5 || $review === "") {
        $message = "Please select rating and enter review.";
    } else {

        $stmt = $conn->prepare(
            "INSERT INTO reviews (user_id, product_id, rating, review)
             VALUES (?, ?, ?, ?)"
        );

        $stmt->bind_param(
            "iiis",
            $user_id,
            $product_id,
            $rating,
            $review
        );

        if ($stmt->execute()) {
            $message = "Review submitted successfully!";
        } else {
            $message = "Unable to submit review.";
        }

        $stmt->close();
    }
}

// Fetch reviews
$stmt = $conn->prepare(
    "SELECT reviews.rating, reviews.review, reviews.created_at, users.name
     FROM reviews
     JOIN users ON reviews.user_id = users.id
     WHERE reviews.product_id = ?
     ORDER BY reviews.id DESC"
);

$stmt->bind_param("i", $product_id);
$stmt->execute();
$reviews = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
<title>Product Reviews</title>

<style>
body {
    font-family: Arial;
    background: #f4f4f4;
    padding: 30px;
}

.container {
    max-width: 800px;
    margin: auto;
    background: white;
    padding: 25px;
    border-radius: 10px;
}

input, textarea, select, button {
    width: 100%;
    padding: 12px;
    margin: 10px 0;
    box-sizing: border-box;
}

button {
    background: #222;
    color: white;
    border: none;
    cursor: pointer;
}

.review {
    border-bottom: 1px solid #ddd;
    padding: 15px 0;
}

.message {
    color: green;
}
</style>
</head>

<body>

<div class="container">

<h1>Reviews</h1>

<h2><?php echo htmlspecialchars($product["name"]); ?></h2>

<p class="message"><?php echo htmlspecialchars($message); ?></p>

<h3>Write Your Review</h3>

<form method="POST">

<input type="hidden" name="product_id"
       value="<?php echo $product_id; ?>">

<label>Rating</label>

<select name="rating" required>
<option value="">Select Rating</option>
<option value="5">⭐⭐⭐⭐⭐ - Excellent</option>
<option value="4">⭐⭐⭐⭐ - Very Good</option>
<option value="3">⭐⭐⭐ - Good</option>
<option value="2">⭐⭐ - Fair</option>
<option value="1">⭐ - Poor</option>
</select>

<label>Your Review</label>

<textarea name="review" rows="5"
          placeholder="Write your review..."
          required></textarea>

<button type="submit">Submit Review</button>

</form>

<h2>Customer Reviews</h2>

<?php if ($reviews->num_rows > 0) { ?>

    <?php while ($row = $reviews->fetch_assoc()) { ?>

    <div class="review">

        <strong>
            <?php echo htmlspecialchars($row["name"]); ?>
        </strong>

        <p>
            <?php echo str_repeat("⭐", (int)$row["rating"]); ?>
        </p>

        <p>
            <?php echo nl2br(htmlspecialchars($row["review"])); ?>
        </p>

        <small><?php echo $row["created_at"]; ?></small>

    </div>

    <?php } ?>

<?php } else { ?>

<p>No reviews yet.</p>

<?php } ?>

<p><a href="index.php">Back to Store</a></p>

</div>

</body>
</html>
