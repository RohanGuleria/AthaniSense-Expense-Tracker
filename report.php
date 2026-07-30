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

$month = $_GET['month'] ?? date('m');
$year  = $_GET['year'] ?? date('Y');
?>

<div class="container-fluid">
    <div class="row">
        <?php include 'includes/sidebar.php'; ?>

        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
            <h3 class="fw-bold mb-4">Monthly Reports</h3>

            <form method="GET" class="row g-3 mb-4">
                <div class="col-md-3">
                    <select name="month" class="form-select">
                        <?php for ($m = 1; $m <= 12; $m++): 
                            $formattedMonth = str_pad($m, 2, '0', STR_PAD_LEFT);
                        ?>
                            <option value="<?= $formattedMonth; ?>" <?= ($month == $formattedMonth) ? 'selected' : ''; ?>>
                                <?= date("F", mktime(0, 0, 0, $m, 1)); ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="year" class="form-select">
                        <?php for ($y = date('Y') - 5; $y <= date('Y'); $y++): ?>
                            <option value="<?= $y ?>" <?= ($year == $y) ? 'selected' : ''; ?>>
                                <?= $y ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <button class="btn btn-dark">Generate</button>
                </div>
            </form>

            <?php
            $incomeQuery = $conn->prepare("
                SELECT SUM(amount) AS total_income 
                FROM transactions 
                WHERE user=? AND type='Income' AND MONTH(date)=? AND YEAR(date)=?
            ");
            $incomeQuery->bind_param("sii", $user, $month, $year);
            $incomeQuery->execute();
            $incomeResult = $incomeQuery->get_result();
            $income = $incomeResult->fetch_assoc()['total_income'] ?? 0;

            $expenseQuery = $conn->prepare("
                SELECT SUM(amount) AS total_expense 
                FROM transactions 
                WHERE user=? AND type='Expense' AND MONTH(date)=? AND YEAR(date)=?
            ");
            $expenseQuery->bind_param("sii", $user, $month, $year);
            $expenseQuery->execute();
            $expenseResult = $expenseQuery->get_result();
            $expense = $expenseResult->fetch_assoc()['total_expense'] ?? 0;

            $balance = $income - $expense;

            $categoryQuery = $conn->prepare("
                SELECT category, SUM(amount) AS total 
                FROM transactions 
                WHERE user=? AND type='Expense' AND MONTH(date)=? AND YEAR(date)=?
                GROUP BY category
                ORDER BY total DESC
            ");
            $categoryQuery->bind_param("sii", $user, $month, $year);
            $categoryQuery->execute();
            $categoryResult = $categoryQuery->get_result();

            $budgetQuery = $conn->prepare("SELECT category, monthly_budget FROM budgets WHERE user=?");
            $budgetQuery->bind_param("s", $user);
            $budgetQuery->execute();
            $budgetResult = $budgetQuery->get_result();

            $categoryBudgets = [];
            while ($row = $budgetResult->fetch_assoc()) {
                $categoryBudgets[$row['category']] = $row['monthly_budget'];
            }

            $spentPerCategory = [];
            if ($categoryResult->num_rows > 0) {
                while ($row = $categoryResult->fetch_assoc()) {
                    $spentPerCategory[$row['category']] = $row['total'];
                }
            }

            $suggestions = [];
            foreach ($categoryBudgets as $cat => $budget) {
                $totalSpent = $spentPerCategory[$cat] ?? 0;

                if (!in_array($cat, ['Savings', 'Investing', 'Property', 'Assets'])) {
                    if ($budget > 0 && $totalSpent >= 0.9 * $budget) {
                        $suggestions[] = "⚠️ You spent ₹" . number_format($totalSpent, 2) . " on <b>$cat</b>. You are close to your budget of ₹" . number_format($budget, 2) . ". Consider reducing it.";
                    }
                }

                if (in_array($cat, ['Savings', 'Investing', 'Property', 'Assets'])) {
                    if ($totalSpent < $budget) {
                        $suggestions[] = "✅ Great! You have currently allocated ₹" . number_format($totalSpent, 2) . " to <b>$cat</b>. Try to reach your target of ₹" . number_format($budget, 2) . " this month!";
                    }
                }
            }

            $showSuggestion = !empty($suggestions);
            $suggestionHTML = implode("<br>", $suggestions);
            ?>

            <div class="row g-4 mb-4">
                <div class="col-md-4">
                    <div class="card shadow-sm p-4 rounded-4 border-0 bg-white">
                        <h6 class="text-muted">Monthly Balance</h6>
                        <p class="fs-3 fw-bold">₹<?= number_format($balance, 2); ?></p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card shadow-sm p-4 rounded-4 border-0 bg-white">
                        <h6 class="text-muted">Monthly Income</h6>
                        <p class="fs-3 fw-bold text-success">₹<?= number_format($income, 2); ?></p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card shadow-sm p-4 rounded-4 border-0 bg-white">
                        <h6 class="text-muted">Monthly Expenses</h6>
                        <p class="fs-3 fw-bold text-danger">₹<?= number_format($expense, 2); ?></p>
                    </div>
                </div>
            </div>

            <?php if ($showSuggestion): ?>
                <div class="alert alert-warning rounded-4 shadow-sm">
                    💡 <strong>Spending Insight:<br></strong> <?= $suggestionHTML ?>
                </div>
            <?php endif; ?>

            <div class="card shadow-sm p-4 rounded-4 border-0 bg-white">
                <h5 class="mb-3 fw-bold">Category-wise Monthly Expenses</h5>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Category</th>
                                <th>Total Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($spentPerCategory)): ?>
                                <?php foreach ($spentPerCategory as $cat => $total): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($cat); ?></td>
                                        <td>₹<?= number_format($total, 2); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="2" class="text-center">No transactions this month.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </main>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
