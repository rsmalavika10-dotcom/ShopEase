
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
$messageType = "";

// Fetch user details
$stmt = $conn->prepare(
    "SELECT id, name, email, password FROM users WHERE id = ?"
);
$stmt->bind_param("i", $user_id);
$stmt->execute();

$userResult = $stmt->get_result();
$user = $userResult->fetch_assoc();
$stmt->close();

if (!$user) {
    session_destroy();
    header("Location: login.php");
    exit();
}

// Handle profile update
if ($_SERVER["REQUEST_METHOD"] === "POST"
    && isset($_POST["update_profile"])) {

    $newName = trim($_POST["name"] ?? "");
    $newEmail = trim($_POST["email"] ?? "");

    if ($newName === "" || $newEmail === "") {
        $message = "Name and email are required.";
        $messageType = "error";

    } elseif (!filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
        $message = "Please enter a valid email address.";
        $messageType = "error";

    } else {

        // Check if email is used by another account
        $check = $conn->prepare(
            "SELECT id FROM users WHERE email = ? AND id != ?"
        );
        $check->bind_param("si", $newEmail, $user_id);
        $check->execute();

        $checkResult = $check->get_result();

        if ($checkResult->num_rows > 0) {

            $message = "This email is already registered.";
            $messageType = "error";

        } else {

            $update = $conn->prepare(
                "UPDATE users SET name = ?, email = ? WHERE id = ?"
            );
            $update->bind_param("ssi", $newName, $newEmail, $user_id);

            if ($update->execute()) {

                $_SESSION["user_name"] = $newName;

                $user["name"] = $newName;
                $user["email"] = $newEmail;

                $message = "Profile updated successfully!";
                $messageType = "success";

            } else {

                $message = "Unable to update profile.";
                $messageType = "error";
            }

            $update->close();
        }

        $check->close();
    }
}

// Handle password change
if ($_SERVER["REQUEST_METHOD"] === "POST"
    && isset($_POST["change_password"])) {

    $currentPassword = $_POST["current_password"] ?? "";
    $newPassword = $_POST["new_password"] ?? "";
    $confirmPassword = $_POST["confirm_password"] ?? "";

    if (!password_verify($currentPassword, $user["password"])) {

        $message = "Current password is incorrect.";
        $messageType = "error";

    } elseif (strlen($newPassword) < 8) {

        $message = "New password must contain at least 8 characters.";
        $messageType = "error";

    } elseif ($newPassword !== $confirmPassword) {

        $message = "New passwords do not match.";
        $messageType = "error";

    } else {

        $hashedPassword = password_hash(
            $newPassword,
            PASSWORD_DEFAULT
        );

        $update = $conn->prepare(
            "UPDATE users SET password = ? WHERE id = ?"
        );

        $update->bind_param("si", $hashedPassword, $user_id);

        if ($update->execute()) {

            $user["password"] = $hashedPassword;

            $message = "Password changed successfully!";
            $messageType = "success";

        } else {

            $message = "Unable to change password.";
            $messageType = "error";
        }

        $update->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>My Account - ShopEase</title>

<style>

* {
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    background: #f4f4f4;
    margin: 0;
    padding: 30px;
}

.account {
    max-width: 750px;
    margin: 30px auto;
    background: white;
    padding: 35px;
    border-radius: 12px;
    box-shadow: 0 4px 15px #ddd;
}

h1, h2 {
    text-align: center;
    color: #111827;
}

.message {
    text-align: center;
    font-weight: bold;
    padding: 12px;
    border-radius: 6px;
}

.success {
    background: #d4edda;
    color: #155724;
}

.error {
    background: #f8d7da;
    color: #721c24;
}

form {
    margin-top: 25px;
}

label {
    display: block;
    margin-top: 15px;
    font-weight: bold;
}

input {
    width: 100%;
    padding: 12px;
    margin-top: 7px;
    border: 1px solid #ccc;
    border-radius: 6px;
}

button {
    width: 100%;
    padding: 13px;
    margin-top: 20px;
    background: #111827;
    color: white;
    border: none;
    border-radius: 6px;
    cursor: pointer;
}

button:hover {
    background: #374151;
}

.links {
    text-align: center;
    margin-top: 25px;
}

.links a {
    display: inline-block;
    padding: 12px 18px;
    margin: 5px;
    background: #111827;
    color: white;
    text-decoration: none;
    border-radius: 6px;
}

hr {
    margin: 35px 0;
    border: 0;
    border-top: 1px solid #ddd;
}

</style>

</head>

<body>

<div class="account">

<h1>My Account</h1>

<h2>
Welcome, <?php echo htmlspecialchars($user["name"]); ?>!
</h2>

<p style="text-align:center">
Manage your profile and account security.
</p>

<?php if ($message !== "") { ?>

<p class="message <?php echo $messageType; ?>">
    <?php echo htmlspecialchars($message); ?>
</p>

<?php } ?>

<h2>Edit Profile</h2>

<form method="POST">

<label>Name</label>

<input
    type="text"
    name="name"
    value="<?php echo htmlspecialchars($user["name"]); ?>"
    required
>

<label>Email</label>

<input
    type="email"
    name="email"
    value="<?php echo htmlspecialchars($user["email"]); ?>"
    required
>

<button type="submit" name="update_profile">
    Save Profile
</button>

</form>

<hr>

<h2>Change Password</h2>

<form method="POST">

<label>Current Password</label>

<input
    type="password"
    name="current_password"
    required
>

<label>New Password</label>

<input
    type="password"
    name="new_password"
    minlength="8"
    required
>

<label>Confirm New Password</label>

<input
    type="password"
    name="confirm_password"
    minlength="8"
    required
>

<button type="submit" name="change_password">
    Change Password
</button>

</form>

<hr>

<div class="links">

<a href="index.php">Continue Shopping</a>

<a href="my_orders.php">My Orders</a>

<a href="logout.php">Logout</a>

</div>

</div>

</body>
</html>

<?php
$conn->close();
?>
