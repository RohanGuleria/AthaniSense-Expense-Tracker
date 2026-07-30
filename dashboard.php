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
?>

<div class="container-fluid">
    <div class="row">

        <?php include 'includes/sidebar.php'; ?>

        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
            <h3 class="fw-bold mb-4">Welcome, <?php echo htmlspecialchars($_SESSION['user']); ?> 👋</h3>

            <?php
            $user = $_SESSION['user'];

            $stmt = $conn->prepare("
                SELECT 
                    SUM(CASE WHEN type='Income' THEN amount ELSE 0 END) AS total_income,
                    SUM(CASE WHEN type='Expense' THEN amount ELSE 0 END) AS total_expense
                FROM transactions
                WHERE user = ?
            ");
            $stmt->bind_param("s", $user);
            $stmt->execute();
            $result = $stmt->get_result()->fetch_assoc();

            $income = $result['total_income'] ?? 0;
            $expense = $result['total_expense'] ?? 0;
            $balance = $income - $expense;

            $stmt_recent = $conn->prepare("SELECT * FROM transactions WHERE user = ? ORDER BY date DESC, id DESC LIMIT 5");
            $stmt_recent->bind_param("s", $user);
            $stmt_recent->execute();
            $recentQuery = $stmt_recent->get_result();
            ?>

            <div class="row g-4 mb-4">
                <div class="col-md-4">
                    <div class="card shadow-sm p-4 rounded-4 border-0 bg-white">
                        <h6 class="text-muted">Total Balance</h6>
                        <p class="fs-3 fw-bold">₹<?php echo number_format($balance, 2); ?></p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card shadow-sm p-4 rounded-4 border-0 bg-white">
                        <h6 class="text-muted">Total Income</h6>
                        <p class="fs-3 fw-bold text-success">₹<?php echo number_format($income, 2); ?></p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card shadow-sm p-4 rounded-4 border-0 bg-white">
                        <h6 class="text-muted">Total Expenses</h6>
                        <p class="fs-3 fw-bold text-danger">₹<?php echo number_format($expense, 2); ?></p>
                    </div>
                </div>
            </div>

            <div class="card shadow-sm p-4 rounded-4 border-0 bg-white">
                <h5 class="mb-3 fw-bold">Recent Transactions</h5>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Date</th>
                                <th>Description</th>
                                <th>Amount</th>
                                <th>Type</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($recentQuery->num_rows > 0): ?>
                                <?php while ($row = $recentQuery->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($row['date']); ?></td>
                                        <td><?php echo htmlspecialchars($row['title']); ?></td>
                                        <td>₹<?php echo number_format($row['amount'], 2); ?></td>
                                        <td><?php echo htmlspecialchars($row['type']); ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="text-center">No transactions yet.</td>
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
