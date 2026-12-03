<?php

require_once __DIR__ . "/../PHP/database.php";

// Check if user is logged in
if (!isset($_SESSION["user_id"])) {
    header("Location: login.html");
    exit;
}

// Get current user ID
$userId = $_SESSION["user_id"];

// Get categories belonging to this user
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
    <title>Add Expense</title>
    <link rel="stylesheet" href="../CSS/style.css">
    <link rel="stylesheet" href="../CSS/sidebar.css">

</head>

<body>
    <div class="app-layout">

        <?php require_once __DIR__ . "/sidebar.php"; ?>

        <main class="app-content">

            <h1>Add New Expense</h1>

            <?php if (isset($_GET["success"])): ?>
                <p>Expense added successfully!</p>
            <?php endif; ?>

            <?php if (mysqli_num_rows($categories) > 0): ?>

                <form action="../PHP/add_expense.php" method="POST">

                    <label>Expense Title</label>
                    <input type="text" name="title" required maxlength="150">

                    <label>Amount</label>
                    <input type="number" name="amount" min="0.01" step="0.01" required>

                    <label>Category</label>
                    <select name="category_id" required>

                        <option value="">Select Category</option>

                        <?php while ($category = mysqli_fetch_assoc($categories)): ?>

                            <option value="<?php echo $category["id"]; ?>">
                                <?php echo htmlspecialchars($category["name"]); ?>
                            </option>

                        <?php endwhile; ?>

                    </select>

                    <label>Expense Date</label>
                    <input type="date" name="expense_date"
                        value="<?php echo date('Y-m-d'); ?>" required>

                    <label>Description</label>
                    <textarea name="description"></textarea>

                    <button type="submit">Add Expense</button>

                </form>

            <?php else: ?>

                <p>No categories found. Please add a category first.</p>

            <?php endif; ?>

            <a href="../index.php">Back to Dashboard</a>

        </main>
    </div>
</body>

</html>