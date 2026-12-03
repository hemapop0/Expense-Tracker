
<?php
$currentPage = basename($_SERVER["PHP_SELF"]);
?>

<aside class="app-sidebar">

    <a href="/Expenses%20tracker/index.php" class="app-brand">
        <span class="app-logo">E</span>
        <span>Expense Tracker</span>
    </a>

    <p class="app-nav-title">MAIN MENU</p>

    <nav class="app-navigation">

        <a href="/Expenses%20tracker/index.php"
           class="app-nav-link <?php echo $currentPage == 'index.php' ? 'active' : ''; ?>">
            <span>⌂</span>Dashboard
        </a>

        <a href="/Expenses%20tracker/HTML/add_expense.php"
           class="app-nav-link <?php echo $currentPage == 'add_expense.php' ? 'active' : ''; ?>">
            <span>＋</span> Add Expense
        </a>

        <a href="/Expenses%20tracker/HTML/view_expenses.php"
           class="app-nav-link <?php echo $currentPage == 'view_expenses.php' ? 'active' : ''; ?>">
            <span>▤</span> My Expenses
        </a>

        <a href="/Expenses%20tracker/HTML/categories.php"
           class="app-nav-link <?php echo $currentPage == 'categories.php' ? 'active' : ''; ?>">
            <span>▦</span> Categories
        </a>

        <a href="/Expenses%20tracker/HTML/monthly_budget.php"
           class="app-nav-link <?php echo $currentPage == 'monthly_budget.php' ? 'active' : ''; ?>">
            <span>◷</span> Monthly Budget
        </a>

        <a href="/Expenses%20tracker/HTML/reports.php"
           class="app-nav-link <?php echo $currentPage == 'reports.php' ? 'active' : ''; ?>">
            <span>▥</span> Reports & Analytics
        </a>

    </nav>

    <div class="app-sidebar-bottom">

        <a href="/Expenses%20tracker/PHP/logout.php"
           class="app-logout">
            ↪ Logout
        </a>

    </div>

</aside>
