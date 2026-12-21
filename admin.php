<?php
require 'config.php';
require_role('admin');

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'create_camp') {
        $title = trim($_POST['title'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        $date = $_POST['camp_date'] ?? '';
        $time = trim($_POST['camp_time'] ?? '') !== '' ? $_POST['camp_time'] : null;
        $location = trim($_POST['location'] ?? '');
        $services = trim($_POST['services'] ?? '');
        $capacity = max(1, min(5000, (int)($_POST['max_capacity'] ?? 100)));
        $doctorId = (int)($_POST['doctor_id'] ?? 0) ?: null;

        if ($title === '' || $date === '' || $location === '') {
            set_flash('error', 'Camp title, date, and location are required.');
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO camps (title, description, camp_date, camp_time, location, services, max_capacity, doctor_id, created_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([$title, $desc, $date, $time, $location, $services, $capacity, $doctorId, (int)current_user()['id']]);
            set_flash('success', 'Health camp created successfully.');
        }
        header('Location: admin.php');
        exit;
    }

    if ($action === 'delete_camp') {
        $campId = (int)($_POST['camp_id'] ?? 0);
        $pdo->prepare('DELETE FROM camps WHERE id = ?')->execute([$campId]);
        set_flash('success', 'Health camp deleted.');
        header('Location: admin.php');
        exit;
    }

    if ($action === 'camp_status') {
        $campId = (int)($_POST['camp_id'] ?? 0);
        $status = $_POST['status'] ?? '';
        if (in_array($status, ['Upcoming', 'Ongoing', 'Completed', 'Cancelled'], true)) {
            $pdo->prepare('UPDATE camps SET status = ? WHERE id = ?')->execute([$status, $campId]);
            set_flash('success', 'Camp status updated.');
        }
        header('Location: admin.php');
        exit;
    }

    if ($action === 'update_role') {
        $targetId = (int)($_POST['user_id'] ?? 0);
        $newRole = $_POST['new_role'] ?? '';
        $spec = trim($_POST['specialization'] ?? '');

        if ($targetId === (int)current_user()['id']) {
            set_flash('error', 'You cannot change your own admin role.');
        } elseif ($newRole === 'doctor') {
            $stmt = $pdo->prepare("UPDATE users SET role = 'doctor', specialization = ? WHERE id = ? AND role != 'admin'");
            $stmt->execute([$spec !== '' ? $spec : 'General Medicine', $targetId]);
            set_flash('success', 'Account promoted to Doctor.');
        } elseif ($newRole === 'patient') {
            $stmt = $pdo->prepare("UPDATE users SET role = 'patient', specialization = NULL WHERE id = ? AND role = 'doctor'");
            $stmt->execute([$targetId]);
            set_flash('success', 'Doctor account changed back to Patient.');
        }
        header('Location: admin.php');
        exit;
    }
}

// Analytics KPIs
$kpi = [
    'camps'    => (int)$pdo->query('SELECT COUNT(*) FROM camps')->fetchColumn(),
    'patients' => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'patient'")->fetchColumn(),
    'doctors'  => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'doctor'")->fetchColumn(),
    'bookings' => (int)$pdo->query("SELECT COUNT(*) FROM appointments WHERE status != 'Cancelled'")->fetchColumn(),
    'records'  => (int)$pdo->query('SELECT COUNT(*) FROM health_records')->fetchColumn(),
    'avg_rate' => $pdo->query('SELECT ROUND(AVG(rating), 1) FROM feedback')->fetchColumn(),
];

// Status breakdown for chart
$statusCountsRaw = $pdo->query('SELECT status, COUNT(*) AS cnt FROM appointments GROUP BY status')->fetchAll();
$statusCounts = ['Booked' => 0, 'Checked In' => 0, 'Completed' => 0, 'Cancelled' => 0];
$maxStatus = 1;
foreach ($statusCountsRaw as $row) {
    $statusCounts[$row['status']] = (int)$row['cnt'];
    $maxStatus = max($maxStatus, (int)$row['cnt']);
}

// Doctors dropdown
$doctors = $pdo->query("SELECT id, name, specialization FROM users WHERE role = 'doctor' ORDER BY name")->fetchAll();

// Camps summary
$camps = $pdo->query(
    "SELECT c.*, u.name AS doctor_name,
            (SELECT COUNT(*) FROM appointments a WHERE a.camp_id = c.id AND a.status != 'Cancelled') AS bookings
     FROM camps c
     LEFT JOIN users u ON u.id = c.doctor_id
     ORDER BY c.camp_date DESC"
)->fetchAll();

$maxCampBookings = 1;
foreach ($camps as $c) {
    $maxCampBookings = max($maxCampBookings, (int)$c['bookings']);
}

// Users list (with optional search)
$userQuery = trim($_GET['uq'] ?? '');
if ($userQuery !== '') {
    $us = $pdo->prepare(
        'SELECT id, name, email, phone, role, specialization, created_at
         FROM users WHERE name LIKE ? OR email LIKE ? OR role LIKE ?
         ORDER BY created_at DESC'
    );
    $like = '%' . $userQuery . '%';
    $us->execute([$like, $like, $like]);
    $users = $us->fetchAll();
} else {
    $users = $pdo->query(
        'SELECT id, name, email, phone, role, specialization, created_at
         FROM users ORDER BY created_at DESC'
    )->fetchAll();
}

// Recent feedback
$feedbacks = $pdo->query(
    'SELECT f.*, c.title AS camp_title, u.name AS patient_name
     FROM feedback f
     JOIN camps c ON c.id = f.camp_id
     JOIN users u ON u.id = f.patient_id
     ORDER BY f.created_at DESC
     LIMIT 10'
)->fetchAll();

$pageTitle = 'Admin Dashboard';
include 'includes/header.php';
?>

<div class="page-head">
  <div>
    <h1>Admin Dashboard</h1>
    <p>Oversee health camps, assign doctors, monitor registrations, and export reports.</p>
  </div>
  <div class="btn-group">
    <a href="export.php?type=camps" class="btn btn-outline btn-sm">Export Camps CSV</a>
    <a href="export.php?type=appointments" class="btn btn-outline btn-sm">Export Bookings CSV</a>
    <a href="export.php?type=records" class="btn btn-navy btn-sm">Export Records CSV</a>
  </div>
</div>

<div class="stats-grid">
  <div class="stat-card accent-navy">
    <div class="stat-label">Total Camps</div>
    <div class="stat-value"><?= $kpi['camps'] ?></div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Patients</div>
    <div class="stat-value"><?= $kpi['patients'] ?></div>
  </div>
  <div class="stat-card accent-info">
    <div class="stat-label">Doctors</div>
    <div class="stat-value"><?= $kpi['doctors'] ?></div>
  </div>
  <div class="stat-card accent-warning">
    <div class="stat-label">Active Bookings</div>
    <div class="stat-value"><?= $kpi['bookings'] ?></div>
  </div>
  <div class="stat-card accent-success">
    <div class="stat-label">Completed Records</div>
    <div class="stat-value"><?= $kpi['records'] ?></div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Avg Rating</div>
    <div class="stat-value"><?= $kpi['avg_rate'] !== null ? h($kpi['avg_rate']) . '/5' : '—' ?></div>
  </div>
</div>

<!-- Offline Analytics Charts -->
<div class="grid-2">
  <section class="card">
    <h2>Bookings per Camp</h2>
    <?php if (!$camps): ?>
      <p class="muted mb-0">Create camps to view analytics.</p>
    <?php else: ?>
      <?php foreach (array_slice($camps, 0, 6) as $c):
        $b = (int)$c['bookings'];
        $pct = (int)round(($b / $maxCampBookings) * 100);
      ?>
        <div class="chart-row">
          <div class="chart-label" title="<?= h($c['title']) ?>"><?= h($c['title']) ?></div>
          <div class="chart-track"><div class="chart-bar" style="width:<?= $b > 0 ? max(4, $pct) : 0 ?>%"></div></div>
          <div class="chart-num"><?= $b ?></div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </section>

  <section class="card">
    <h2>Appointment Status Breakdown</h2>
    <?php foreach ($statusCounts as $label => $cnt):
      $pct = (int)round(($cnt / $maxStatus) * 100);
    ?>
      <div class="chart-row">
        <div class="chart-label"><span class="badge <?= status_badge_class($label) ?>"><?= h($label) ?></span></div>
        <div class="chart-track"><div class="chart-bar" style="width:<?= $cnt > 0 ? max(4, $pct) : 0 ?>%"></div></div>
        <div class="chart-num"><?= $cnt ?></div>
      </div>
    <?php endforeach; ?>
  </section>
</div>

<!-- Create Camp Form -->
<section class="card" id="create-camp">
  <h2>Create New Health Camp</h2>
  <form method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="create_camp">
    <div class="form-grid">
      <div class="form-group">
        <label for="title">Camp Title *</label>
        <input id="title" name="title" required placeholder="e.g. Annual Blood Donation & Checkup Camp">
      </div>
      <div class="form-group">
        <label for="location">Location / Venue *</label>
        <input id="location" name="location" required placeholder="e.g. College Auditorium">
      </div>
      <div class="form-group">
        <label for="camp_date">Date *</label>
        <input id="camp_date" type="date" name="camp_date" min="<?= date('Y-m-d') ?>" required>
      </div>
      <div class="form-group">
        <label for="camp_time">Start Time</label>
        <input id="camp_time" type="time" name="camp_time">
      </div>
      <div class="form-group">
        <label for="max_capacity">Max Capacity</label>
        <input id="max_capacity" type="number" name="max_capacity" min="1" max="5000" value="100" required>
      </div>
      <div class="form-group">
        <label for="doctor_id">Assign Lead Doctor</label>
        <select id="doctor_id" name="doctor_id">
          <option value="">— Assign later —</option>
          <?php foreach ($doctors as $d): ?>
            <option value="<?= (int)$d['id'] ?>"><?= h($d['name']) ?><?= $d['specialization'] ? ' (' . h($d['specialization']) . ')' : '' ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <div class="form-group">
      <label for="services">Services Offered (comma-separated)</label>
      <input id="services" name="services" placeholder="e.g. BP Check, BMI, Blood Sugar, Eye Checkup">
    </div>
    <div class="form-group">
      <label for="description">Description</label>
      <textarea id="description" name="description" placeholder="Brief overview of the health camp and who should attend..."></textarea>
    </div>
    <button type="submit">Create Health Camp</button>
  </form>
</section>

<!-- Camps Table -->
<section class="card">
  <h2>Manage Health Camps</h2>
  <?php if (!$camps): ?>
    <p class="muted mb-0">No camps created yet.</p>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Camp</th>
            <th>Date &amp; Time</th>
            <th>Lead Doctor</th>
            <th>Bookings</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($camps as $c): ?>
            <tr>
              <td><strong><?= h($c['title']) ?></strong><br><span class="muted text-sm"><?= h($c['location']) ?></span></td>
              <td><?= h(format_date($c['camp_date'])) ?><br><span class="muted text-sm"><?= h(format_time($c['camp_time'])) ?></span></td>
              <td><?= h($c['doctor_name'] ?: 'Unassigned') ?></td>
              <td><?= (int)$c['bookings'] ?> / <?= (int)$c['max_capacity'] ?></td>
              <td>
                <form method="post" class="inline-form">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="camp_status">
                  <input type="hidden" name="camp_id" value="<?= (int)$c['id'] ?>">
                  <select name="status" onchange="this.form.submit()" style="width:auto;padding:5px 8px;font-size:0.83rem">
                    <?php foreach (['Upcoming', 'Ongoing', 'Completed', 'Cancelled'] as $st): ?>
                      <option value="<?= $st ?>" <?= $c['status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                    <?php endforeach; ?>
                  </select>
                </form>
              </td>
              <td>
                <div class="btn-group">
                  <a href="edit_camp.php?id=<?= (int)$c['id'] ?>" class="btn btn-outline btn-sm">Edit</a>
                  <form method="post" class="inline-form" onsubmit="return confirm('Delete this camp and all its bookings?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete_camp">
                    <input type="hidden" name="camp_id" value="<?= (int)$c['id'] ?>">
                    <button type="submit" class="btn-danger btn-sm">Delete</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<!-- User Management -->
<section class="card" id="users">
  <div class="card-header">
    <h2>User Accounts &amp; Roles</h2>
    <form method="get" class="btn-group">
      <input type="search" name="uq" value="<?= h($userQuery) ?>" placeholder="Search users..." style="width:200px;padding:6px 10px">
      <button type="submit" class="btn-sm">Search</button>
      <?php if ($userQuery !== ''): ?>
        <a href="admin.php#users" class="btn btn-outline btn-sm">Clear</a>
      <?php endif; ?>
    </form>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Name</th>
          <th>Email &amp; Phone</th>
          <th>Role</th>
          <th>Manage Role</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($users as $u): ?>
          <tr>
            <td><strong><?= h($u['name']) ?></strong><?= $u['specialization'] ? '<br><span class="muted text-sm">' . h($u['specialization']) . '</span>' : '' ?></td>
            <td><?= h($u['email']) ?><br><span class="muted text-sm"><?= h($u['phone'] ?: '—') ?></span></td>
            <td><span class="badge <?= $u['role'] === 'admin' ? 'badge-warning' : ($u['role'] === 'doctor' ? 'badge-info' : 'badge-neutral') ?>"><?= ucfirst(h($u['role'])) ?></span></td>
            <td>
              <?php if ($u['role'] === 'patient'): ?>
                <form method="post" class="btn-group">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="update_role">
                  <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                  <input type="hidden" name="new_role" value="doctor">
                  <input type="text" name="specialization" placeholder="Specialization" style="width:140px;padding:5px 8px;font-size:0.82rem">
                  <button type="submit" class="btn-sm">Make Doctor</button>
                </form>
              <?php elseif ($u['role'] === 'doctor'): ?>
                <form method="post" class="inline-form" onsubmit="return confirm('Change this doctor back to patient?');">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="update_role">
                  <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                  <input type="hidden" name="new_role" value="patient">
                  <button type="submit" class="btn-outline btn-sm">Set as Patient</button>
                </form>
              <?php else: ?>
                <span class="muted text-sm">Protected</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<!-- Patient Feedback -->
<section class="card">
  <h2>Recent Patient Feedback</h2>
  <?php if (!$feedbacks): ?>
    <p class="muted mb-0">No feedback submitted yet.</p>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead>
          <tr><th>Camp</th><th>Patient</th><th>Rating</th><th>Comments</th><th>Date</th></tr>
        </thead>
        <tbody>
          <?php foreach ($feedbacks as $f): ?>
            <tr>
              <td><?= h($f['camp_title']) ?></td>
              <td><?= h($f['patient_name']) ?></td>
              <td><span class="stars"><?= str_repeat('★', (int)$f['rating']) . str_repeat('☆', 5 - (int)$f['rating']) ?></span></td>
              <td><?= h($f['comments'] ?: '—') ?></td>
              <td class="muted text-sm"><?= h(format_date($f['created_at'])) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?php include 'includes/footer.php'; ?>
