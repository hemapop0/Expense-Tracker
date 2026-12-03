
<?php

require_once __DIR__ . "/database.php";

// Check login
if (!isset($_SESSION["user_id"])) {
    header("Location: ../HTML/login.html");
    exit;
}

// Check POST request
if ($_SERVER["REQUEST_METHOD"] != "POST") {
    die("Invalid request.");
}

// Get current user ID
$userId = $_SESSION["user_id"];

// Get category name
$name = trim($_POST["name"] ?? "");

// Validate category name
if ($name == "") {
    die("Please enter category name.");
}

// Check if category already exists
$sql = "SELECT id FROM categories
        WHERE name = ? AND user_id = ?";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param($stmt, "si", $name, $userId);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) > 0) {

    header("Location: ../HTML/categories.php?exists=1");
    exit;

}

// Insert new category
$sql = "INSERT INTO categories (user_id, name)
        VALUES (?, ?)";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param($stmt, "is", $userId, $name);

if (mysqli_stmt_execute($stmt)) {

    header("Location: ../HTML/categories.php?added=1");
    exit;

} else {

    echo "Failed to add category.";

}

?>
