<?php
session_start();
include 'includes/header.php';
$conn = new mysqli("localhost", "root", "", "spendsense");

$step = 1;

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Step 1: Verify Email
    if (isset($_POST['check_email'])) {
        $email = trim($_POST['email']);

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo "<script>alert('Please enter a valid Gmail address!');</script>";
        } else {
            $stmt = $conn->prepare("SELECT * FROM users WHERE email=?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();
            $user = $result->fetch_assoc();

            if ($user) {
                $_SESSION['reset_email'] = $email;
                $_SESSION['reset_username'] = $user['name'];
                $step = 2;
            } else {
                echo "<script>alert('This email is not registered!');</script>";
            }
        }
    }

    // Step 2: Verify Username
    if (isset($_POST['check_username'])) {
        $username = trim($_POST['username']);

        if ($username === $_SESSION['reset_username']) {
            $step = 3;
        } else {
            echo "<script>alert('Username does not match with this email!');</script>";
            $step = 2;
        }
    }

    // Step 3: Reset Password
    if (isset($_POST['reset_password'])) {
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];

        if (strlen($new_password) < 6) {
            echo "<script>alert('Password must be at least 6 characters long!');</script>";
            $step = 3;
        } elseif ($new_password !== $confirm_password) {
            echo "<script>alert('Passwords do not match!');</script>";
            $step = 3;
        } else {
            $hashedPassword = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET password=? WHERE email=?");
            $stmt->bind_param("ss", $hashedPassword, $_SESSION['reset_email']);
            $stmt->execute();

            unset($_SESSION['reset_email'], $_SESSION['reset_username']);

            echo "<script>
                alert('Password reset successful! Please login with your new password.');
                window.location.href = 'login.php';
            </script>";
        }
    }
}
?>

<div class="d-flex flex-column min-vh-100">

  <main class="flex-grow-1">
    <div class="container text-center mt-4">
      <h2>Forgot Password</h2>
      <p class="text-muted">Reset your account password step by step</p>
    </div>

    <div class="container d-flex flex-column align-items-center mt-4">
      <div class="card shadow-sm p-4" style="max-width: 400px; width: 100%;">

        <?php if ($step == 1): ?>
          <form method="POST">
            <div class="mb-3">
              <label class="form-label">Enter your registered Gmail</label>
              <input type="email" class="form-control" name="email" required placeholder="name@gmail.com">
            </div>
            <div class="d-grid">
              <button type="submit" name="check_email" class="btn btn-dark">Verify Email</button>
            </div>
          </form>
        <?php endif; ?>

        <?php if ($step == 2): ?>
          <form method="POST">
            <div class="mb-3">
              <label class="form-label">Enter your Username</label>
              <input type="text" class="form-control" name="username" required>
            </div>
            <div class="d-grid">
              <button type="submit" name="check_username" class="btn btn-dark">Verify Username</button>
            </div>
          </form>
        <?php endif; ?>

        <?php if ($step == 3): ?>
          <form method="POST">
            <div class="mb-3">
              <label class="form-label">New Password</label>
              <input type="password" class="form-control" name="new_password" required>
            </div>
            <div class="mb-3">
              <label class="form-label">Confirm Password</label>
              <input type="password" class="form-control" name="confirm_password" required>
            </div>
            <div class="d-grid">
              <button type="submit" name="reset_password" class="btn btn-dark">Reset Password</button>
            </div>
          </form>
        <?php endif; ?>

      </div>
    </div>
  </main>
  <?php include 'includes/mainFooter.php'; ?>
</div>
