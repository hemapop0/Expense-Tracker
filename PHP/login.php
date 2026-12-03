
<?php

require_once __DIR__ . "/database.php";

// Check if form was submitted using POST
if ($_SERVER["REQUEST_METHOD"] != "POST") {
    die("Invalid request.");
}

// Get form data
$email = trim($_POST["email"] ?? "");
$password = $_POST["password"] ?? "";

// Check empty fields
if (empty($email) || empty($password)) {
    die("Please fill in all fields.");
}

// Search for user by email
$sql = "SELECT id, fullname, email, password FROM users WHERE email = ?";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param($stmt, "s", $email);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$user = mysqli_fetch_assoc($result);

// Check if user exists and password is correct
if (!$user || !password_verify($password, $user["password"])) {
    die("Invalid email or password.");
}

// Save user information in Session
$_SESSION["user_id"] = $user["id"];
$_SESSION["fullname"] = $user["fullname"];
$_SESSION["email"] = $user["email"];

// Login successful
header("Location: ../index.php");
exit;

?>
