<?php
require 'config.php';
require_role('doctor');

$doctorId = (int)current_user()['id'];

// Handle quick status update (Check In)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'checkin') {
    verify_csrf();
    $apptId = (int)($_POST['appointment_id'] ?? 0);
    $upd = $pdo->prepare(
        "UPDATE appointments SET status = 'Checked In' WHERE id = ? AND status = 'Booked'"
    );
    $upd->execute([$apptId]);
    if ($upd->rowCount() > 0) {
        set_flash('success', 'Patient marked as Checked In.');
    }
    header('Location: doctor.php');
    exit;
}

$campFilter = (int)($_GET['camp_id'] ?? 0);
$statusFilter = trim($_GET['status'] ?? '');
$search = trim($_GET['q'] ?? '');

// Camps list for dropdown filter
$camps = $pdo->query(
    'SELECT id, title, camp_date, doctor_id FROM camps ORDER BY camp_date DESC'
)->fetchAll();

// Stats
$sc = $pdo->prepare('SELECT COUNT(*) FROM camps WHERE doctor_id = ?');
$sc->execute([$doctorId]);
$assignedCamps = (int)$sc->fetchColumn();

$statBooked = (int)$pdo->query("SELECT COUNT(*) FROM appointments WHERE status = 'Booked'")->fetchColumn();
$statCheckedIn = (int)$pdo->query("SELECT COUNT(*) FROM appointments WHERE status = 'Checked In'")->fetchColumn();
$statDoneStmt = $pdo->prepare('SELECT COUNT(*) FROM health_records WHERE doctor_id = ?');
$statDoneStmt->execute([$doctorId]);
$statMyCompleted = (int)$statDoneStmt->fetchColumn();

// Appointments query
$where = ["a.status != 'Cancelled'"];
$params = [];

