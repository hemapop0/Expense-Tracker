<?php

require_once __DIR__ . "/../PHP/database.php";

// Check login
if (!isset($_SESSION["user_id"])) {
    header("Location: login.html");
    exit;
}

$userId = $_SESSION["user_id"];

// Get user's expenses
$sql = "SELECT
            expenses.id,
            expenses.title,
            expenses.amount,
            categories.name AS category_name,
            expenses.expense_date,
            expenses.description

        FROM expenses

        LEFT JOIN categories
        ON expenses.category_id = categories.id
        AND categories.user_id = expenses.user_id

        WHERE expenses.user_id = ?

        ORDER BY expenses.expense_date DESC";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param($stmt, "i", $userId);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Expenses</title>
    <link rel="stylesheet" href="../CSS/style.css">
    <link rel="stylesheet" href="../CSS/sidebar.css">

</head>

<body>
    <div class="app-layout">

        <?php require_once __DIR__ . "/sidebar.php"; ?>

        <main class="app-content">

            <h1>My Expenses</h1>

            <a href="add_expense.php">Add New Expense</a>

            <br><br>

            <?php if (isset($_GET["updated"])): ?>
                <p>Expense updated successfully!</p>
            <?php endif; ?>

            <?php if (isset($_GET["deleted"])): ?>
                <p>Expense deleted successfully!</p>
            <?php endif; ?>

            <?php if (isset($_GET["not_found"])): ?>
                <p>Expense not found.</p>
            <?php endif; ?>


            <?php if (mysqli_num_rows($result) > 0): ?>

                <table border="1" cellpadding="10">

                    <tr>
                        <th>ID</th>
                        <th>Title</th>
                        <th>Amount</th>
                        <th>Category</th>
                        <th>Date</th>
                        <th>Description</th>
                        <th>Actions</th>
                    </tr>


                    <?php while ($expense = mysqli_fetch_assoc($result)): ?>

                        <tr>

                            <td>
                                <?php echo $expense["id"]; ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($expense["title"]); ?>
                            </td>

                            <td>
                                <?php echo number_format((float)$expense["amount"], 2); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($expense["category_name"] ?? "Unknown"); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($expense["expense_date"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($expense["description"] ?? ""); ?>
                            </td>

                            <td>

                                <!-- Edit Button -->

                                <a href="edit_expense.php?id=<?php echo $expense["id"]; ?>">
                                    Edit
                                </a>

                                <!-- Delete Button -->

                                <form action="/Expenses%20tracker/PHP/delete_expense.php"
                                    method="POST"
                                    onsubmit="return confirm('Are you sure you want to delete this expense?');">

                                    <input type="hidden" name="id"
                                        value="<?php echo $expense['id']; ?>">

                                    <button type="submit">Delete</button>

                                </form>

                            </td>

                        </tr>

                    <?php endwhile; ?>

                </table>

            <?php else: ?>

                <p>You don't have any expenses yet.</p>

            <?php endif; ?>


            <br>

            <a href="../index.php">Back to Dashboard</a>

        </main>
    </div>
</body>

</html>