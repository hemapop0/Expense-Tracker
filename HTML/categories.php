<?php

require_once __DIR__ . "/../PHP/database.php";

// Check login
if (!isset($_SESSION["user_id"])) {
    header("Location: login.html");
    exit;
}

// Get current user ID
$userId = $_SESSION["user_id"];

// Get user's categories
$sql = "SELECT id, name FROM categories
        WHERE user_id = ?
        ORDER BY name ASC";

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

    <title>My Categories</title>

    <link rel="stylesheet" href="../CSS/style.css">
    <link rel="stylesheet" href="../CSS/sidebar.css">
</head>

<body>
    <div class="app-layout">

        <?php require_once __DIR__ . "/sidebar.php"; ?>

        <main class="app-content">

            <h1>My Categories</h1>

            <h2>Add New Category</h2>

            <form action="../PHP/add_category.php" method="POST">

                <label>Category Name</label>

                <input
                    type="text"
                    name="name"
                    placeholder="Enter category name"
                    maxlength="100"
                    required>

                <button type="submit">Add Category</button>

            </form>

            <br>

            <?php if (isset($_GET["added"])): ?>
                <p>Category added successfully!</p>
            <?php endif; ?>

            <?php if (isset($_GET["exists"])): ?>
                <p>This category already exists.</p>
            <?php endif; ?>

            <h2>Your Categories</h2>

            <?php if (mysqli_num_rows($result) > 0): ?>

                <table border="1" cellpadding="10">

                    <tr>
                        <th>ID</th>
                        <th>Category Name</th>
                    </tr>

                    <?php while ($category = mysqli_fetch_assoc($result)): ?>

                        <tr>

                            <td>
                                <?php echo $category["id"]; ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($category["name"]); ?>
                            </td>

                        </tr>

                    <?php endwhile; ?>

                </table>

            <?php else: ?>

                <p>No categories found.</p>

            <?php endif; ?>

            <br>

            <a href="../index.php">Back to Dashboard</a>
        </main>
    </div>
</body>

</html>