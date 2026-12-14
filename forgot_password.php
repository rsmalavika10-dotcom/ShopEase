
<?php
session_start();

$conn = new mysqli("localhost", "root", "", "shopease");

if ($conn->connect_error) {
    die("Database connection failed");
}

$conn->set_charset("utf8mb4");

$message = "";
$resetLink = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST["email"] ?? "");

    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();

    $user = $stmt->get_result()->fetch_assoc();

    if ($user) {

        $token = bin2hex(random_bytes(32));
        $tokenHash = hash("sha256", $token);

        // Remove previous reset tokens for this email
        $delete = $conn->prepare(
            "DELETE FROM password_resets WHERE email = ?"
        );
        $delete->bind_param("s", $email);
        $delete->execute();

        // Let MariaDB calculate expiry time
        $insert = $conn->prepare(
            "INSERT INTO password_resets
             (email, token_hash, expires_at)
             VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 30 MINUTE))"
        );

        $insert->bind_param("ss", $email, $tokenHash);
        $insert->execute();

        $resetLink = "http://localhost:8000/reset_password.php?token="
                   . urlencode($token);

        $message = "Reset link generated successfully.";

    } else {

        $message = "Email address not found.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Forgot Password - ShopEase</title>

<style>
body {
    font-family: Arial;
    background: #f3f4f6;
    padding: 30px;
}

.box {
    max-width: 500px;
    margin: auto;
    background: white;
    padding: 30px;
    border-radius: 12px;
}

input, button {
    width: 100%;
    padding: 12px;
    margin: 12px 0;
    box-sizing: border-box;
}

button {
    background: #111827;
    color: white;
    border: 0;
    cursor: pointer;
}

a {
    color: #2563eb;
    word-break: break-word;
}
</style>
</head>

<body>

<div class="box">

<h2>Forgot Password</h2>

<p><?php echo htmlspecialchars($message); ?></p>

<?php if (!empty($resetLink)): ?>

<p>
Reset link (valid for 30 minutes):
</p>

<p>
<a href="<?php echo htmlspecialchars($resetLink, ENT_QUOTES); ?>">
Reset Password
</a>
</p>

<?php endif; ?>

<form method="POST">

<input type="email"
       name="email"
       placeholder="Enter your registered email"
       required>

<button type="submit">Generate Reset Link</button>

</form>

<a href="login.php">Back to Login</a>

</div>

</body>
</html>
