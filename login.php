
<?php
session_start();

$conn = new mysqli("localhost", "root", "", "shopease");

if ($conn->connect_error) {
    die("Database connection failed");
}

$conn->set_charset("utf8mb4");

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT id, name, password FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();

    $user = $stmt->get_result()->fetch_assoc();

    if ($user && password_verify($password, $user['password'])) {

        session_regenerate_id(true);

        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];

        header("Location: account.php");
        exit;

    } else {
        $message = "Invalid email or password.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<title>ShopEase Login</title>

<style>
body {
    font-family: Arial;
    background: #f3f4f6;
    padding: 30px;
}

.box {
    max-width: 400px;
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

<h2>Login</h2>

<p><?php echo htmlspecialchars($message); ?></p>

<form method="POST">

<input type="email"
       name="email"
       placeholder="Email Address"
       required>

<input type="password"
       name="password"
       placeholder="Password"
       required>

<button type="submit">Login</button>

</form>

<p>
<a href="forgot_password.php">Forgot Password?</a>
</p>

<p>
New user?
<a href="register.php">Create Account</a>
</p>

<a href="index.php">Home</a>

</div>

</body>
</html>
