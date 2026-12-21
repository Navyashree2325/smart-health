<?php
require 'config.php';
require 'includes/barcode.php';
require_login();

$id = (int)($_GET['id'] ?? 0);
$user = current_user();

$stmt = $pdo->prepare(
    "SELECT a.id, a.patient_id, a.token_no, a.token_code, a.status, a.created_at,
            c.title AS camp_title, c.camp_date, c.camp_time, c.location, c.services,
            p.name AS patient_name, p.phone AS patient_phone, p.gender, p.age,
            d.name AS doctor_name
     FROM appointments a
     JOIN camps c ON c.id = a.camp_id
     JOIN users p ON p.id = a.patient_id
     LEFT JOIN users d ON d.id = c.doctor_id
     WHERE a.id = ?"
);
$stmt->execute([$id]);
$slip = $stmt->fetch();

if (!$slip) {
    http_response_code(404);
    exit('Appointment slip not found.');
}

if ($user['role'] === 'patient' && (int)$slip['patient_id'] !== (int)$user['id']) {
    http_response_code(403);
    exit('Access denied.');
}

$pageTitle = 'Appointment Token Slip';
include 'includes/header.php';
?>

<div class="page-head no-print">
  <div>
    <h1>Appointment Token Slip</h1>
    <p>Show this slip (printed or on your phone) at the camp registration desk.</p>
  </div>
  <div class="btn-group">
    <a href="<?= h(dashboard_url()) ?>" class="btn btn-outline">&larr; Back</a>
    <button type="button" onclick="window.print()" class="btn-navy">Print Slip</button>
  </div>
</div>

<div class="slip-card">
  <div class="slip-head">
    <div>
      <h2><?= h(APP_NAME) ?> — Camp Pass</h2>
      <div style="font-size:0.82rem;opacity:0.85"><?= h($slip['camp_title']) ?></div>
    </div>
    <span class="badge <?= status_badge_class($slip['status']) ?>"><?= h($slip['status']) ?></span>
  </div>

  <div class="slip-body">
    <div class="slip-token-row">
      <div class="muted text-sm" style="text-transform:uppercase;letter-spacing:0.6px;font-weight:700">Queue Token Number</div>
      <div class="big-token">#<?= (int)$slip['token_no'] ?></div>
      <div style="font-family:Consolas,monospace;font-weight:700;color:var(--navy);margin-top:4px"><?= h($slip['token_code']) ?></div>
    </div>

    <div class="slip-details">
      <div><strong>Patient Name</strong><?= h($slip['patient_name']) ?></div>
      <div><strong>Age / Gender</strong><?= $slip['age'] ? (int)$slip['age'] . ' yrs' : '—' ?> / <?= h($slip['gender'] ?: '—') ?></div>
      <div><strong>Date</strong><?= h(format_date($slip['camp_date'])) ?></div>
      <div><strong>Start Time</strong><?= h(format_time($slip['camp_time'])) ?></div>
      <div><strong>Venue</strong><?= h($slip['location']) ?></div>
      <div><strong>Lead Doctor</strong><?= h($slip['doctor_name'] ?: 'TBA') ?></div>
    </div>

    <?php if ($slip['services']): ?>
      <div class="mt-16">
        <strong class="muted text-sm" style="text-transform:uppercase;letter-spacing:0.4px">Services Included</strong>
        <div class="service-tags">
          <?php foreach (array_filter(array_map('trim', explode(',', $slip['services']))) as $svc): ?>
            <span class="service-tag"><?= h($svc) ?></span>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>

    <div class="slip-barcode">
      <?= render_code39_svg($slip['token_code'], 58, 2) ?>
      <div class="muted text-sm mt-16" style="margin-top:6px">
        Booked on <?= h(date('d M Y, h:i A', strtotime($slip['created_at']))) ?> &bull; Offline Code-39 Barcode Pass
      </div>
    </div>
  </div>
</div>

<?php include 'includes/footer.php'; ?>
