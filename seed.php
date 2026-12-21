<?php
// =====================================================================
// One-Click Demo Data Loader (Academic Prototype Only)
// Creates demo Admin, Doctors, Patients, Camps, Appointments, Records,
// and Feedback using PHP's native password_hash().
// Safe to run multiple times — skips records that already exist.
// =====================================================================

require 'config.php';

$done = false;
$error = '';
$summary = [];

$existingUsers = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    try {
        $pdo->beginTransaction();

        $upsertUser = $pdo->prepare(
            'INSERT INTO users (name, email, password, role, phone, gender, age, specialization)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)'
        );

        $seedUsers = [
            ['System Admin',       'admin@healthcamp.local',   'Admin@123',   'admin',   '9876500001', 'Other',  35, null],
            ['Dr. Ananya Rao',     'ananya@healthcamp.local',  'Doctor@123',  'doctor',  '9876500011', 'Female', 38, 'General Medicine'],
            ['Dr. Karthik Shetty', 'karthik@healthcamp.local', 'Doctor@123',  'doctor',  '9876500012', 'Male',   42, 'Cardiology & Diabetology'],
            ['Gagan Deep',         'gagan@healthcamp.local',   'Patient@123', 'patient', '9876511101', 'Male',   20, null],
            ['Priya Nair',         'priya@healthcamp.local',   'Patient@123', 'patient', '9876511102', 'Female', 24, null],
            ['Rohan Kulkarni',     'rohan@healthcamp.local',   'Patient@123', 'patient', '9876511103', 'Male',   29, null],
        ];

        $ids = [];
        foreach ($seedUsers as [$name, $email, $plain, $role, $phone, $gender, $age, $spec]) {
            $hash = password_hash($plain, PASSWORD_DEFAULT);
            $upsertUser->execute([$name, $email, $hash, $role, $phone, $gender, $age, $spec]);
            $ids[$email] = (int)$pdo->lastInsertId();
        }
        $summary[] = '6 demo accounts ready (1 Admin, 2 Doctors, 3 Patients).';

        // Seed camps only if camps table is empty
        $campCount = (int)$pdo->query('SELECT COUNT(*) FROM camps')->fetchColumn();
        if ($campCount === 0) {
            $insCamp = $pdo->prepare(
                'INSERT INTO camps (title, description, camp_date, camp_time, location, services, max_capacity, doctor_id, status, created_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );

            $d1 = date('Y-m-d', strtotime('+5 days'));
            $d2 = date('Y-m-d', strtotime('+12 days'));
            $d3 = date('Y-m-d', strtotime('+20 days'));
            $dPast = date('Y-m-d', strtotime('-7 days'));

            $insCamp->execute([
                'Campus General Health & Wellness Camp',
                'Free routine physical checkup including vitals screening, BMI assessment, and general consultation for students and staff.',
                $d1, '09:00:00', 'College Auditorium, Main Block', 'BP Check, BMI, Temperature, Consultation', 60,
                $ids['ananya@healthcamp.local'], 'Upcoming', $ids['admin@healthcamp.local']
            ]);
            $c1 = (int)$pdo->lastInsertId();

            $insCamp->execute([
                'Heart & Diabetes Screening Drive',
                'Preventive screening for blood sugar, blood pressure, and cardiac risk counselling by specialist doctors.',
                $d2, '08:30:00', 'Community Health Centre, Jayanagar', 'Blood Sugar, BP, ECG, Diet Counselling', 50,
                $ids['karthik@healthcamp.local'], 'Upcoming', $ids['admin@healthcamp.local']
            ]);
            $c2 = (int)$pdo->lastInsertId();

            $insCamp->execute([
                'Eye & Dental Awareness Camp',
                'Comprehensive vision testing, dental checkup, and oral hygiene awareness program open to local residents.',
                $d3, '10:00:00', 'City Youth Club Hall, Malleshwaram', 'Vision Test, Dental Check, Oral Hygiene', 80,
                $ids['ananya@healthcamp.local'], 'Upcoming', $ids['admin@healthcamp.local']
            ]);
            $c3 = (int)$pdo->lastInsertId();

            $insCamp->execute([
                'Rural Primary Health Outreach',
                'Completed outreach camp providing essential checkups, fever screening, and preventive health guidance.',
                $dPast, '09:00:00', 'Gram Panchayat Hall, Devanahalli', 'General Checkup, BP, Sugar, Medicine', 40,
                $ids['karthik@healthcamp.local'], 'Completed', $ids['admin@healthcamp.local']
            ]);
            $c4 = (int)$pdo->lastInsertId();

            $summary[] = '4 sample health camps created (3 Upcoming, 1 Completed).';

            // Sample appointments
            $insAppt = $pdo->prepare(
                'INSERT INTO appointments (patient_id, camp_id, token_no, token_code, status) VALUES (?, ?, ?, ?, ?)'
            );
            $insAppt->execute([$ids['gagan@healthcamp.local'], $c4, 1, make_token_code($c4, 1), 'Completed']);
            $a1 = (int)$pdo->lastInsertId();
            $insAppt->execute([$ids['priya@healthcamp.local'], $c4, 2, make_token_code($c4, 2), 'Completed']);
            $a2 = (int)$pdo->lastInsertId();
            $insAppt->execute([$ids['rohan@healthcamp.local'], $c1, 1, make_token_code($c1, 1), 'Checked In']);
            $insAppt->execute([$ids['gagan@healthcamp.local'], $c1, 2, make_token_code($c1, 2), 'Booked']);
            $insAppt->execute([$ids['priya@healthcamp.local'], $c2, 1, make_token_code($c2, 1), 'Booked']);
            $summary[] = '5 sample appointments and token slips created.';

            // Sample health records
            $insRec = $pdo->prepare(
                'INSERT INTO health_records (appointment_id, blood_pressure, heart_rate, blood_sugar, temperature, weight, height, bmi, bmi_category, notes, prescription, follow_up_date, doctor_id)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $b1 = calculate_bmi(66.0, 173.0);
            $insRec->execute([
                $a1, '118/78', 74, '92 mg/dL (Fasting)', 36.7, 66.0, 173.0, $b1['bmi'], $b1['category'],
                'All vitals are within normal range. Maintain regular exercise and hydration.',
                'Multivitamin OD for 15 days. Drink 2.5-3L water daily.',
                date('Y-m-d', strtotime('+60 days')),
                $ids['karthik@healthcamp.local']
            ]);
            $b2 = calculate_bmi(68.5, 160.0);
            $insRec->execute([
                $a2, '126/82', 82, '114 mg/dL (Random)', 36.8, 68.5, 160.0, $b2['bmi'], $b2['category'],
                'Slightly elevated BMI. Recommended brisk walking 30 mins daily and balanced low-sugar diet.',
                'No medication required. Repeat BMI & BP check at next camp.',
                date('Y-m-d', strtotime('+30 days')),
                $ids['karthik@healthcamp.local']
            ]);
            $summary[] = '2 sample health records with BMI analysis added.';

            // Sample feedback
            $insFb = $pdo->prepare(
                'INSERT INTO feedback (camp_id, patient_id, rating, comments) VALUES (?, ?, ?, ?)'
            );
            $insFb->execute([$c4, $ids['gagan@healthcamp.local'], 5, 'Very well organized camp! Token queue saved a lot of waiting time.']);
            $insFb->execute([$c4, $ids['priya@healthcamp.local'], 4, 'Helpful doctors and clear digital report. Would appreciate more seating.']);
            $summary[] = '2 sample patient feedback entries added.';
        } else {
            $summary[] = 'Existing camps found — skipped creating duplicate sample camps.';
        }

        $pdo->commit();
        $done = true;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error = 'Seeding failed: ' . $e->getMessage();
    }
}

$pageTitle = 'Setup Demo Data';
include 'includes/header.php';
?>
<div class="auth-wrap wide">
  <div class="card">
    <h1>Setup Demo Data</h1>
    <p class="muted">
      Use this one-click setup tool for your VTU mini project demo. It safely creates sample users
      (using PHP's native <code>password_hash()</code>), health camps, appointments, vitals records, and feedback.
    </p>

    <?php if ($error): ?>
      <div class="alert alert-error"><?= h($error) ?></div>
    <?php endif; ?>

    <?php if ($done): ?>
      <div class="alert alert-success">Demo data loaded successfully!</div>
      <ul>
        <?php foreach ($summary as $line): ?>
          <li><?= h($line) ?></li>
        <?php endforeach; ?>
      </ul>

      <div class="demo-box">
        <strong>Demo Login Credentials</strong>
        <table>
          <thead><tr><th>Role</th><th>Email</th><th>Password</th></tr></thead>
          <tbody>
            <tr><td>Admin</td><td><code>admin@healthcamp.local</code></td><td><code>Admin@123</code></td></tr>
            <tr><td>Doctor</td><td><code>ananya@healthcamp.local</code></td><td><code>Doctor@123</code></td></tr>
            <tr><td>Doctor</td><td><code>karthik@healthcamp.local</code></td><td><code>Doctor@123</code></td></tr>
            <tr><td>Patient</td><td><code>gagan@healthcamp.local</code></td><td><code>Patient@123</code></td></tr>
          </tbody>
        </table>
      </div>

      <div class="mt-16 btn-group">
        <a href="login.php" class="btn">Go to Login</a>
        <a href="index.php" class="btn btn-outline">View Home Page</a>
      </div>
    <?php else: ?>
      <p>Currently registered accounts in database: <strong><?= $existingUsers ?></strong></p>
      <form method="post">
        <?= csrf_field() ?>
        <button type="submit">Load Demo Accounts &amp; Sample Camps</button>
        <a href="index.php" class="btn btn-outline">Cancel</a>
      </form>
      <p class="muted text-sm mt-16">
        <strong>Security note:</strong> Remove or disable <code>seed.php</code> before any real-world deployment.
      </p>
    <?php endif; ?>
  </div>
</div>
<?php include 'includes/footer.php'; ?>
