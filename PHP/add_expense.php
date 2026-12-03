
<?php

require_once __DIR__ . "/database.php";

// Check if form was submitted using POST
if ($_SERVER["REQUEST_METHOD"] != "POST") {
    die("Invalid request.");
}

// Check if user is logged in
if (!isset($_SESSION["user_id"])) {
    header("Location: ../HTML/login.html");
    exit;
}

// Get current user ID
$userId = $_SESSION["user_id"];

// Get form data
$title = trim($_POST["title"] ?? "");
$amountInput = $_POST["amount"] ?? "";
$categoryId = (int)($_POST["category_id"] ?? 0);
$expenseDate = $_POST["expense_date"] ?? "";
$description = trim($_POST["description"] ?? "");

// Validate form data
if (
    $title == "" ||
    !is_numeric($amountInput) ||
    (float)$amountInput <= 0 ||
    $categoryId <= 0 ||
    $expenseDate == ""
) {
    die("Please enter valid expense data.");
}

$amount = (float)$amountInput;

// Check if category belongs to current user
$sql = "SELECT id FROM categories WHERE id = ? AND user_id = ?";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param($stmt, "ii", $categoryId, $userId);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) == 0) {
    die("Invalid category.");
}

// Insert expense into database
$sql = "INSERT INTO expenses
        (user_id, category_id, title, amount, expense_date, description)
        VALUES (?, ?, ?, ?, ?, ?)";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param(
    $stmt,
    "iisdss",
    $userId,
    $categoryId,
    $title,
    $amount,
    $expenseDate,
    $description
);

// Execute query
if (mysqli_stmt_execute($stmt)) {

    header("Location: ../HTML/add_expense.php?success=1");
    exit;

} else {

    echo "Failed to add expense: " . mysqli_stmt_error($stmt);

}

?>
