<?php
include 'includes/header.php'; 
$conn = new mysqli("localhost", "root", "", "spendsense");

$inactive = 900;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !str_ends_with($email, '@gmail.com')) {
        echo "<script>alert('Please enter a valid Gmail address!');window.location.href='login.php'</script>";
        return;
    }

    if (strlen($password) < 6) {
        echo "<script>alert('Password must be at least 6 characters long!');window.location.href='login.php'</script>";
        return;
    }

    $stmt = $conn->prepare("SELECT * FROM users WHERE email=?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if (!$user || !password_verify($password, $user['password'])) {
        echo "<script>alert('Invalid email or password. Please try again.');
        window.location.href='login.php'</script>";
        return;
    }

    $_SESSION['user'] = $user['name'];
    $_SESSION['timeout'] = time();

    echo "<script>
        alert('Login successful! Redirecting to dashboard...');
        window.location.href='dashboard.php';
    </script>";
}
?>

<div class="container text-center mt-4">
  <h2>AthaniSense</h2>
  <p class="text-muted">Sign in to your account!</p>
</div>

<div class="container d-flex flex-column align-items-center mt-4">
  <div class="card shadow-sm p-4" style="max-width: 380px; width: 100%;">
    <form action="login.php" method="POST">
      <div class="mb-3">
        <label class="form-label">Email address</label>
        <input type="email" class="form-control" name="email" placeholder="name@gmail.com" required>
      </div>
      <div class="mb-3">
        <label class="form-label">Password</label>
        <input type="password" class="form-control" name="password" required>
      </div>
      <div class="d-grid">
        <button type="submit" class="btn btn-dark">Sign in</button>
      </div>
      <div class="text-center mt-3">
        <p>Don't have an account? <a href="signup.php" class="text-dark fw-bold">Sign up</a></p>
      </div>
      <div class="text-center mt-3">
        <a href="forgot_password.php" class="text-dark text-decoration-none fw-bold">Forgot Password?</a>
      </div>
    </form>
  </div>
</div>

<?php include 'includes/mainFooter.php'; ?>

<script>
let timer;
const logoutTime = 5 * 60 * 1000;

function resetTimer() {
    clearTimeout(timer);
    timer = setTimeout(() => {
        window.location.href = "logout.php";
    }, logoutTime);
}

window.onload = resetTimer;
['mousemove', 'keypress', 'click', 'scroll'].forEach(evt => {
    document.addEventListener(evt, resetTimer);
});
</script>
