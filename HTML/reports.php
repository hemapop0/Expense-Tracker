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
$selectedMonth = (int)($_GET["month"] ?? date("n"));
$selectedYear = (int)($_GET["year"] ?? date("Y"));

// Validate month and year
if ($selectedMonth < 1 || $selectedMonth > 12) {
    $selectedMonth = (int)date("n");
}

if ($selectedYear < 2000 || $selectedYear > 2100) {
    $selectedYear = (int)date("Y");
}


// 1. Get monthly summary

$sql = "SELECT
            COUNT(*) AS expenses_count,
            COALESCE(SUM(amount), 0) AS total_spent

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

$summaryResult = mysqli_stmt_get_result($stmt);

$summary = mysqli_fetch_assoc($summaryResult);

$totalSpent = (float)$summary["total_spent"];

$expensesCount = (int)$summary["expenses_count"];


// 2. Get category analysis

$sql = "SELECT
            categories.name AS category_name,
            SUM(expenses.amount) AS category_total,
            COUNT(expenses.id) AS expenses_count

        FROM expenses

        INNER JOIN categories
        ON expenses.category_id = categories.id
        AND expenses.user_id = categories.user_id

        WHERE expenses.user_id = ?
        AND MONTH(expenses.expense_date) = ?
        AND YEAR(expenses.expense_date) = ?

        GROUP BY categories.id, categories.name

        ORDER BY category_total DESC";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param(
    $stmt,
    "iii",
    $userId,
    $selectedMonth,
    $selectedYear
);

mysqli_stmt_execute($stmt);

$categoryResult = mysqli_stmt_get_result($stmt);

$categoryRows = mysqli_fetch_all($categoryResult, MYSQLI_ASSOC);


// Find highest category amount
$maxCategoryTotal = 0;

foreach ($categoryRows as $category) {

    if ((float)$category["category_total"] > $maxCategoryTotal) {
        $maxCategoryTotal = (float)$category["category_total"];
    }
}

if ($maxCategoryTotal == 0) {
    $maxCategoryTotal = 1;
}


// 3. Get monthly statistics for selected year

$sql = "SELECT
            MONTH(expense_date) AS expense_month,
            SUM(amount) AS monthly_total

        FROM expenses

        WHERE user_id = ?
        AND YEAR(expense_date) = ?

        GROUP BY MONTH(expense_date)

        ORDER BY expense_month ASC";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param(
    $stmt,
    "ii",
    $userId,
    $selectedYear
);

mysqli_stmt_execute($stmt);

$monthlyResult = mysqli_stmt_get_result($stmt);


// Initialize all months with zero
$monthlyTotals = array_fill(1, 12, 0);

while ($row = mysqli_fetch_assoc($monthlyResult)) {

    $month = (int)$row["expense_month"];

    $monthlyTotals[$month] = (float)$row["monthly_total"];
}


// Find highest monthly amount
$maxMonthlyTotal = max($monthlyTotals);

if ($maxMonthlyTotal == 0) {
    $maxMonthlyTotal = 1;
}


// 4. Get monthly budget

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

$hasBudget = ($budget !== null);

$budgetAmount = $hasBudget ? (float)$budget["amount"] : 0;

$remaining = $budgetAmount - $totalSpent;

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Reports & Analytics</title>

    <link rel="stylesheet" href="../CSS/style.css">
    <link rel="stylesheet" href="../CSS/sidebar.css">

</head>

