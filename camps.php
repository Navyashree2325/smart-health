<?php
require 'config.php';

$search = trim($_GET['q'] ?? '');
$statusFilter = trim($_GET['status'] ?? 'active');

$where = [];
$params = [];

if ($statusFilter === 'active') {
    $where[] = "c.camp_date >= CURDATE() AND c.status IN ('Upcoming', 'Ongoing')";
} elseif (in_array($statusFilter, ['Upcoming', 'Ongoing', 'Completed', 'Cancelled'], true)) {
    $where[] = 'c.status = ?';
    $params[] = $statusFilter;
}

if ($search !== '') {
    $where[] = '(c.title LIKE ? OR c.location LIKE ? OR c.services LIKE ?)';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$sql = "SELECT c.*, u.name AS doctor_name, u.specialization,
               (SELECT COUNT(*) FROM appointments a WHERE a.camp_id = c.id AND a.status != 'Cancelled') AS booked_count
        FROM camps c
        LEFT JOIN users u ON u.id = c.doctor_id";
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY c.camp_date ASC, c.camp_time ASC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$camps = $stmt->fetchAll();

$pageTitle = 'Health Camps';
include 'includes/header.php';
?>

<div class="page-head">
  <div>
    <h1>Health Camps Directory</h1>
    <p>Browse available community health camps, services offered, and remaining slots.</p>
  </div>
  <?php if (is_logged_in() && current_user()['role'] === 'admin'): ?>
    <a href="admin.php#create-camp" class="btn">+ Create New Camp</a>
  <?php endif; ?>
</div>

<form method="get" class="card filter-bar" style="padding:14px 16px">
  <input type="search" name="q" value="<?= h($search) ?>" placeholder="Search by camp name, location, or service (e.g. eye, BP, sugar)...">
  <select name="status">
    <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Active / Upcoming</option>
    <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>All Camps</option>
    <option value="Upcoming" <?= $statusFilter === 'Upcoming' ? 'selected' : '' ?>>Upcoming</option>
    <option value="Ongoing" <?= $statusFilter === 'Ongoing' ? 'selected' : '' ?>>Ongoing</option>
    <option value="Completed" <?= $statusFilter === 'Completed' ? 'selected' : '' ?>>Completed</option>
    <option value="Cancelled" <?= $statusFilter === 'Cancelled' ? 'selected' : '' ?>>Cancelled</option>
  </select>
  <button type="submit">Filter</button>
  <?php if ($search !== '' || $statusFilter !== 'active'): ?>
    <a href="camps.php" class="btn btn-outline">Reset</a>
  <?php endif; ?>
</form>

<?php if (!$camps): ?>
  <div class="card">
    <p class="mb-0">No health camps matched your search criteria.</p>
  </div>
<?php else: ?>
  <div class="grid">
    <?php foreach ($camps as $c):
      $booked = (int)$c['booked_count'];
      $cap = max(1, (int)$c['max_capacity']);
      $pct = min(100, (int)round(($booked / $cap) * 100));
      $services = array_filter(array_map('trim', explode(',', (string)$c['services'])));
      $isBookable = in_array($c['status'], ['Upcoming', 'Ongoing'], true) && $c['camp_date'] >= date('Y-m-d') && $booked < $cap;
    ?>
      <article class="camp-card">
        <div class="card-header" style="margin-bottom:6px">
          <span class="badge <?= status_badge_class($c['status']) ?>"><?= h($c['status']) ?></span>
          <span class="muted text-sm"><?= h(format_date($c['camp_date'])) ?></span>
        </div>
        <h3><?= h($c['title']) ?></h3>
        <?php if ($c['description']): ?>
          <p class="muted text-sm" style="margin:4px 0 10px"><?= nl2br(h($c['description'])) ?></p>
        <?php endif; ?>

        <div class="camp-meta">
          <span><strong>Time:</strong> <?= h(format_time($c['camp_time'])) ?></span>
          <span><strong>Location:</strong> <?= h($c['location']) ?></span>
          <?php if ($c['doctor_name']): ?>
            <span><strong>Doctor:</strong> <?= h($c['doctor_name']) ?><?= $c['specialization'] ? ' (' . h($c['specialization']) . ')' : '' ?></span>
          <?php endif; ?>
        </div>

        <?php if ($services): ?>
          <div class="service-tags">
            <?php foreach ($services as $svc): ?>
              <span class="service-tag"><?= h($svc) ?></span>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <div class="progress-wrap">
          <div class="progress-label">
            <span>Seats Filled</span>
            <span><?= $booked ?> / <?= $cap ?></span>
          </div>
          <div class="progress-bar">
            <div class="progress-fill <?= $booked >= $cap ? 'full' : '' ?>" style="width:<?= $pct ?>%"></div>
          </div>
        </div>

        <div class="camp-footer">
          <span class="muted text-sm"><?= max(0, $cap - $booked) ?> slots left</span>
          <?php if ($isBookable): ?>
            <?php if (is_logged_in() && current_user()['role'] === 'patient'): ?>
              <form method="post" action="patient.php" class="inline-form">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="book">
                <input type="hidden" name="camp_id" value="<?= (int)$c['id'] ?>">
                <button type="submit" class="btn-sm">Book Now</button>
              </form>
            <?php elseif (!is_logged_in()): ?>
              <a class="btn btn-sm" href="login.php">Login to Book</a>
            <?php endif; ?>
          <?php else: ?>
            <span class="badge badge-neutral"><?= $booked >= $cap ? 'Full' : h($c['status']) ?></span>
          <?php endif; ?>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
