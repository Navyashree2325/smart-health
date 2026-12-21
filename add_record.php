<?php
require 'config.php';
require_role('doctor');

$id = (int)($_GET['id'] ?? 0);
$q = $pdo->prepare(
    "SELECT a.id, a.token_no, a.token_code, a.status,
            u.name AS patient_name, u.gender, u.age, u.phone,
            c.title AS camp_title, c.camp_date, c.location
     FROM appointments a
     JOIN users u ON u.id = a.patient_id
     JOIN camps c ON c.id = a.camp_id
     WHERE a.id = ?"
);
$q->execute([$id]);
$appointment = $q->fetch();

if (!$appointment) {
    http_response_code(404);
    exit('Appointment not found.');
}

// Fetch existing record if editing
$recStmt = $pdo->prepare('SELECT * FROM health_records WHERE appointment_id = ?');
$recStmt->execute([$id]);
$rec = $recStmt->fetch() ?: [
    'blood_pressure' => '',
    'heart_rate'     => '',
    'blood_sugar'    => '',
    'temperature'    => '',
    'weight'         => '',
    'height'         => '',
    'notes'          => '',
    'prescription'   => '',
    'follow_up_date' => '',
];

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $bp        = trim($_POST['blood_pressure'] ?? '');
    $hr        = trim($_POST['heart_rate'] ?? '') !== '' ? (int)$_POST['heart_rate'] : null;
    $sugar     = trim($_POST['blood_sugar'] ?? '');
    $temp      = trim($_POST['temperature'] ?? '') !== '' ? (float)$_POST['temperature'] : null;
    $weight    = trim($_POST['weight'] ?? '') !== '' ? (float)$_POST['weight'] : null;
    $height    = trim($_POST['height'] ?? '') !== '' ? (float)$_POST['height'] : null;
    $notes     = trim($_POST['notes'] ?? '');
    $rx        = trim($_POST['prescription'] ?? '');
    $followUp  = trim($_POST['follow_up_date'] ?? '') !== '' ? trim($_POST['follow_up_date']) : null;

    if ($temp !== null && ($temp < 30 || $temp > 45)) {
        $error = 'Temperature should be between 30°C and 45°C.';
    } elseif ($hr !== null && ($hr < 30 || $hr > 240)) {
        $error = 'Heart rate should be between 30 and 240 bpm.';
    } elseif ($weight !== null && ($weight <= 0 || $weight > 400)) {
        $error = 'Please enter a valid weight in kg.';
    } elseif ($height !== null && ($height <= 0 || $height > 260)) {
        $error = 'Please enter a valid height in cm.';
    } else {
        $bmiInfo = calculate_bmi($weight, $height);

        $sql = "INSERT INTO health_records
                  (appointment_id, blood_pressure, heart_rate, blood_sugar, temperature, weight, height, bmi, bmi_category, notes, prescription, follow_up_date, doctor_id)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                  blood_pressure = VALUES(blood_pressure),
                  heart_rate     = VALUES(heart_rate),
                  blood_sugar    = VALUES(blood_sugar),
                  temperature    = VALUES(temperature),
                  weight         = VALUES(weight),
                  height         = VALUES(height),
                  bmi            = VALUES(bmi),
                  bmi_category   = VALUES(bmi_category),
                  notes          = VALUES(notes),
                  prescription   = VALUES(prescription),
                  follow_up_date = VALUES(follow_up_date),
                  doctor_id      = VALUES(doctor_id)";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $id,
            $bp !== '' ? $bp : null,
            $hr,
            $sugar !== '' ? $sugar : null,
            $temp,
            $weight,
            $height,
            $bmiInfo['bmi'],
            $bmiInfo['category'],
            $notes !== '' ? $notes : null,
            $rx !== '' ? $rx : null,
            $followUp,
            (int)current_user()['id'],
        ]);

        $pdo->prepare("UPDATE appointments SET status = 'Completed' WHERE id = ?")->execute([$id]);
        set_flash('success', 'Health record saved and appointment marked as Completed.');
        header('Location: record.php?id=' . $id);
        exit;
    }

    // Preserve posted values on validation error
    $rec = [
        'blood_pressure' => $bp,
        'heart_rate'     => $hr ?? '',
        'blood_sugar'    => $sugar,
        'temperature'    => $temp ?? '',
        'weight'         => $weight ?? '',
        'height'         => $height ?? '',
        'notes'          => $notes,
        'prescription'   => $rx,
        'follow_up_date' => $followUp ?? '',
    ];
}

$pageTitle = 'Record Patient Vitals';
include 'includes/header.php';
?>

