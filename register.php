
<?php
session_start();

$conn = new mysqli("localhost", "root", "", "shopease");

if ($conn->connect_error) {
    die("Database connection failed");
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if ($name == "" || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
        $message = "Enter valid details. Password must have at least 8 characters.";
    } else {

        $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();

        if ($check->get_result()->num_rows > 0) {
            $message = "Email already registered.";
        } else {

            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $conn->prepare(
                "INSERT INTO users (name, email, password) VALUES (?, ?, ?)"
            );

            $stmt->bind_param("sss", $name, $email, $hashedPassword);

            if ($stmt->execute()) {
                $message = "Registration successful! You can login now.";
            } else {
                $message = "Registration failed.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<title>ShopEase Registration</title>
<style>
body{font-family:Arial;background:#f3f4f6;padding:30px}
.box{max-width:400px;margin:auto;background:white;padding:30px;border-radius:12px}
input,button{width:100%;padding:12px;margin:12px 0;box-sizing:border-box}
button{background:#111827;color:white;border:0;cursor:pointer}
a{color:#2563eb}
</style>
</head>
<body>

<div class="box">
<h2>Create Account</h2>

<p><?php echo htmlspecialchars($message); ?></p>

<form method="POST">
<input type="text" name="name" placeholder="Full Name" required>
<input type="email" name="email" placeholder="Email Address" required>
<input type="password" name="password" placeholder="Password (minimum 8 characters)" minlength="8" required>
<button type="submit">Register</button>
</form>

<p>Already have an account? <a href="login.php">Login</a></p>
<a href="index.php">Home</a>
</div>

</body>
</html>
