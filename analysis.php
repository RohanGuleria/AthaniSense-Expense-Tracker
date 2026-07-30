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

$categoryData = [];
$result = $conn->query("SELECT category, SUM(amount) as total, type FROM transactions WHERE user='$user' GROUP BY category, type");

while ($row = $result->fetch_assoc()) {
    $type = $row['type'];
    $category = $row['category'];
    $total = $row['total'];
    $categoryData[$category][$type] = $total;
}

$categories = array_keys($categoryData);
$incomeData = [];
$expenseData = [];

foreach ($categories as $cat) {
    $incomeData[] = isset($categoryData[$cat]['Income']) ? $categoryData[$cat]['Income'] : 0;
    $expenseData[] = isset($categoryData[$cat]['Expense']) ? $categoryData[$cat]['Expense'] : 0;
}

$totalIncome = array_sum($incomeData);
$totalExpense = array_sum($expenseData);

$selectedYear = isset($_GET['year']) ? (int)$_GET['year'] : date("Y");

$monthlyIncome = array_fill(1, 12, 0);
$monthlyExpense = array_fill(1, 12, 0);

$stmt = $conn->prepare("SELECT MONTH(date) as month, type, SUM(amount) as total 
                        FROM transactions 
                        WHERE user=? AND YEAR(date)=? 
                        GROUP BY MONTH(date), type");
$stmt->bind_param("si", $user, $selectedYear);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $month = (int)$row['month'];
    if ($row['type'] === 'Income') {
        $monthlyIncome[$month] = $row['total'];
    } else {
        $monthlyExpense[$month] = $row['total'];
    }
}

$years = [];
$yearResult = $conn->query("SELECT DISTINCT YEAR(date) as year FROM transactions WHERE user='$user' ORDER BY year DESC");
while ($y = $yearResult->fetch_assoc()) {
    $years[] = $y['year'];
}
?>

<div class="container-fluid">
    <div class="row">
        <?php include 'includes/sidebar.php'; ?>

        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
            <h3 class="fw-bold mb-4">Expense & Income Analysis</h3>

            <div class="row mb-5">
                <div class="col-lg-8 mb-4">
                    <div class="card shadow-sm p-4 rounded-4 border-0 bg-white">
                        <h5 class="fw-bold mb-3">Category-wise Bar Chart</h5>
                        <div style="width: 100%; height: 350px;">
                            <canvas id="barChart"></canvas>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4 mb-4">
                    <div class="card shadow-sm p-4 rounded-4 border-0 bg-white">
                        <h5 class="fw-bold mb-3">Income vs Expense Pie Chart</h5>
                        <div style="width: 100%; height: 350px;">
                            <canvas id="pieChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-lg-12">
                    <div class="card shadow-sm p-4 rounded-4 border-0 bg-white">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="fw-bold">Monthly Income vs Expense (<?php echo $selectedYear; ?>)</h5>
                            <form method="get" action="" class="d-flex">
                                <select name="year" class="form-select me-2" onchange="this.form.submit()">
                                    <?php foreach ($years as $year): ?>
                                        <option value="<?php echo $year; ?>" <?php if ($year == $selectedYear) echo "selected"; ?>>
                                            <?php echo $year; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </form>
                        </div>
                        <div style="width: 100%; height: 400px;">
                            <canvas id="monthlyChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>

        </main>
    </div>
</div>

<script src="assets/js/chart.umd.min.js"></script>
<script>

const ctxBar = document.getElementById('barChart').getContext('2d');
new Chart(ctxBar, {
    type: 'bar',
    data: {
        labels: <?php echo json_encode($categories); ?>,
        datasets: [
            {
                label: 'Income',
                data: <?php echo json_encode($incomeData); ?>,
                backgroundColor: 'rgba(40, 167, 69, 0.7)',
                borderColor: 'rgba(40, 167, 69, 1)',
                borderWidth: 1
            },
            {
                label: 'Expense',
                data: <?php echo json_encode($expenseData); ?>,
                backgroundColor: 'rgba(220, 53, 69, 0.7)',
                borderColor: 'rgba(220, 53, 69, 1)',
                borderWidth: 1
            }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { position: 'top' },
            title: { display: true, text: 'Category-wise Income & Expense' }
        },
        scales: {
            y: { beginAtZero: true },
            x: { ticks: { autoSkip: false, align: 'center' } }
        }
    }
});

const ctxPie = document.getElementById('pieChart').getContext('2d');
new Chart(ctxPie, {
    type: 'pie',
    data: {
        labels: ['Income', 'Expense'],
        datasets: [{
            data: [<?php echo $totalIncome; ?>, <?php echo $totalExpense; ?>],
            backgroundColor: ['rgba(40, 167, 69, 0.7)', 'rgba(220, 53, 69, 0.7)'],
            borderColor: ['rgba(40, 167, 69, 1)', 'rgba(220, 53, 69, 1)'],
            borderWidth: 1
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { position: 'bottom' },
            title: { display: true, text: 'Overall Income vs Expense' }
        }
    }
});

const ctxMonthly = document.getElementById('monthlyChart').getContext('2d');
new Chart(ctxMonthly, {
    type: 'bar',
    data: {
        labels: ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'],
        datasets: [
            {
                label: 'Income',
                data: <?php echo json_encode(array_values($monthlyIncome)); ?>,
                backgroundColor: 'rgba(40, 167, 69, 0.7)',
                borderColor: 'rgba(40, 167, 69, 1)',
                borderWidth: 1
            },
            {
                label: 'Expense',
                data: <?php echo json_encode(array_values($monthlyExpense)); ?>,
                backgroundColor: 'rgba(220, 53, 69, 0.7)',
                borderColor: 'rgba(220, 53, 69, 1)',
                borderWidth: 1
            }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { position: 'top' },
            title: { display: true, text: 'Monthly Trend of Income & Expense' }
        },
        scales: {
            y: { beginAtZero: true }
        }
    }
});
</script>

<?php include 'includes/footer.php'; ?>