<div class="page-head">
  <div>
    <h1>Patient Checkup Record</h1>
    <p>
      <strong><?= h($appointment['patient_name']) ?></strong>
      (Token #<?= (int)$appointment['token_no'] ?> &bull; <?= h($appointment['token_code']) ?>)
      — <?= h($appointment['camp_title']) ?>
    </p>
  </div>
  <a href="doctor.php" class="btn btn-outline">&larr; Back to Queue</a>
</div>

<div class="card">
  <div class="btn-group mb-16">
    <span class="badge badge-neutral">Date: <?= h(format_date($appointment['camp_date'])) ?></span>
    <?php if ($appointment['age']): ?><span class="badge badge-neutral">Age: <?= (int)$appointment['age'] ?> yrs</span><?php endif; ?>
    <?php if ($appointment['gender']): ?><span class="badge badge-neutral">Gender: <?= h($appointment['gender']) ?></span><?php endif; ?>
    <span class="badge <?= status_badge_class($appointment['status']) ?>"><?= h($appointment['status']) ?></span>
  </div>

  <?php if ($error): ?>
    <div class="alert alert-error"><?= h($error) ?></div>
  <?php endif; ?>

  <form method="post">
    <?= csrf_field() ?>

    <h3>Vital Measurements</h3>
    <div class="form-grid">
      <div class="form-group">
        <label for="blood_pressure">Blood Pressure (mmHg)</label>
        <input id="blood_pressure" name="blood_pressure" value="<?= h($rec['blood_pressure']) ?>" placeholder="e.g. 120/80">
      </div>
      <div class="form-group">
        <label for="heart_rate">Heart Rate (bpm)</label>
        <input id="heart_rate" type="number" name="heart_rate" min="30" max="240" value="<?= h($rec['heart_rate']) ?>" placeholder="e.g. 72">
      </div>
      <div class="form-group">
        <label for="blood_sugar">Blood Sugar</label>
        <input id="blood_sugar" name="blood_sugar" value="<?= h($rec['blood_sugar']) ?>" placeholder="e.g. 95 mg/dL (Fasting)">
      </div>
      <div class="form-group">
        <label for="temperature">Temperature (°C)</label>
        <input id="temperature" type="number" step="0.1" name="temperature" min="30" max="45" value="<?= h($rec['temperature']) ?>" placeholder="e.g. 36.8">
      </div>
      <div class="form-group">
        <label for="weight">Weight (kg)</label>
        <input id="weight" type="number" step="0.1" name="weight" min="1" max="400" value="<?= h($rec['weight']) ?>" placeholder="e.g. 65.5">
      </div>
      <div class="form-group">
        <label for="height">Height (cm)</label>
        <input id="height" type="number" step="0.1" name="height" min="30" max="260" value="<?= h($rec['height']) ?>" placeholder="e.g. 170">
      </div>
    </div>

    <div class="bmi-preview" id="bmiPreview">
      <div>
        <strong>Auto-Calculated BMI:</strong>
        <span id="bmiValue">—</span>
      </div>
      <span id="bmiCategory" class="badge badge-neutral">Enter weight &amp; height</span>
    </div>

    <h3>Clinical Notes &amp; Prescription</h3>
    <div class="form-group">
      <label for="notes">Doctor Observations / Notes</label>
      <textarea id="notes" name="notes" placeholder="Summary of checkup findings, lifestyle advice, or referrals..."><?= h($rec['notes']) ?></textarea>
    </div>

    <div class="form-group">
      <label for="prescription">Prescription / Recommendations</label>
      <textarea id="prescription" name="prescription" placeholder="Recommended medicines, dosage, or preventive steps..."><?= h($rec['prescription']) ?></textarea>
    </div>

    <div class="form-group" style="max-width:280px">
      <label for="follow_up_date">Follow-up Date (optional)</label>
      <input id="follow_up_date" type="date" name="follow_up_date" value="<?= h($rec['follow_up_date']) ?>">
    </div>

    <div class="btn-group mt-16">
      <button type="submit">Save Health Record</button>
      <a href="doctor.php" class="btn btn-outline">Cancel</a>
    </div>
  </form>

  <p class="muted text-sm mt-16 mb-0">
    Academic project disclaimer: Enter sample/educational measurements only. This application does not perform automated medical diagnosis.
  </p>
</div>

<script>
(function () {
  var wInput = document.getElementById('weight');
  var hInput = document.getElementById('height');
  var bmiVal = document.getElementById('bmiValue');
  var bmiCat = document.getElementById('bmiCategory');

  function updateBMI() {
    var w = parseFloat(wInput.value);
    var hCm = parseFloat(hInput.value);
    if (!w || !hCm || w <= 0 || hCm <= 0) {
      bmiVal.textContent = '—';
      bmiCat.textContent = 'Enter weight & height';
      bmiCat.className = 'badge badge-neutral';
      return;
    }
    var hM = hCm / 100;
    var bmi = w / (hM * hM);
    bmiVal.textContent = bmi.toFixed(1) + ' kg/m²';

    if (bmi < 18.5) {
      bmiCat.textContent = 'Underweight';
      bmiCat.className = 'badge badge-warning';
    } else if (bmi < 25) {
      bmiCat.textContent = 'Normal';
      bmiCat.className = 'badge badge-success';
    } else if (bmi < 30) {
      bmiCat.textContent = 'Overweight';
      bmiCat.className = 'badge badge-warning';
    } else {
      bmiCat.textContent = 'Obese';
      bmiCat.className = 'badge badge-danger';
    }
  }

  wInput.addEventListener('input', updateBMI);
  hInput.addEventListener('input', updateBMI);
  updateBMI();
})();
</script>

<?php include 'includes/footer.php'; ?>
