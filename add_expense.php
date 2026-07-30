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

$categories = [];
$catQuery = mysqli_query($conn, "SELECT DISTINCT category FROM transactions ORDER BY category ASC");
while ($row = mysqli_fetch_assoc($catQuery)) {
    if (!empty($row['category'])) {
        $categories[] = $row['category'];
    }
}
?>

<div class="container-fluid">
    <div class="row">

        <?php include 'includes/sidebar.php'; ?>

        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
            <h3 class="fw-bold mb-4">Add New Expense / Income</h3>

            <div class="row justify-content-center">
                <div class="col-lg-6">
                    <div class="card shadow-sm p-4 rounded-4 border-0 bg-white">

                        <form action="process_transaction.php" method="POST">

                            <div class="mb-3">
                                <label for="title" class="form-label fw-bold">Title</label>
                                <input type="text" class="form-control" id="title" name="title"
                                       placeholder="E.g., Grocery, Rent" required>
                            </div>

                            <div class="mb-3">
                                <label for="amount" class="form-label fw-bold">Amount</label>
                                <input type="number" step="0.01" class="form-control" id="amount"
                                       name="amount" placeholder="₹0.00" required>
                            </div>

                            <div class="mb-3">
                                <label for="category_select" class="form-label fw-bold">Category</label>

                                <select class="form-select" id="category_select" required>
                                    <option value="" selected disabled>Select category</option>

                                    <!-- <?php foreach ($categories as $cat): ?>
                                        <option value="<?= htmlspecialchars($cat) ?>">
                                            <?= htmlspecialchars($cat) ?>
                                        </option>
                                    <?php endforeach; ?> -->
                                    <option></option>
                                    <option>Salary</option>
                                    <option>Rent</option>
                                    <option>Fuel</option>
                                    <option>Stocks</option>
                                    <option>Saving</option>
                                    <option>Insurance</option>
                                    <option>Food</option>
                                    <option>Household</option>
                                    <option>Vehicle Service</option>    

                                    <option value="Miscellaneous">Miscellaneous</option>
                                    <option value="__new__">+ Add New Category</option>
                                </select>

                                <input type="hidden" name="category" id="category">
                            </div>

                            <div class="mb-3 d-none" id="newCategoryBox">
                                <label for="new_category" class="form-label fw-bold">
                                    New Category
                                </label>
                                <input type="text" class="form-control" id="new_category"
                                       placeholder="Enter new category">
                            </div>

                            <div class="mb-3">
                                <label for="type" class="form-label fw-bold">Type</label>
                                <select class="form-select" id="type" name="type" required>
                                    <option value="" selected disabled>Select type</option>
                                    <option value="Income">Income</option>
                                    <option value="Expense">Expense</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="date" class="form-label fw-bold">Date</label>
                                <input type="date" class="form-control" id="date" name="date" required>
                            </div>

                            <div class="d-grid mt-4">
                                <button type="submit"
                                        class="btn btn-dark rounded-pill py-2">
                                    Add Transaction
                                </button>
                            </div>

                        </form>

                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

<script>
const categorySelect = document.getElementById('category_select');
const categoryHidden = document.getElementById('category');
const newCategoryBox = document.getElementById('newCategoryBox');
const newCategoryInput = document.getElementById('new_category');

categorySelect.addEventListener('change', function () {

    if (this.value === '__new__') {
        newCategoryBox.classList.remove('d-none');
        categoryHidden.value = '';
        newCategoryInput.required = true;
    } else {
        newCategoryBox.classList.add('d-none');
        newCategoryInput.required = false;
        newCategoryInput.value = '';
        categoryHidden.value = this.value;
    }
});


document.querySelector('form').addEventListener('submit', function () {
    if (categorySelect.value === '__new__') {
        categoryHidden.value = newCategoryInput.value.trim();
    }
});
</script>
