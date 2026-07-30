<?php
session_start();
if (!isset($_SESSION['user'])) {
    echo "<script>
        alert('Please login first!');
        window.location.href='login.php';
    </script>";
    exit();
}

include 'includes/header.php';
include 'includes/db.php';

$user = $_SESSION['user'];


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $category = $_POST['category'];
    $budget   = $_POST['budget'];

    // Remove old budget for category (if exists)
    $conn->query("
        DELETE FROM budgets 
        WHERE user='$user' AND category='$category'
    ");

    // Insert updated budget
    $conn->query("
        INSERT INTO budgets (user, category, monthly_budget)
        VALUES ('$user', '$category', '$budget')
    ");

    $_SESSION['budget_msg'] = "Budget saved successfully!";
    header("Location: set_budget.php");
    exit();
}

$budgets = $conn->query("
    SELECT category, monthly_budget 
    FROM budgets 
    WHERE user='$user'
");
?>

<div class="container-fluid">
    <div class="row">
        <?php include 'includes/sidebar.php'; ?>

        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
            <h3 class="fw-bold mb-4">Set Monthly Budget</h3>

            <?php if (isset($_SESSION['budget_msg'])): ?>
                <div class="alert alert-success rounded-4">
                    <?= $_SESSION['budget_msg']; unset($_SESSION['budget_msg']); ?>
                </div>
            <?php endif; ?>

            <!-- ADD / EDIT FORM -->
            <div class="row justify-content-center mb-4">
                    <div class="col-lg-6">
                        <div class="card shadow-sm p-4 rounded-4 border-0 bg-white">
                            <h6 class="fw-bold mb-3">Add / Update Budget</h6>
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Category</label>
                        <input type="text" name="category" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Monthly Budget (₹)</label>
                        <input type="number" step="0.01" name="budget" class="form-control" required>
                    </div>

                    <button class="btn btn-dark rounded-pill px-4">
                        Save Budget
                    </button>
                </form>
                        </div>
                    </div>
            </div>

            <!-- EXISTING BUDGETS -->
            <div class="card shadow-sm p-4 rounded-4 border-0 bg-white">
                <h6 class="fw-bold mb-3">Your Budgets</h6>

                <?php if ($budgets->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Category</th>
                                    <th>Monthly Budget (₹)</th>
                                    <th>Edit</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($row = $budgets->fetch_assoc()): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($row['category']) ?></td>
                                        <td>₹<?= number_format($row['monthly_budget'], 2) ?></td>
                                        <td>
                                            <!-- EDIT FORM INLINE -->
                                            <form method="POST" class="d-flex gap-2">
                                                <input type="hidden" name="category" value="<?= $row['category'] ?>">
                                                <input type="number" step="100" name="budget"
                                                       value="<?= $row['monthly_budget'] ?>"
                                                       class="form-control form-control-sm" required>
                                                <button class="btn btn-sm btn-secondary rounded-pill">
                                                    Update
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="text-muted mb-0">No budgets set yet.</p>
                <?php endif; ?>
            </div>

        </main>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
