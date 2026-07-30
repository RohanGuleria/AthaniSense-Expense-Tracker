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
            <h3 class="fw-bold mb-4">All Transactions</h3>

            <?php
            $user = $_SESSION['user'];
            $transactionsQuery = $conn->query("SELECT * FROM transactions WHERE user='$user' ORDER BY date DESC, id DESC");
            ?>

            <div class="card shadow-sm p-4 rounded-4 border-0 bg-white">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Date</th>
                                <th>Title</th>
                                <th>Category</th>
                                <th>Amount</th>
                                <th>Type</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($transactionsQuery->num_rows > 0): ?>
                                <?php while ($row = $transactionsQuery->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($row['date']); ?></td>
                                        <td><?php echo htmlspecialchars($row['title']); ?></td>
                                        <td><?php echo htmlspecialchars($row['category']); ?></td>
                                        <td>₹<?php echo number_format($row['amount'], 2); ?></td>
                                        <td><?php echo htmlspecialchars($row['type']); ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center">No transactions yet.</td>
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
