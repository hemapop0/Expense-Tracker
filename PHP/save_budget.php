
<?php

require_once __DIR__ . "/database.php";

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

// Get form data
$budgetMonth = (int)($_POST["budget_month"] ?? 0);

$budgetYear = (int)($_POST["budget_year"] ?? 0);

$amountInput = $_POST["amount"] ?? "";


// Validate data
if (
    $budgetMonth < 1 ||
    $budgetMonth > 12 ||
    $budgetYear < 2000 ||
    $budgetYear > 2100 ||
    !is_numeric($amountInput) ||
    (float)$amountInput <= 0
) {
    die("Please enter valid budget data.");
}

$amount = (float)$amountInput;


// Check if budget already exists
$sql = "SELECT id FROM monthly_budgets
        WHERE user_id = ?
        AND budget_month = ?
        AND budget_year = ?
        LIMIT 1";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param(
    $stmt,
    "iii",
    $userId,
    $budgetMonth,
    $budgetYear
);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$existingBudget = mysqli_fetch_assoc($result);


// Update existing budget or insert new budget
if ($existingBudget) {

    $sql = "UPDATE monthly_budgets
            SET amount = ?
            WHERE id = ? AND user_id = ?";

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param(
        $stmt,
        "dii",
        $amount,
        $existingBudget["id"],
        $userId
    );

} else {

    $sql = "INSERT INTO monthly_budgets
            (user_id, budget_month, budget_year, amount)
            VALUES (?, ?, ?, ?)";

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param(
        $stmt,
        "iiid",
        $userId,
        $budgetMonth,
        $budgetYear,
        $amount
    );

}


// Execute query
if (mysqli_stmt_execute($stmt)) {

    header(
        "Location: ../HTML/monthly_budget.php?month="
        . $budgetMonth
        . "&year="
        . $budgetYear
        . "&saved=1"
    );

    exit;

} else {

    echo "Failed to save budget.";

}

?>

