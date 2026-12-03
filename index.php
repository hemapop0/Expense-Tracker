
<?php

require_once __DIR__ . "/PHP/database.php";

// Check if user is logged in
if (!isset($_SESSION["user_id"])) {
    header("Location: HTML/login.html");
    exit;
}

// Get current user information
$userId = $_SESSION["user_id"];
$fullname = $_SESSION["fullname"] ?? "User";

// Get current month and year
$currentMonth = (int)date("n");
$currentYear = (int)date("Y");


// 1. Get monthly expenses summary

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
    $currentMonth,
    $currentYear
);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$summary = mysqli_fetch_assoc($result);

$totalSpent = (float)$summary["total_spent"];
$expensesCount = (int)$summary["expenses_count"];


// 2. Get monthly budget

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
    $currentMonth,
    $currentYear
);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$budget = mysqli_fetch_assoc($result);

$hasBudget = ($budget !== null);

$budgetAmount = $hasBudget ? (float)$budget["amount"] : 0;

$remaining = $budgetAmount - $totalSpent;


// 3. Calculate budget progress

$progressPercentage = 0;

if ($hasBudget && $budgetAmount > 0) {

    $progressPercentage = ($totalSpent / $budgetAmount) * 100;

}

$progressWidth = min($progressPercentage, 100);


// 4. Get latest 5 expenses

$sql = "SELECT
            expenses.id,
            expenses.title,
            expenses.amount,
            expenses.expense_date,
            categories.name AS category_name

        FROM expenses

        LEFT JOIN categories
        ON expenses.category_id = categories.id
        AND expenses.user_id = categories.user_id

        WHERE expenses.user_id = ?

        ORDER BY expenses.expense_date DESC, expenses.id DESC

        LIMIT 5";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param($stmt, "i", $userId);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$recentExpenses = mysqli_fetch_all($result, MYSQLI_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Expense Tracker Dashboard</title>

    <link rel="stylesheet" href="CSS/dashboard.css">
    <link rel="stylesheet" href="CSS/sidebar.css">

</head>

<body>

