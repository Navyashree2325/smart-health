<?php
require 'config.php';

if (is_logged_in()) {
    redirect_dashboard();
}

$error = '';
$form = ['name' => '', 'email' => '', 'phone' => '', 'gender' => '', 'age' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $form['name']   = trim($_POST['name'] ?? '');
    $form['email']  = strtolower(trim($_POST['email'] ?? ''));
    $form['phone']  = trim($_POST['phone'] ?? '');
    $form['gender'] = $_POST['gender'] ?? '';
    $form['age']    = trim($_POST['age'] ?? '');
    $password       = $_POST['password'] ?? '';
    $confirm        = $_POST['confirm_password'] ?? '';

    $ageVal = ($form['age'] !== '') ? (int)$form['age'] : null;
    $genderVal = in_array($form['gender'], ['Male', 'Female', 'Other'], true) ? $form['gender'] : null;

    if ($form['name'] === '' || strlen($form['name']) < 2) {
        $error = 'Please enter your full name.';
    } elseif (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif ($form['phone'] !== '' && !preg_match('/^[0-9+\-\s]{7,15}$/', $form['phone'])) {
        $error = 'Please enter a valid phone number.';
    } elseif ($ageVal !== null && ($ageVal < 1 || $ageVal > 120)) {
        $error = 'Please enter a valid age between 1 and 120.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters long.';
    } elseif ($password !== $confirm) {
        $error = 'Password and confirm password do not match.';
    } else {
        try {
            $stmt = $pdo->prepare(
                "INSERT INTO users (name, email, password, role, phone, gender, age)
                 VALUES (?, ?, ?, 'patient', ?, ?, ?)"
            );
            $stmt->execute([
                $form['name'],
                $form['email'],
                password_hash($password, PASSWORD_DEFAULT),
                $form['phone'] !== '' ? $form['phone'] : null,
                $genderVal,
                $ageVal,
            ]);
            set_flash('success', 'Registration successful! Please log in with your email and password.');
            header('Location: login.php');
            exit;
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $error = 'An account with this email is already registered.';
            } else {
                $error = 'Could not create account. Please try again.';
            }
        }
    }
}

$pageTitle = 'Patient Registration';
include 'includes/header.php';
?>
<div class="auth-wrap wide">
  <div class="card">
    <h1>Create Patient Account</h1>
    <p class="muted">Register once to book health camps, download token slips, and view your digital checkup reports.</p>

    <?php if ($error): ?>
      <div class="alert alert-error"><?= h($error) ?></div>
    <?php endif; ?>

    <form method="post" autocomplete="on">
      <?= csrf_field() ?>
      <div class="form-group">
        <label for="name">Full Name *</label>
        <input id="name" name="name" value="<?= h($form['name']) ?>" required placeholder="e.g. Gagan Deep">
      </div>

      <div class="form-grid">
        <div class="form-group">
          <label for="email">Email Address *</label>
          <input id="email" type="email" name="email" value="<?= h($form['email']) ?>" required placeholder="name@example.com">
        </div>
        <div class="form-group">
          <label for="phone">Phone Number</label>
          <input id="phone" name="phone" value="<?= h($form['phone']) ?>" placeholder="e.g. 9876543210">
        </div>
      </div>

      <div class="form-grid">
        <div class="form-group">
          <label for="gender">Gender</label>
          <select id="gender" name="gender">
            <option value="">Prefer not to say</option>
            <option value="Male" <?= $form['gender'] === 'Male' ? 'selected' : '' ?>>Male</option>
            <option value="Female" <?= $form['gender'] === 'Female' ? 'selected' : '' ?>>Female</option>
            <option value="Other" <?= $form['gender'] === 'Other' ? 'selected' : '' ?>>Other</option>
          </select>
        </div>
        <div class="form-group">
          <label for="age">Age</label>
          <input id="age" type="number" name="age" min="1" max="120" value="<?= h($form['age']) ?>" placeholder="e.g. 21">
        </div>
      </div>

      <div class="form-grid">
        <div class="form-group">
          <label for="password">Password (min. 8 characters) *</label>
          <input id="password" type="password" name="password" minlength="8" required>
        </div>
        <div class="form-group">
          <label for="confirm_password">Confirm Password *</label>
          <input id="confirm_password" type="password" name="confirm_password" minlength="8" required>
        </div>
      </div>

      <button type="submit" style="width:100%">Create Account</button>
    </form>

    <p class="muted text-sm mt-16 mb-0" style="text-align:center">
      Already have an account? <a href="login.php"><strong>Login here</strong></a>
    </p>
  </div>
</div>
<?php include 'includes/footer.php'; ?>
