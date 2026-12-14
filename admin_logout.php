
<?php
session_start();

// Remove admin session details
unset($_SESSION["admin_id"]);
unset($_SESSION["admin_username"]);

// Regenerate session ID
session_regenerate_id(true);

// Redirect to admin login
header("Location: admin_login.php");
exit;
?>