<div class="dashboard-container">


    <!-- Sidebar -->

    <aside class="sidebar">

        <div class="brand">

            <div class="brand-icon">E</div>

            <span>Expense<span class="brand-highlight">Tracker</span></span>

        </div>


        <p class="nav-title">MENU</p>

        <nav class="navigation">

            <a href="index.php" class="nav-link active">
                <span>⌂</span>
                Dashboard
            </a>

            <a href="HTML/add_expense.php" class="nav-link">
                <span>＋</span>
                Add Expense
            </a>

            <a href="HTML/view_expenses.php" class="nav-link">
                <span>▤</span>
                My Expenses
            </a>

            <a href="HTML/monthly_budget.php" class="nav-link">
                <span>◷</span>
                Monthly Budget
            </a>

            <a href="HTML/categories.php" class="nav-link">
                <span>▦</span>
                Categories
            </a>

            <a href="HTML/reports.php" class="nav-link">
                <span>▥</span>
                Reports & Analytics
            </a>

        </nav>


        <div class="sidebar-bottom">

            <a href="PHP/logout.php" class="logout-link">
                <span>↪</span>
                Logout
            </a>

        </div>

    </aside>



    <!-- Main Content -->

    <main class="main-content">


        <!-- Top Header -->

        <header class="top-header">

            <div>

                <p class="small-heading">YOUR FINANCES</p>

                <h1>Dashboard</h1>

            </div>


            <div class="user-info">

                <div class="user-avatar">

                    <?php echo strtoupper(substr($fullname, 0, 1)); ?>

                </div>

                <span>
                    <?php echo htmlspecialchars($fullname); ?>
                </span>

            </div>

        </header>



        <!-- Welcome Section -->

        <section class="welcome-section">

            <div>

                <p class="small-heading">OVERVIEW</p>

                <h2>
                    Welcome back,
                    <?php echo htmlspecialchars($fullname); ?>!
                </h2>

                <p>
                    Here's how your money is looking this month.
                </p>

            </div>


            <a href="HTML/add_expense.php" class="add-button">

                + Add Expense

            </a>

        </section>



        <!-- Summary Cards -->

        <section class="summary-cards">


            <div class="summary-card">

                <div class="card-icon green-icon">↗</div>

                <p>Total Spent This Month</p>

                <h2>
                    <?php echo number_format($totalSpent, 2); ?>
                </h2>

                <span>Monthly expenses</span>

            </div>



            <div class="summary-card">

                <div class="card-icon blue-icon">▤</div>

                <p>Total Transactions</p>

                <h2>
                    <?php echo $expensesCount; ?>
                </h2>

                <span>Transactions this month</span>

            </div>



            <div class="summary-card">

                <div class="card-icon purple-icon">◎</div>

                <p>Monthly Budget</p>

                <h2>

                    <?php if ($hasBudget): ?>

                        <?php echo number_format($budgetAmount, 2); ?>

                    <?php else: ?>

                        Not Set

                    <?php endif; ?>

                </h2>

                <span>
                    <a href="HTML/monthly_budget.php">Manage budget</a>
                </span>

            </div>



            <div class="summary-card">

                <div class="card-icon orange-icon">◈</div>

                <p>
                    <?php echo ($remaining >= 0) ? "Remaining Budget" : "Over Budget"; ?>
                </p>

                <h2>

                    <?php if ($hasBudget): ?>

                        <?php echo number_format(abs($remaining), 2); ?>

                    <?php else: ?>

                        ---

                    <?php endif; ?>

                </h2>

                <span>
                    <?php
                    if ($hasBudget && $remaining < 0) {
                        echo "You exceeded your budget";
                    } elseif ($hasBudget) {
                        echo "Available amount";
                    } else {
                        echo "Set your monthly budget";
                    }
                    ?>
                </span>

            </div>


        </section>



        <!-- Budget Progress -->

        <section class="content-card budget-section">

            <div class="section-header">

                <div>

                    <p class="small-heading">MONTHLY OVERVIEW</p>

                    <h2>Budget Progress</h2>

                </div>

                <a href="HTML/monthly_budget.php">View Budget →</a>

            </div>


            <?php if ($hasBudget): ?>

                <div class="budget-information">

                    <span>
                        Spent:
                        <?php echo number_format($totalSpent, 2); ?>
                    </span>

                    <span>
                        Budget:
                        <?php echo number_format($budgetAmount, 2); ?>
                    </span>

                </div>


                <div class="progress-track">

                    <div
                        class="progress-fill"
                        style="width: <?php echo $progressWidth; ?>%;">

                    </div>

                </div>


                <div class="progress-footer">

                    <span>
                        <?php echo number_format($progressPercentage, 1); ?>% used
                    </span>

                    <?php if ($remaining >= 0): ?>

                        <span class="remaining-text">
                            <?php echo number_format($remaining, 2); ?> remaining
                        </span>

                    <?php else: ?>

                        <span class="danger-text">
                            Over budget by
                            <?php echo number_format(abs($remaining), 2); ?>
                        </span>

                    <?php endif; ?>

                </div>


            <?php else: ?>

                <p>You haven't set a budget for this month.</p>

                <a href="HTML/monthly_budget.php" class="add-button">
                    Set Monthly Budget
                </a>

            <?php endif; ?>

        </section>



        <!-- Recent Expenses -->

        <section class="content-card recent-section">

            <div class="section-header">

                <div>

                    <p class="small-heading">TRANSACTION HISTORY</p>

                    <h2>Recent Expenses</h2>

                </div>

                <a href="HTML/view_expenses.php">View All →</a>

            </div>


            <?php if (count($recentExpenses) > 0): ?>

                <div class="table-container">

                    <table>

                        <thead>

                            <tr>

                                <th>Expense</th>

                                <th>Category</th>

                                <th>Date</th>

                                <th>Amount</th>

                            </tr>

                        </thead>


                        <tbody>

                            <?php foreach ($recentExpenses as $expense): ?>

                                <tr>

                                    <td class="expense-title">

                                        <?php echo htmlspecialchars($expense["title"]); ?>

                                    </td>


                                    <td>

                                        <span class="category-label">

                                            <?php
                                            echo htmlspecialchars(
                                                $expense["category_name"] ?? "Unknown"
                                            );
                                            ?>

                                        </span>

                                    </td>


                                    <td>

                                        <?php echo htmlspecialchars($expense["expense_date"]); ?>

                                    </td>


                                    <td class="expense-amount">

                                        <?php echo number_format((float)$expense["amount"], 2); ?>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>


            <?php else: ?>

                <div class="empty-state">

                    <h3>No expenses yet</h3>

                    <p>Start by adding your first expense.</p>

                    <a href="HTML/add_expense.php" class="add-button">
                        Add Your First Expense
                    </a>

                </div>

            <?php endif; ?>


        </section>



        <!-- Footer -->

        <footer class="dashboard-footer">

            Expense Tracker © <?php echo date("Y"); ?>

        </footer>


    </main>

</div>

</body>

</html>
