<?php
require 'config.php';
require_login();

$id = (int)($_GET['id'] ?? 0);
$user = current_user();

$sql = "SELECT a.id AS appointment_id, a.patient_id, a.token_no, a.token_code, a.status,
               c.title AS camp_title, c.camp_date, c.camp_time, c.location,
               p.name AS patient_name, p.email AS patient_email, p.phone AS patient_phone, p.gender, p.age,
               hr.blood_pressure, hr.heart_rate, hr.blood_sugar, hr.temperature,
               hr.weight, hr.height, hr.bmi, hr.bmi_category, hr.notes, hr.prescription,
               hr.follow_up_date, hr.created_at AS record_created_at, hr.updated_at AS record_updated_at,
               d.name AS doctor_name, d.specialization AS doctor_spec
        FROM appointments a
        JOIN camps c ON c.id = a.camp_id
        JOIN users p ON p.id = a.patient_id
        LEFT JOIN health_records hr ON hr.appointment_id = a.id
        LEFT JOIN users d ON d.id = hr.doctor_id
        WHERE a.id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$id]);
$r = $stmt->fetch();

if (!$r) {
    http_response_code(404);
    exit('Health record not found.');
}

// Patients can only view their own records; doctors and admins can view any
if ($user['role'] === 'patient' && (int)$r['patient_id'] !== (int)$user['id']) {
    http_response_code(403);
    exit('Access denied.');
}

$pageTitle = 'Health Checkup Report';
include 'includes/header.php';
?>

<div class="page-head no-print">
  <div>
    <h1>Digital Health Checkup Report</h1>
    <p>Token <?= h($r['token_code']) ?> — <?= h($r['camp_title']) ?></p>
  </div>
  <div class="btn-group">
    <a href="<?= h(dashboard_url()) ?>" class="btn btn-outline">&larr; Back</a>
    <?php if ($user['role'] === 'doctor'): ?>
      <a href="add_record.php?id=<?= (int)$r['appointment_id'] ?>" class="btn btn-outline">Edit Record</a>
    <?php endif; ?>
    <button type="button" onclick="window.print()" class="btn-navy">Print / Save PDF</button>
  </div>
</div>

<div class="card">
  <div class="card-header" style="border-bottom:2px solid var(--navy);padding-bottom:14px">
    <div>
      <h2 style="margin:0;color:var(--navy)"><?= h(APP_TITLE) ?></h2>
      <p class="muted mb-0">Health Checkup Summary Report</p>
    </div>
    <div style="text-align:right">
      <span class="token-pill"><?= h($r['token_code']) ?></span><br>
      <span class="muted text-sm"><?= h(format_date($r['camp_date'])) ?></span>
    </div>
  </div>

  <div class="slip-details mb-16">
    <div><strong>Patient Name</strong><?= h($r['patient_name']) ?></div>
    <div><strong>Camp</strong><?= h($r['camp_title']) ?></div>
    <div><strong>Age / Gender</strong><?= $r['age'] ? (int)$r['age'] . ' yrs' : '—' ?> / <?= h($r['gender'] ?: '—') ?></div>
    <div><strong>Location</strong><?= h($r['location']) ?></div>
    <div><strong>Contact</strong><?= h($r['patient_phone'] ?: $r['patient_email']) ?></div>
    <div><strong>Appointment Status</strong><span class="badge <?= status_badge_class($r['status']) ?>"><?= h($r['status']) ?></span></div>
  </div>

  <?php if (!$r['record_created_at']): ?>
    <div class="alert alert-info mb-0">
      The doctor has not recorded checkup measurements for this appointment yet.
    </div>
  <?php else: ?>
    <h3>Recorded Vitals</h3>
    <div class="vitals-grid">
      <div class="vital-box">
        <div class="v-label">Blood Pressure</div>
        <div class="v-value"><?= h($r['blood_pressure'] ?: '—') ?></div>
        <div class="muted text-sm">mmHg</div>
      </div>
      <div class="vital-box">
        <div class="v-label">Heart Rate</div>
        <div class="v-value"><?= $r['heart_rate'] !== null ? (int)$r['heart_rate'] : '—' ?></div>
        <div class="muted text-sm">bpm</div>
      </div>
      <div class="vital-box">
        <div class="v-label">Blood Sugar</div>
        <div class="v-value" style="font-size:1.1rem"><?= h($r['blood_sugar'] ?: '—') ?></div>
        <div class="muted text-sm">glucose</div>
      </div>
      <div class="vital-box">
        <div class="v-label">Temperature</div>
        <div class="v-value"><?= $r['temperature'] !== null ? h($r['temperature']) : '—' ?></div>
        <div class="muted text-sm">°C</div>
      </div>
      <div class="vital-box">
        <div class="v-label">Weight / Height</div>
        <div class="v-value" style="font-size:1.15rem">
          <?= $r['weight'] !== null ? h($r['weight']) . ' kg' : '—' ?> /
          <?= $r['height'] !== null ? h($r['height']) . ' cm' : '—' ?>
        </div>
        <div class="muted text-sm">anthropometry</div>
      </div>
      <div class="vital-box">
        <div class="v-label">BMI</div>
        <div class="v-value"><?= $r['bmi'] !== null ? h($r['bmi']) : '—' ?></div>
        <div>
          <?php if ($r['bmi_category']): ?>
            <span class="badge <?= status_badge_class((string)$r['bmi_category']) ?>"><?= h($r['bmi_category']) ?></span>
          <?php else: ?>
            <span class="muted text-sm">kg/m²</span>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <?php if ($r['notes']): ?>
      <div class="mt-16">
        <h3>Doctor Observations / Notes</h3>
        <p><?= nl2br(h($r['notes'])) ?></p>
      </div>
    <?php endif; ?>

    <?php if ($r['prescription']): ?>
      <div class="mt-16" style="background:#f5faf9;border-left:4px solid var(--teal);padding:14px 16px;border-radius:6px">
        <h3 style="margin-bottom:6px">Prescription &amp; Recommendations</h3>
        <p class="mb-0"><?= nl2br(h($r['prescription'])) ?></p>
      </div>
    <?php endif; ?>

    <?php if ($r['follow_up_date']): ?>
      <p class="mt-16"><strong>Recommended Follow-up Date:</strong> <?= h(format_date($r['follow_up_date'])) ?></p>
    <?php endif; ?>

    <div class="mt-16" style="border-top:1px solid var(--border);padding-top:12px;display:flex;justify-content:space-between;flex-wrap:wrap;gap:10px">
      <span class="muted text-sm">
        <strong>Examined by:</strong> <?= h($r['doctor_name'] ?: 'Doctor') ?>
        <?= $r['doctor_spec'] ? ' (' . h($r['doctor_spec']) . ')' : '' ?>
      </span>
      <span class="muted text-sm">
        <strong>Recorded:</strong> <?= h(date('d M Y, h:i A', strtotime($r['record_updated_at'] ?: $r['record_created_at']))) ?>
      </span>
    </div>
  <?php endif; ?>

  <p class="muted text-sm mt-16 mb-0">
    Note: This report is generated by an academic mini-project prototype and is not a clinical diagnosis.
  </p>
</div>

<?php include 'includes/footer.php'; ?>
