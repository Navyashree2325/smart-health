<?php
require 'config.php';
require_role('admin');

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM camps WHERE id = ?');
$stmt->execute([$id]);
$camp = $stmt->fetch();

if (!$camp) {
    http_response_code(404);
    exit('Health camp not found.');
}

$doctors = $pdo->query("SELECT id, name, specialization FROM users WHERE role = 'doctor' ORDER BY name")->fetchAll();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $title = trim($_POST['title'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $date = $_POST['camp_date'] ?? '';
    $time = trim($_POST['camp_time'] ?? '') !== '' ? $_POST['camp_time'] : null;
    $location = trim($_POST['location'] ?? '');
    $services = trim($_POST['services'] ?? '');
    $capacity = max(1, min(5000, (int)($_POST['max_capacity'] ?? 100)));
    $doctorId = (int)($_POST['doctor_id'] ?? 0) ?: null;
    $status = in_array($_POST['status'] ?? '', ['Upcoming', 'Ongoing', 'Completed', 'Cancelled'], true)
        ? $_POST['status']
        : $camp['status'];

    if ($title === '' || $date === '' || $location === '') {
        $error = 'Title, date, and location are required.';
    } else {
        $upd = $pdo->prepare(
            'UPDATE camps
             SET title = ?, description = ?, camp_date = ?, camp_time = ?, location = ?,
                 services = ?, max_capacity = ?, doctor_id = ?, status = ?
             WHERE id = ?'
        );
        $upd->execute([$title, $desc, $date, $time, $location, $services, $capacity, $doctorId, $status, $id]);
        set_flash('success', 'Health camp updated successfully.');
        header('Location: admin.php');
        exit;
    }
}

$pageTitle = 'Edit Health Camp';
include 'includes/header.php';
?>
<div class="page-head">
  <div>
    <h1>Edit Health Camp</h1>
    <p>Update camp schedule, capacity, assigned doctor, or status.</p>
  </div>
  <a href="admin.php" class="btn btn-outline">&larr; Back to Admin</a>
</div>

<div class="card">
  <?php if ($error): ?>
    <div class="alert alert-error"><?= h($error) ?></div>
  <?php endif; ?>

  <form method="post">
    <?= csrf_field() ?>
    <div class="form-grid">
      <div class="form-group">
        <label for="title">Camp Title *</label>
        <input id="title" name="title" value="<?= h($camp['title']) ?>" required>
      </div>
      <div class="form-group">
        <label for="location">Location *</label>
        <input id="location" name="location" value="<?= h($camp['location']) ?>" required>
      </div>
      <div class="form-group">
        <label for="camp_date">Date *</label>
        <input id="camp_date" type="date" name="camp_date" value="<?= h($camp['camp_date']) ?>" required>
      </div>
      <div class="form-group">
        <label for="camp_time">Start Time</label>
        <input id="camp_time" type="time" name="camp_time" value="<?= h($camp['camp_time']) ?>">
      </div>
      <div class="form-group">
        <label for="max_capacity">Max Capacity</label>
        <input id="max_capacity" type="number" name="max_capacity" min="1" max="5000" value="<?= (int)$camp['max_capacity'] ?>" required>
      </div>
      <div class="form-group">
        <label for="doctor_id">Lead Doctor</label>
        <select id="doctor_id" name="doctor_id">
          <option value="">— Unassigned —</option>
          <?php foreach ($doctors as $d): ?>
            <option value="<?= (int)$d['id'] ?>" <?= (int)$camp['doctor_id'] === (int)$d['id'] ? 'selected' : '' ?>>
              <?= h($d['name']) ?><?= $d['specialization'] ? ' (' . h($d['specialization']) . ')' : '' ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label for="status">Status</label>
        <select id="status" name="status">
          <?php foreach (['Upcoming', 'Ongoing', 'Completed', 'Cancelled'] as $st): ?>
            <option value="<?= $st ?>" <?= $camp['status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <div class="form-group">
      <label for="services">Services Offered</label>
      <input id="services" name="services" value="<?= h($camp['services']) ?>">
    </div>

    <div class="form-group">
      <label for="description">Description</label>
      <textarea id="description" name="description"><?= h($camp['description']) ?></textarea>
    </div>

    <div class="btn-group">
      <button type="submit">Save Changes</button>
      <a href="admin.php" class="btn btn-outline">Cancel</a>
    </div>
  </form>
</div>
<?php include 'includes/footer.php'; ?>
