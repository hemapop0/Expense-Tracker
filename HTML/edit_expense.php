<?php

require_once __DIR__ . "/../PHP/database.php";

// Check if user is logged in
if (!isset($_SESSION["user_id"])) {
    header("Location: login.html");
    exit;
}

// Get current user ID
$userId = $_SESSION["user_id"];

// Get expense ID
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $expenseId = (int)($_POST["id"] ?? 0);
} else {
    $expenseId = (int)($_GET["id"] ?? 0);
}

// Check expense ID
if ($expenseId <= 0) {
    die("Invalid expense ID.");
}

// Get expense data
$sql = "SELECT * FROM expenses
        WHERE id = ? AND user_id = ?";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param($stmt, "ii", $expenseId, $userId);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$expense = mysqli_fetch_assoc($result);

// Check if expense exists
if (!$expense) {
    die("Expense not found.");
}


// Update expense when form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Get form data
    $title = trim($_POST["title"] ?? "");
    $amountInput = $_POST["amount"] ?? "";
    $categoryId = (int)($_POST["category_id"] ?? 0);
    $expenseDate = $_POST["expense_date"] ?? "";
    $description = trim($_POST["description"] ?? "");

    // Validate data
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

    // Check category ownership
    $sql = "SELECT id FROM categories
            WHERE id = ? AND user_id = ?";

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param($stmt, "ii", $categoryId, $userId);

    mysqli_stmt_execute($stmt);

    $categoryResult = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($categoryResult) == 0) {
        die("Invalid category.");
    }

    // Update expense in database
    $sql = "UPDATE expenses
            SET title = ?,
                amount = ?,
                category_id = ?,
                expense_date = ?,
                description = ?
            WHERE id = ? AND user_id = ?";

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param(
        $stmt,
        "sdissii",
        $title,
        $amount,
        $categoryId,
        $expenseDate,
        $description,
        $expenseId,
        $userId
    );

    if (mysqli_stmt_execute($stmt)) {

        header("Location: view_expenses.php?updated=1");
        exit;
    } else {

        echo "Failed to update expense.";
    }
}


// Get categories for the form
$sql = "SELECT id, name FROM categories WHERE user_id = ?";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param($stmt, "i", $userId);

mysqli_stmt_execute($stmt);

$categories = mysqli_stmt_get_result($stmt);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Expense</title>

    <link rel="stylesheet" href="../CSS/style.css">
    <link rel="stylesheet" href="../CSS/sidebar.css">
</head>

<body>
    <div class="app-layout">

        <?php require_once __DIR__ . "/sidebar.php"; ?>

        <main class="app-content">

            <h1>Edit Expense</h1>

            <form action="edit_expense.php" method="POST">

                <input type="hidden" name="id"
                    value="<?php echo $expense["id"]; ?>">

                <label>Expense Title</label>

                <input type="text" name="title"
                    value="<?php echo htmlspecialchars($expense["title"]); ?>"
                    required maxlength="150">


                <label>Amount</label>

                <input type="number" name="amount"
                    value="<?php echo htmlspecialchars((string)$expense["amount"]); ?>"
                    min="0.01" step="0.01" required>


                <label>Category</label>

                <select name="category_id" required>

                    <option value="">Select Category</option>

                    <?php while ($category = mysqli_fetch_assoc($categories)): ?>

                        <option value="<?php echo $category["id"]; ?>"
                            <?php
                            if ($category["id"] == $expense["category_id"]) {
                                echo "selected";
                            }
                            ?>>

                            <?php echo htmlspecialchars($category["name"]); ?>

                        </option>

                    <?php endwhile; ?>

                </select>


                <label>Expense Date</label>

                <input type="date" name="expense_date"
                    value="<?php echo htmlspecialchars($expense["expense_date"]); ?>"
                    required>


                <label>Description</label>

                <textarea name="description"><?php
                                                echo htmlspecialchars($expense["description"] ?? "");
                                                ?></textarea>


                <button type="submit">Update Expense</button>

            </form>

            <br>

            <a href="view_expenses.php">Back to Expenses</a>

</body>

</html>