
<?php

require_once __DIR__ . "/database.php";

// Remove all session variables
session_unset();

// Destroy the current session
session_destroy();

// Redirect to Login page
header("Location: ../HTML/login.html");
exit;

?>