if ($campFilter > 0) {
    $where[] = 'a.camp_id = ?';
    $params[] = $campFilter;
}
if (in_array($statusFilter, ['Booked', 'Checked In', 'Completed'], true)) {
    $where[] = 'a.status = ?';
    $params[] = $statusFilter;
}
if ($search !== '') {
    $where[] = '(u.name LIKE ? OR u.phone LIKE ? OR a.token_code LIKE ?)';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$sql = "SELECT a.id AS appointment_id, a.token_no, a.token_code, a.status,
               u.name AS patient_name, u.phone, u.gender, u.age,
               c.title, c.camp_date, c.location, c.doctor_id AS assigned_doctor_id,
               hr.id AS record_id, hr.bmi, hr.bmi_category
        FROM appointments a
        JOIN users u ON u.id = a.patient_id
        JOIN camps c ON c.id = a.camp_id
        LEFT JOIN health_records hr ON hr.appointment_id = a.id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY (c.doctor_id = ?) DESC, c.camp_date DESC, a.token_no ASC";
$params[] = $doctorId;

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$pageTitle = 'Doctor Dashboard';
include 'includes/header.php';
?>

<div class="page-head">
  <div>
    <h1>Doctor Dashboard</h1>
    <p>Manage patient queue check-ins, record vitals &amp; BMI, and issue checkup reports.</p>
  </div>
</div>

<div class="stats-grid">
  <div class="stat-card accent-navy">
    <div class="stat-label">Assigned Camps</div>
    <div class="stat-value"><?= $assignedCamps ?></div>
  </div>
  <div class="stat-card accent-warning">
    <div class="stat-label">Waiting (Booked)</div>
    <div class="stat-value"><?= $statBooked ?></div>
  </div>
  <div class="stat-card accent-info">
    <div class="stat-label">Checked In</div>
    <div class="stat-value"><?= $statCheckedIn ?></div>
  </div>
  <div class="stat-card accent-success">
    <div class="stat-label">Records by Me</div>
    <div class="stat-value"><?= $statMyCompleted ?></div>
  </div>
</div>

<form method="get" class="card filter-bar" style="padding:14px 16px">
  <input type="search" name="q" value="<?= h($search) ?>" placeholder="Search patient name, phone, or token code (e.g. SHC-001-002)...">
  <select name="camp_id">
    <option value="0">All Camps</option>
    <?php foreach ($camps as $c): ?>
      <option value="<?= (int)$c['id'] ?>" <?= $campFilter === (int)$c['id'] ? 'selected' : '' ?>>
        <?= h($c['title']) ?> (<?= h(format_date($c['camp_date'])) ?>)<?= (int)$c['doctor_id'] === $doctorId ? ' ★' : '' ?>
      </option>
    <?php endforeach; ?>
  </select>
  <select name="status">
    <option value="">All Statuses</option>
    <option value="Booked" <?= $statusFilter === 'Booked' ? 'selected' : '' ?>>Booked</option>
    <option value="Checked In" <?= $statusFilter === 'Checked In' ? 'selected' : '' ?>>Checked In</option>
    <option value="Completed" <?= $statusFilter === 'Completed' ? 'selected' : '' ?>>Completed</option>
  </select>
  <button type="submit">Filter</button>
  <?php if ($campFilter > 0 || $statusFilter !== '' || $search !== ''): ?>
    <a href="doctor.php" class="btn btn-outline">Reset</a>
  <?php endif; ?>
</form>

<section class="card">
  <h2>Patient Queue</h2>
  <?php if (!$rows): ?>
    <p class="muted mb-0">No active appointments match the current filter.</p>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Token</th>
            <th>Patient</th>
            <th>Camp &amp; Date</th>
            <th>Status</th>
            <th>BMI</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td>
                <span class="token-pill">#<?= (int)$r['token_no'] ?></span><br>
                <span class="muted text-sm"><?= h($r['token_code']) ?></span>
              </td>
              <td>
                <strong><?= h($r['patient_name']) ?></strong><br>
                <span class="muted text-sm">
                  <?= h($r['phone'] ?: 'No phone') ?>
                  <?php if ($r['age']): ?> &bull; <?= (int)$r['age'] ?>y<?php endif; ?>
                  <?php if ($r['gender']): ?> &bull; <?= h($r['gender']) ?><?php endif; ?>
                </span>
              </td>
              <td>
                <?= h($r['title']) ?>
                <?php if ((int)$r['assigned_doctor_id'] === $doctorId): ?>
                  <span class="badge badge-primary">Assigned</span>
                <?php endif; ?>
                <br><span class="muted text-sm"><?= h(format_date($r['camp_date'])) ?></span>
              </td>
              <td><span class="badge <?= status_badge_class($r['status']) ?>"><?= h($r['status']) ?></span></td>
              <td>
                <?php if ($r['bmi'] !== null): ?>
                  <strong><?= h($r['bmi']) ?></strong>
                  <span class="badge <?= status_badge_class((string)$r['bmi_category']) ?>"><?= h($r['bmi_category']) ?></span>
                <?php else: ?>
                  <span class="muted">—</span>
                <?php endif; ?>
              </td>
              <td>
                <div class="btn-group">
                  <?php if ($r['status'] === 'Booked'): ?>
                    <form method="post" class="inline-form">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="checkin">
                      <input type="hidden" name="appointment_id" value="<?= (int)$r['appointment_id'] ?>">
                      <button type="submit" class="btn-navy btn-sm">Check In</button>
                    </form>
                  <?php endif; ?>
                  <a class="btn btn-sm" href="add_record.php?id=<?= (int)$r['appointment_id'] ?>">
                    <?= $r['record_id'] ? 'Edit Record' : 'Add Record' ?>
                  </a>
                  <?php if ($r['record_id']): ?>
                    <a class="btn btn-outline btn-sm" href="record.php?id=<?= (int)$r['appointment_id'] ?>">Report</a>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?php include 'includes/footer.php'; ?>
