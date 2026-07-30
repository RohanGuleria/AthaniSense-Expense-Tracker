<?php
include 'includes/header.php';
$conn = new mysqli("localhost", "root", "", "spendsense");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password_raw = trim($_POST['password']);

    if (empty($name) || empty($email) || empty($password_raw)) {
        echo "<script>alert('All fields are required!');</script>";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || !str_ends_with($email, "@gmail.com")) {
        echo "<script>alert('Please use a valid Gmail address (example@gmail.com)');</script>";
    } elseif (strlen($password_raw) < 6) {
        echo "<script>alert('Password must be at least 6 characters long!');</script>";
    } else {
        $check = $conn->prepare("SELECT * FROM users WHERE email=?");
        $check->bind_param("s", $email);
        $check->execute();
        $result = $check->get_result();

        if ($result->num_rows > 0) {
            echo "<script>alert('Email already registered! Try login.');</script>";
        } else {
            $password = password_hash($password_raw, PASSWORD_BCRYPT);
            $stmt = $conn->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $name, $email, $password);
            if ($stmt->execute()) {
                echo "<script>
                    alert('Signup successful! Redirecting to login...');
                    window.location.href='login.php';
                </script>";
                exit;
            } else {
                echo "<script>alert('Error while signing up. Try again!');</script>";
            }
        }
    }
}
?>

<div class="container text-center mt-4">
  <h2>AthaniSense</h2>
  <p class="text-muted">Create a new account!</p>
</div>

<div class="container d-flex flex-column align-items-center mt-4">
  <div class="card shadow-sm p-4" style="max-width: 380px; width: 100%;">
    <form action="signup.php" method="POST">
      <div class="mb-3">
        <label class="form-label">Full Name</label>
        <input type="text" class="form-control" name="name" required>
      </div>
      <div class="mb-3">
        <label class="form-label">Email address</label>
        <input type="email" class="form-control" name="email" placeholder="name@gmail.com" required>
      </div>
      <div class="mb-3">
        <label class="form-label">Password</label>
        <input type="password" class="form-control" name="password" required>
      </div>
      <div class="d-grid">
        <button type="submit" class="btn btn-dark">Sign up</button>
      </div>
    </form>
    <div class="text-center mt-3">
      <p>Already have an account? <a href="login.php" class="text-dark fw-bold">Login</a></p>
    </div>
  </div>
</div>
<?php include 'includes/mainFooter.php'; ?>
