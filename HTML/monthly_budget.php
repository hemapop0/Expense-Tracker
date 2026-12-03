<?php

require_once __DIR__ . "/../PHP/database.php";

// Check if user is logged in
if (!isset($_SESSION["user_id"])) {
    header("Location: login.html");
    exit;
}

// Get current user ID
$userId = $_SESSION["user_id"];

// Get selected month and year
$selectedMonth = isset($_GET["month"])
    ? (int)$_GET["month"]
    : (int)date("n");

$selectedYear = isset($_GET["year"])
    ? (int)$_GET["year"]
    : (int)date("Y");

// Validate month and year
if (
    $selectedMonth < 1 ||
    $selectedMonth > 12 ||
    $selectedYear < 2000 ||
    $selectedYear > 2100
) {
    $selectedMonth = (int)date("n");
    $selectedYear = (int)date("Y");
}

// Get monthly budget
$sql = "SELECT amount FROM monthly_budgets
        WHERE user_id = ?
        AND budget_month = ?
        AND budget_year = ?
        LIMIT 1";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param(
    $stmt,
    "iii",
    $userId,
    $selectedMonth,
    $selectedYear
);

mysqli_stmt_execute($stmt);

$budgetResult = mysqli_stmt_get_result($stmt);

$budget = mysqli_fetch_assoc($budgetResult);


// Get total expenses for selected month
$sql = "SELECT COALESCE(SUM(amount), 0) AS total_spent
        FROM expenses
        WHERE user_id = ?
        AND MONTH(expense_date) = ?
        AND YEAR(expense_date) = ?";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param(
    $stmt,
    "iii",
    $userId,
    $selectedMonth,
    $selectedYear
);

mysqli_stmt_execute($stmt);

$expenseResult = mysqli_stmt_get_result($stmt);

$expenseData = mysqli_fetch_assoc($expenseResult);


// Calculate budget information
$totalSpent = (float)$expenseData["total_spent"];

$hasBudget = $budget !== null;

$budgetAmount = $hasBudget ? (float)$budget["amount"] : 0;

$remaining = $budgetAmount - $totalSpent;

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Monthly Budget</title>

    <link rel="stylesheet" href="../CSS/style.css">
    <link rel="stylesheet" href="../CSS/sidebar.css">

</head>

<body>
    <div class="app-layout">

        <?php require_once __DIR__ . "/sidebar.php"; ?>

        <main class="app-content">

            <h1>Monthly Budget</h1>


            <!-- Select Month -->

            <h2>Select Month</h2>

            <form action="monthly_budget.php" method="GET">

                <label>Month</label>

                <select name="month">

                    <?php for ($m = 1; $m <= 12; $m++): ?>

                        <option value="<?php echo $m; ?>"
                            <?php echo ($m == $selectedMonth) ? "selected" : ""; ?>>

                            <?php echo date("F", mktime(0, 0, 0, $m, 1)); ?>

                        </option>

                    <?php endfor; ?>

                </select>


                <label>Year</label>

                <input type="number"
                    name="year"
                    value="<?php echo $selectedYear; ?>"
                    min="2000"
                    max="2100"
                    required>

                <button type="submit">View Budget</button>

            </form>


            <hr>


            <!-- Set Monthly Budget -->

            <h2>Set Your Budget</h2>

            <form action="../PHP/save_budget.php" method="POST">

                <input type="hidden"
                    name="budget_month"
                    value="<?php echo $selectedMonth; ?>">

                <input type="hidden"
                    name="budget_year"
                    value="<?php echo $selectedYear; ?>">

                <label>Budget Amount</label>

                <input type="number"
                    name="amount"
                    value="<?php echo $hasBudget ? number_format($budgetAmount, 2, '.', '') : ''; ?>"
                    min="0.01"
                    step="0.01"
                    placeholder="Enter your budget"
                    required>

                <button type="submit">Save Budget</button>

            </form>


            <hr>


            <!-- Monthly Summary -->

            <h2>Monthly Summary</h2>

            <p>
                Month:
                <?php echo date("F", mktime(0, 0, 0, $selectedMonth, 1)); ?>
                <?php echo $selectedYear; ?>
            </p>

            <p>
                Total Expenses:
                <?php echo number_format($totalSpent, 2); ?>
            </p>


            <?php if ($hasBudget): ?>

                <p>
                    Monthly Budget:
                    <?php echo number_format($budgetAmount, 2); ?>
                </p>

                <?php if ($remaining >= 0): ?>

                    <p>
                        Remaining Budget:
                        <?php echo number_format($remaining, 2); ?>
                    </p>

                <?php else: ?>

                    <p>
                        You exceeded your budget by:
                        <?php echo number_format(abs($remaining), 2); ?>
                    </p>

                <?php endif; ?>

            <?php else: ?>

                <p>You haven't set a budget for this month yet.</p>

            <?php endif; ?>


            <?php if (isset($_GET["saved"])): ?>

                <p>Budget saved successfully!</p>

            <?php endif; ?>


            <br>

            <a href="../index.php">Back to Dashboard</a>

        </main>
    </div>
</body>

</html>