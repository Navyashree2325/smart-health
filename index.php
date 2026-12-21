<?php
require 'config.php';

// Live platform stats from MySQL
$stats = [
    'camps'    => (int)$pdo->query("SELECT COUNT(*) FROM camps WHERE status != 'Cancelled'")->fetchColumn(),
    'patients' => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'patient'")->fetchColumn(),
    'doctors'  => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'doctor'")->fetchColumn(),
    'records'  => (int)$pdo->query("SELECT COUNT(*) FROM health_records")->fetchColumn(),
];

// Featured upcoming camps (max 3)
$featuredStmt = $pdo->query(
    "SELECT c.*, u.name AS doctor_name,
            (SELECT COUNT(*) FROM appointments a WHERE a.camp_id = c.id AND a.status != 'Cancelled') AS booked_count
     FROM camps c
     LEFT JOIN users u ON u.id = c.doctor_id
     WHERE c.camp_date >= CURDATE() AND c.status IN ('Upcoming', 'Ongoing')
     ORDER BY c.camp_date ASC, c.camp_time ASC
     LIMIT 3"
);
$featured = $featuredStmt->fetchAll();

$pageTitle = 'Home';
include 'includes/header.php';
?>

<section class="hero">
  <div>
    <span class="hero-eyebrow">Community Healthcare Portal</span>
    <h1>Smarter Health Camps. Healthier Communities.</h1>
    <p>
      Digitize camp registration, automate token-based queues, track patient vitals &amp; BMI,
      and print verified appointment slips — all from one clean, role-based platform.
    </p>
    <div class="hero-actions">
      <a class="btn btn-light" href="camps.php">Explore Health Camps</a>
      <?php if (is_logged_in()): ?>
        <a class="btn btn-outline-light" href="<?= h(dashboard_url()) ?>">Open My Dashboard</a>
      <?php else: ?>
        <a class="btn btn-outline-light" href="register.php">Patient Registration</a>
      <?php endif; ?>
    </div>
  </div>

  <div class="hero-panel">
    <div class="hero-panel-grid">
      <div class="hero-stat">
        <strong><?= $stats['camps'] ?></strong>
        <span>Health Camps</span>
      </div>
      <div class="hero-stat">
        <strong><?= $stats['patients'] ?></strong>
        <span>Registered Patients</span>
      </div>
      <div class="hero-stat">
        <strong><?= $stats['doctors'] ?></strong>
        <span>Verified Doctors</span>
      </div>
      <div class="hero-stat">
        <strong><?= $stats['records'] ?></strong>
        <span>Digital Checkups</span>
      </div>
    </div>
  </div>
</section>

<div class="grid mb-16">
  <div class="card step-card mb-0">
    <div class="step-num">1</div>
    <h3>Register &amp; Book Online</h3>
    <p class="muted mb-0">Patients create an account, search camps by location or service, and book a slot with real-time capacity tracking.</p>
  </div>
  <div class="card step-card mb-0">
    <div class="step-num">2</div>
    <h3>Token Slip &amp; Queue</h3>
    <p class="muted mb-0">Every booking generates a sequential token number and printable barcode pass to eliminate long camp queues.</p>
  </div>
  <div class="card step-card mb-0">
    <div class="step-num">3</div>
    <h3>Digital Vitals &amp; Reports</h3>
    <p class="muted mb-0">Assigned doctors record BP, heart rate, blood sugar, BMI, and prescriptions. Patients view or print reports anytime.</p>
  </div>
</div>

<section class="mt-16">
  <div class="card-header">
    <h2>Upcoming Health Camps</h2>
    <a href="camps.php" class="btn btn-outline btn-sm">View All Camps</a>
  </div>

  <?php if (!$featured): ?>
    <div class="card">
      <p class="mb-0">No upcoming camps are published yet.
        <?php if ($stats['patients'] === 0 && $stats['doctors'] === 0): ?>
          First time running this project? <a href="seed.php"><strong>Load demo data in one click</strong></a>.
        <?php endif; ?>
      </p>
    </div>
  <?php else: ?>
    <div class="grid">
      <?php foreach ($featured as $c):
        $booked = (int)$c['booked_count'];
        $cap = max(1, (int)$c['max_capacity']);
        $pct = min(100, (int)round(($booked / $cap) * 100));
        $services = array_filter(array_map('trim', explode(',', (string)$c['services'])));
      ?>
        <article class="camp-card">
          <div class="card-header" style="margin-bottom:6px">
            <span class="badge <?= status_badge_class($c['status']) ?>"><?= h($c['status']) ?></span>
            <span class="muted text-sm"><?= h(format_date($c['camp_date'])) ?></span>
          </div>
          <h3><?= h($c['title']) ?></h3>
          <div class="camp-meta">
            <span><strong>Time:</strong> <?= h(format_time($c['camp_time'])) ?></span>
            <span><strong>Location:</strong> <?= h($c['location']) ?></span>
            <?php if ($c['doctor_name']): ?>
              <span><strong>Lead Doctor:</strong> <?= h($c['doctor_name']) ?></span>
            <?php endif; ?>
          </div>
          <?php if ($services): ?>
            <div class="service-tags">
              <?php foreach (array_slice($services, 0, 3) as $svc): ?>
                <span class="service-tag"><?= h($svc) ?></span>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
          <div class="progress-wrap">
            <div class="progress-label">
              <span>Capacity</span>
              <span><?= $booked ?> / <?= $cap ?> booked</span>
            </div>
            <div class="progress-bar">
              <div class="progress-fill <?= $booked >= $cap ? 'full' : '' ?>" style="width:<?= $pct ?>%"></div>
            </div>
          </div>
          <div class="camp-footer">
            <span class="muted text-sm"><?= max(0, $cap - $booked) ?> slots left</span>
            <a class="btn btn-sm" href="<?= is_logged_in() && current_user()['role'] === 'patient' ? 'patient.php' : 'login.php' ?>">
              <?= $booked >= $cap ? 'Full' : 'Book Slot' ?>
            </a>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<?php include 'includes/footer.php'; ?>
