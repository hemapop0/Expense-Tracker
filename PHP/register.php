
<?php

require_once __DIR__ . "/database.php";

// Get form data

// Check if form was submitted using POST
if ($_SERVER["REQUEST_METHOD"] != "POST") {
    die("Invalid request.");
}

// Get form data
$fullname = trim($_POST["fullname"] ?? "");
$email = trim($_POST["email"] ?? "");
$password = $_POST["password"] ?? "";

// Check empty fields

if (empty($fullname) || empty($email) || empty($password)) {
    die("Please fill in all fields.");
}

// Check if email already exists

$sql = "SELECT id FROM users WHERE email = ?";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param($stmt, "s", $email);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) > 0) {
    die("Email already exists.");
}

// Encrypt password

$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

// Insert new user

$sql = "INSERT INTO users (fullname, email, password)
        VALUES (?, ?, ?)";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param(
    $stmt,
    "sss",
    $fullname,
    $email,
    $hashedPassword
);

if (mysqli_stmt_execute($stmt)) {

    header("Location: ../HTML/login.html");
    exit;
} else {

    echo "Registration failed.";
}

?>
