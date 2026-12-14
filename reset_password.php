
<?php
session_start();

$conn = new mysqli("localhost", "root", "", "shopease");

if ($conn->connect_error) {
    die("Database connection failed");
}

$conn->set_charset("utf8mb4");

$message = "";
$token = $_GET["token"] ?? $_POST["token"] ?? "";
$email = "";
$validToken = false;

if (preg_match('/^[a-f0-9]{64}$/', $token)) {

    $tokenHash = hash("sha256", $token);

    $stmt = $conn->prepare(
        "SELECT email
         FROM password_resets
         WHERE token_hash = ?
         AND expires_at > NOW()
         LIMIT 1"
    );

    $stmt->bind_param("s", $tokenHash);
    $stmt->execute();

    $reset = $stmt->get_result()->fetch_assoc();

    if ($reset) {
        $validToken = true;
        $email = $reset["email"];
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $password = $_POST["password"] ?? "";
    $confirmPassword = $_POST["confirm_password"] ?? "";

    if (!$validToken) {

        $message = "Reset link invalid or expired. Generate a new link.";

    } elseif (strlen($password) < 8) {

        $message = "Password must contain at least 8 characters.";

    } elseif ($password !== $confirmPassword) {

        $message = "Passwords do not match.";

    } else {

        $hashedPassword = password_hash(
            $password,
            PASSWORD_DEFAULT
        );

        $conn->begin_transaction();

        try {

            $update = $conn->prepare(
                "UPDATE users SET password = ? WHERE email = ?"
            );

            $update->bind_param("ss", $hashedPassword, $email);
            $update->execute();

            if ($update->affected_rows !== 1) {
                throw new Exception("Password update failed");
            }

            $delete = $conn->prepare(
                "DELETE FROM password_resets WHERE token_hash = ?"
            );

            $delete->bind_param("s", $tokenHash);
            $delete->execute();

            $conn->commit();

            $message = "Password updated successfully!";

            $validToken = false;

        } catch (Throwable $e) {

            $conn->rollback();

            $message = "Unable to update password. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Reset Password - ShopEase</title>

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
}
</style>
</head>

<body>

<div class="box">

<h2>Reset Password</h2>

<p><?php echo htmlspecialchars($message); ?></p>

<?php if ($validToken): ?>

<form method="POST">

<input type="hidden"
       name="token"
       value="<?php echo htmlspecialchars($token, ENT_QUOTES); ?>">

<input type="password"
       name="password"
       placeholder="New Password (minimum 8 characters)"
       minlength="8"
       required>

<input type="password"
       name="confirm_password"
       placeholder="Confirm New Password"
       minlength="8"
       required>

<button type="submit">Update Password</button>

</form>

<?php elseif (!$message): ?>

<p>Reset link is invalid or expired.</p>

<a href="forgot_password.php">Generate a new reset link</a>

<?php endif; ?>

<p>
<a href="login.php">Back to Login</a>
</p>

</div>

</body>
</html>
