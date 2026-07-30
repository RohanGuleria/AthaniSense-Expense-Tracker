<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

include 'includes/db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = trim($_POST['title']);
    $amount = $_POST['amount'];
    $category = trim($_POST['category']);
    $type = $_POST['type'];
    $date = $_POST['date'];
    $user = $_SESSION['user'];

    if (empty($title) || empty($amount) || empty($category) || empty($type) || empty($date)) {
        echo "<script>alert('All fields are required!'); window.history.back();</script>";
        exit();
    }

    if (!in_array($type, ['Income', 'Expense'])) {
        echo "<script>alert('Invalid transaction type!'); window.history.back();</script>";
        exit();
    }

    $amount = floatval($amount);
    if ($amount <= 0) {
        echo "<script>alert('Amount must be greater than 0'); window.history.back();</script>";
        exit();
    }

    $stmt = $conn->prepare("INSERT INTO transactions (user, title, amount, category, type, date) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssdsss", $user, $title, $amount, $category, $type, $date);

    if ($stmt->execute()) {
        echo "<script>alert('Transaction added successfully!'); window.location.href='add_expense.php';</script>";
    } else {
        echo "<script>alert('Error: " . htmlspecialchars($stmt->error) . "'); window.history.back();</script>";
    }

    $stmt->close();
    $conn->close();
} else {
    header("Location: dashboard.php");
    exit();
}
?>