<body>
    <div class="app-layout">

        <?php require_once __DIR__ . "/sidebar.php"; ?>

        <main class="app-content">
            <div class="report-container">

                <h1>Reports & Analytics</h1>

                <p>Analyze your expenses and spending habits.</p>


                <!-- Select Month and Year -->

                <div class="report-panel">

                    <h2>Select Report Period</h2>

                    <form action="reports.php" method="GET">

                        <label>Month:</label>

                        <select name="month">

                            <?php for ($m = 1; $m <= 12; $m++): ?>

                                <option value="<?php echo $m; ?>"
                                    <?php echo ($m == $selectedMonth) ? "selected" : ""; ?>>

                                    <?php echo date("F", mktime(0, 0, 0, $m, 1)); ?>

                                </option>

                            <?php endfor; ?>

                        </select>

                        <label>Year:</label>

                        <input
                            type="number"
                            name="year"
                            value="<?php echo $selectedYear; ?>"
                            min="2000"
                            max="2100"
                            required>

                        <button type="submit">Generate Report</button>

                    </form>

                </div>


                <!-- Monthly Summary -->

                <h2>Monthly Summary</h2>

                <div class="summary-grid">

                    <div class="summary-card">

                        <h3>Total Expenses</h3>

                        <h2>
                            <?php echo number_format($totalSpent, 2); ?>
                        </h2>

                    </div>


                    <div class="summary-card">

                        <h3>Number of Expenses</h3>

                        <h2>
                            <?php echo $expensesCount; ?>
                        </h2>

                    </div>


                    <div class="summary-card">

                        <h3>Monthly Budget</h3>

                        <h2>
                            <?php
                            echo $hasBudget
                                ? number_format($budgetAmount, 2)
                                : "Not Set";
                            ?>
                        </h2>

                    </div>


                    <div class="summary-card">

                        <h3>Remaining Budget</h3>

                        <h2>

                            <?php if ($hasBudget): ?>

                                <?php echo number_format($remaining, 2); ?>

                            <?php else: ?>

                                ---

                            <?php endif; ?>

                        </h2>

                    </div>

                </div>


                <?php if ($hasBudget): ?>

                    <div class="report-panel">

                        <h2>Budget Status</h2>

                        <?php if ($remaining >= 0): ?>

                            <p>
                                You still have
                                <?php echo number_format($remaining, 2); ?>
                                remaining.
                            </p>

                        <?php else: ?>

                            <p>
                                You exceeded your budget by
                                <?php echo number_format(abs($remaining), 2); ?>
                            </p>

                        <?php endif; ?>

                    </div>

                <?php endif; ?>


                <!-- Category Analysis -->

                <div class="report-panel">

                    <h2>Expenses By Category</h2>

                    <?php if (count($categoryRows) > 0): ?>

                        <table class="report-table">

                            <tr>

                                <th>Category</th>

                                <th>Total Amount</th>

                                <th>Expenses Count</th>

                            </tr>

                            <?php foreach ($categoryRows as $category): ?>

                                <tr>

                                    <td>
                                        <?php echo htmlspecialchars($category["category_name"]); ?>
                                    </td>

                                    <td>
                                        <?php echo number_format((float)$category["category_total"], 2); ?>
                                    </td>

                                    <td>
                                        <?php echo (int)$category["expenses_count"]; ?>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </table>


                        <?php foreach ($categoryRows as $category): ?>

                            <?php

                            $categoryTotal = (float)$category["category_total"];

                            $barWidth = ($categoryTotal / $maxCategoryTotal) * 100;

                            $percentage = $totalSpent > 0
                                ? ($categoryTotal / $totalSpent) * 100
                                : 0;

                            ?>

                            <div class="bar-row">

                                <div class="bar-info">

                                    <span>
                                        <?php echo htmlspecialchars($category["category_name"]); ?>
                                    </span>

                                    <span>
                                        <?php echo number_format($percentage, 1); ?>%
                                    </span>

                                </div>

                                <div class="bar-track">

                                    <div
                                        class="bar-fill"
                                        style="width: <?php echo $barWidth; ?>%;">
                                    </div>

                                </div>

                            </div>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <p>No expenses found for this month.</p>

                    <?php endif; ?>

                </div>


                <!-- Monthly Statistics -->

                <div class="report-panel">

                    <h2>Monthly Spending Statistics</h2>

                    <p>Expenses during <?php echo $selectedYear; ?></p>


                    <?php for ($m = 1; $m <= 12; $m++): ?>

                        <?php

                        $monthTotal = $monthlyTotals[$m];

                        $barWidth = ($monthTotal / $maxMonthlyTotal) * 100;

                        ?>

                        <div class="bar-row">

                            <div class="bar-info">

                                <span>
                                    <?php echo date("F", mktime(0, 0, 0, $m, 1)); ?>
                                </span>

                                <span>
                                    <?php echo number_format($monthTotal, 2); ?>
                                </span>

                            </div>

                            <div class="bar-track">

                                <div
                                    class="bar-fill monthly-fill"
                                    style="width: <?php echo $barWidth; ?>%;">
                                </div>

                            </div>

                        </div>

                    <?php endfor; ?>

                </div>


                <br>

                <a href="../index.php">Back to Dashboard</a>

            </div>
        </main>

    </div>

</body>

</html>