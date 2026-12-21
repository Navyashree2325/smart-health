<?php
require 'config.php';

if (is_logged_in()) {
    redirect_dashboard();
}

$error = '';
$emailVal = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $emailVal = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    if ($emailVal === '' || $password === '') {
        $error = 'Please enter both email and password.';
    } else {
        $stmt = $pdo->prepare('SELECT id, name, email, password, role FROM users WHERE email = ?');
        $stmt->execute([$emailVal]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id'    => (int)$user['id'],
                'name'  => $user['name'],
                'email' => $user['email'],
                'role'  => $user['role'],
            ];
            redirect_dashboard();
        } else {
            $error = 'Incorrect email or password.';
        }
    }
}

$userCount = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$hasDemo = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE email = 'admin@healthcamp.local'")->fetchColumn() > 0;

$pageTitle = 'Login';
include 'includes/header.php';
?>
<div class="auth-wrap">
  <div class="card">
    <h1>Sign In</h1>
    <p class="muted">Access your Admin, Doctor, or Patient dashboard.</p>

    <?php if ($error): ?>
      <div class="alert alert-error"><?= h($error) ?></div>
    <?php endif; ?>

    <?php if ($userCount === 0): ?>
      <div class="alert alert-info">
        No accounts found yet. <a href="seed.php"><strong>Click here to load demo data</strong></a> or register a new patient account.
      </div>
    <?php endif; ?>

    <form method="post">
      <?= csrf_field() ?>
      <div class="form-group">
        <label for="email">Email Address</label>
        <input id="email" type="email" name="email" value="<?= h($emailVal) ?>" required placeholder="name@example.com">
      </div>
      <div class="form-group">
        <label for="password">Password</label>
        <input id="password" type="password" name="password" required placeholder="Enter your password">
      </div>
      <button type="submit" style="width:100%">Login</button>
    </form>

    <p class="muted text-sm mt-16 mb-0" style="text-align:center">
      New patient? <a href="register.php"><strong>Create an account</strong></a>
    </p>

    <?php if ($hasDemo): ?>
      <div class="demo-box">
        <strong>Demo Credentials (Academic Project)</strong>
        <table>
          <thead><tr><th>Role</th><th>Email</th><th>Password</th></tr></thead>
          <tbody>
            <tr><td>Admin</td><td><code>admin@healthcamp.local</code></td><td><code>Admin@123</code></td></tr>
            <tr><td>Doctor</td><td><code>ananya@healthcamp.local</code></td><td><code>Doctor@123</code></td></tr>
            <tr><td>Patient</td><td><code>gagan@healthcamp.local</code></td><td><code>Patient@123</code></td></tr>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>
<?php include 'includes/footer.php'; ?>
