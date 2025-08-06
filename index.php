<?php
require_once __DIR__ . "/includes/auth.php";
if (isLoggedIn() && $_SESSION['is_member']) { header("Location: newsletters.php"); exit; }

$error = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $private_email = trim($_POST['private_email'] ?? '');
    $password = $_POST['password'] ?? '';
    if ($private_email && $password) {
        if (loginUser($private_email, $password)) { header("Location: newsletters.php"); exit; }
        else $error = "Invalid email or password.";
    } else $error = "Please enter both email and password.";
}
require_once __DIR__ . "/includes/header.php";
?>
<h2>Welcome</h2>
<p>Please log in to access member content.</p>
<?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
<form method="post">
    <div class="mb-3">
        <label>private_Email:</label>
        <input type="private_email" class="form-control" name="private_email" required>
    </div>
    <div class="mb-3">
        <label>Password:</label>
        <input type="password" class="form-control" name="password" required>
    </div>
    <button type="submit" class="btn btn-primary">Log In</button>
</form>
<?php require_once __DIR__ . "/includes/footer.php"; ?>
