
<?php

require_once __DIR__ . "/../PHP/database.php";

// Check if user is logged in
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

// Get expense ID
$expenseId = (int)($_POST["id"] ?? 0);

// Check expense ID
if ($expenseId <= 0) {
    die("Invalid expense ID.");
}

// Delete expense
$sql = "DELETE FROM expenses
        WHERE id = ? AND user_id = ?";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param(
    $stmt,
    "ii",
    $expenseId,
    $userId
);

if (mysqli_stmt_execute($stmt)) {

    if (mysqli_stmt_affected_rows($stmt) > 0) {

        header("Location: /Expenses%20tracker/HTML/view_expenses.php?deleted=1");
    } else {

        header("Location: /Expenses%20tracker/HTML/view_expenses.php?not_found=1");
    }

    exit;
} else {

    echo "Failed to delete expense.";
}

?>
