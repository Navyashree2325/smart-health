<?php
require 'config.php';
require_role('patient');

$uid = (int)current_user()['id'];

// Handle POST actions (book, cancel, feedback)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'book') {
        $campId = (int)($_POST['camp_id'] ?? 0);
        try {
            $pdo->beginTransaction();
            $check = $pdo->prepare(
                "SELECT id, title, max_capacity, status, camp_date
                 FROM camps WHERE id = ? FOR UPDATE"
            );
            $check->execute([$campId]);
            $camp = $check->fetch();

            if (!$camp || $camp['camp_date'] < date('Y-m-d') || !in_array($camp['status'], ['Upcoming', 'Ongoing'], true)) {
                $pdo->rollBack();
                set_flash('error', 'This health camp is no longer open for booking.');
            } else {
                $dup = $pdo->prepare('SELECT id, status FROM appointments WHERE patient_id = ? AND camp_id = ?');
                $dup->execute([$uid, $campId]);
                $existing = $dup->fetch();

                $cnt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE camp_id = ? AND status != 'Cancelled'");
                $cnt->execute([$campId]);
                $bookedCount = (int)$cnt->fetchColumn();

                if ($existing && $existing['status'] !== 'Cancelled') {
                    $pdo->rollBack();
                    set_flash('error', 'You already have an active appointment for this camp.');
                } elseif ($bookedCount >= (int)$camp['max_capacity']) {
                    $pdo->rollBack();
                    set_flash('error', 'Sorry, this health camp has reached maximum capacity.');
                } else {
                    if ($existing && $existing['status'] === 'Cancelled') {
                        $upd = $pdo->prepare("UPDATE appointments SET status = 'Booked' WHERE id = ?");
                        $upd->execute([$existing['id']]);
                        $pdo->commit();
                        set_flash('success', 'Your cancelled booking has been re-activated.');
                    } else {
                        $tok = $pdo->prepare('SELECT COALESCE(MAX(token_no), 0) + 1 FROM appointments WHERE camp_id = ?');
                        $tok->execute([$campId]);
                        $tokenNo = (int)$tok->fetchColumn();
                        $tokenCode = make_token_code($campId, $tokenNo);

                        $ins = $pdo->prepare(
                            'INSERT INTO appointments (patient_id, camp_id, token_no, token_code, status)
                             VALUES (?, ?, ?, ?, ?)'
                        );
                        $ins->execute([$uid, $campId, $tokenNo, $tokenCode, 'Booked']);
                        $pdo->commit();
                        set_flash('success', "Booked! Your token is #{$tokenNo} ({$tokenCode}). View or print your token slip below.");
                    }
                }
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            set_flash('error', 'Could not complete booking. Please try again.');
        }
        header('Location: patient.php');
        exit;
    }

    if ($action === 'cancel') {
        $apptId = (int)($_POST['appointment_id'] ?? 0);
        $stmt = $pdo->prepare(
            "UPDATE appointments SET status = 'Cancelled'
             WHERE id = ? AND patient_id = ? AND status = 'Booked'"
        );
        $stmt->execute([$apptId, $uid]);
        if ($stmt->rowCount() > 0) {
            set_flash('success', 'Appointment cancelled.');
        } else {
            set_flash('error', 'Only booked appointments can be cancelled.');
        }
        header('Location: patient.php');
        exit;
    }

    if ($action === 'feedback') {
        $campId = (int)($_POST['camp_id'] ?? 0);
        $rating = (int)($_POST['rating'] ?? 0);
        $comments = trim($_POST['comments'] ?? '');

        $eligible = $pdo->prepare(
            "SELECT id FROM appointments WHERE patient_id = ? AND camp_id = ? AND status = 'Completed'"
        );
        $eligible->execute([$uid, $campId]);

        if (!$eligible->fetch() || $rating < 1 || $rating > 5) {
            set_flash('error', 'Please select a valid rating (1-5) for a completed camp.');
        } else {
            $ins = $pdo->prepare(
                'INSERT INTO feedback (camp_id, patient_id, rating, comments)
                 VALUES (?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE rating = VALUES(rating), comments = VALUES(comments)'
            );
            $ins->execute([$campId, $uid, $rating, $comments !== '' ? $comments : null]);
            set_flash('success', 'Thank you! Your feedback has been saved.');
        }
        header('Location: patient.php');
        exit;
    }
}

// Available upcoming camps with seat counts
$available = $pdo->query(
    "SELECT c.*, u.name AS doctor_name,
            (SELECT COUNT(*) FROM appointments a WHERE a.camp_id = c.id AND a.status != 'Cancelled') AS booked_count
     FROM camps c
     LEFT JOIN users u ON u.id = c.doctor_id
     WHERE c.camp_date >= CURDATE() AND c.status IN ('Upcoming', 'Ongoing')
     ORDER BY c.camp_date ASC, c.camp_time ASC"
)->fetchAll();

// Patient's own appointments
$mineStmt = $pdo->prepare(
    "SELECT a.*, c.title, c.camp_date, c.camp_time, c.location,
            hr.id AS record_id, hr.bmi, hr.bmi_category,
            fb.rating AS my_rating
     FROM appointments a
     JOIN camps c ON c.id = a.camp_id
     LEFT JOIN health_records hr ON hr.appointment_id = a.id
     LEFT JOIN feedback fb ON fb.camp_id = a.camp_id AND fb.patient_id = a.patient_id
     WHERE a.patient_id = ?
     ORDER BY c.camp_date DESC, a.created_at DESC"
);
$mineStmt->execute([$uid]);
$appointments = $mineStmt->fetchAll();

$bookedCampIds = [];
$statTotal = count($appointments);
$statUpcoming = 0;
$statCompleted = 0;
$completedCampsForFeedback = [];

foreach ($appointments as $a) {
    if ($a['status'] !== 'Cancelled') {
        $bookedCampIds[(int)$a['camp_id']] = true;
    }
    if (in_array($a['status'], ['Booked', 'Checked In'], true)) {
        $statUpcoming++;
    }
    if ($a['status'] === 'Completed') {
        $statCompleted++;
        $completedCampsForFeedback[$a['camp_id']] = $a['title'];
    }
}

$pageTitle = 'Patient Dashboard';
include 'includes/header.php';
?>

<div class="page-head">
  <div>
    <h1>Welcome, <?= h(current_user()['name']) ?></h1>
    <p>Book upcoming health camps, download your token slip, and access checkup reports.</p>
  </div>
  <a href="camps.php" class="btn btn-outline">Browse All Camps</a>
</div>

<div class="stats-grid">
  <div class="stat-card accent-navy">
    <div class="stat-label">Total Bookings</div>
    <div class="stat-value"><?= $statTotal ?></div>
  </div>
  <div class="stat-card accent-info">
    <div class="stat-label">Active / Upcoming</div>
    <div class="stat-value"><?= $statUpcoming ?></div>
  </div>
  <div class="stat-card accent-success">
    <div class="stat-label">Completed Checkups</div>
    <div class="stat-value"><?= $statCompleted ?></div>
  </div>
</div>

<section class="card">
  <h2>Book a Health Camp</h2>
  <?php if (!$available): ?>
    <p class="muted mb-0">No upcoming camps are currently open for booking.</p>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Camp</th>
            <th>Date &amp; Time</th>
            <th>Location</th>
            <th>Lead Doctor</th>
            <th>Seats</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($available as $c):
            $cid = (int)$c['id'];
            $booked = (int)$c['booked_count'];
            $cap = (int)$c['max_capacity'];
            $alreadyBooked = isset($bookedCampIds[$cid]);
          ?>
            <tr>
              <td><strong><?= h($c['title']) ?></strong><br><span class="muted text-sm"><?= h($c['services']) ?></span></td>
              <td><?= h(format_date($c['camp_date'])) ?><br><span class="muted text-sm"><?= h(format_time($c['camp_time'])) ?></span></td>
              <td><?= h($c['location']) ?></td>
              <td><?= h($c['doctor_name'] ?: 'TBA') ?></td>
              <td><?= $booked ?> / <?= $cap ?></td>
              <td>
                <?php if ($alreadyBooked): ?>
                  <span class="badge badge-success">Booked</span>
                <?php elseif ($booked >= $cap): ?>
                  <span class="badge badge-danger">Full</span>
                <?php else: ?>
                  <form method="post" class="inline-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="book">
                    <input type="hidden" name="camp_id" value="<?= $cid ?>">
                    <button type="submit" class="btn-sm">Book Slot</button>
                  </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<section class="card">
  <h2>My Appointments &amp; Health Records</h2>
  <?php if (!$appointments): ?>
    <p class="muted mb-0">You haven't booked any health camps yet.</p>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Token</th>
            <th>Camp</th>
            <th>Date &amp; Location</th>
            <th>Status</th>
            <th>BMI</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($appointments as $a): ?>
            <tr>
              <td>
                <span class="token-pill">#<?= (int)$a['token_no'] ?></span><br>
                <span class="muted text-sm"><?= h($a['token_code']) ?></span>
              </td>
              <td><strong><?= h($a['title']) ?></strong></td>
              <td><?= h(format_date($a['camp_date'])) ?><br><span class="muted text-sm"><?= h($a['location']) ?></span></td>
              <td><span class="badge <?= status_badge_class($a['status']) ?>"><?= h($a['status']) ?></span></td>
              <td>
                <?php if ($a['bmi'] !== null): ?>
                  <strong><?= h($a['bmi']) ?></strong>
                  <span class="badge <?= status_badge_class((string)$a['bmi_category']) ?>"><?= h($a['bmi_category']) ?></span>
                <?php else: ?>
                  <span class="muted">—</span>
                <?php endif; ?>
              </td>
              <td>
                <div class="btn-group">
                  <?php if ($a['status'] !== 'Cancelled'): ?>
                    <a class="btn btn-outline btn-sm" href="slip.php?id=<?= (int)$a['id'] ?>">Token Slip</a>
                  <?php endif; ?>
                  <?php if ($a['record_id']): ?>
                    <a class="btn btn-sm" href="record.php?id=<?= (int)$a['id'] ?>">View Report</a>
                  <?php endif; ?>
                  <?php if ($a['status'] === 'Booked'): ?>
                    <form method="post" class="inline-form" onsubmit="return confirm('Cancel this appointment?');">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="cancel">
                      <input type="hidden" name="appointment_id" value="<?= (int)$a['id'] ?>">
                      <button type="submit" class="btn-danger btn-sm">Cancel</button>
                    </form>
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

<?php if ($completedCampsForFeedback): ?>
  <section class="card">
    <h2>Share Camp Feedback</h2>
    <p class="muted">Rate your experience for completed camps to help organizers improve future events.</p>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="feedback">
      <div class="form-grid">
        <div class="form-group">
          <label for="fb_camp">Completed Camp</label>
          <select id="fb_camp" name="camp_id" required>
            <?php foreach ($completedCampsForFeedback as $cid => $title): ?>
              <option value="<?= (int)$cid ?>"><?= h($title) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label for="fb_rating">Rating</label>
          <select id="fb_rating" name="rating" required>
            <option value="5">★★★★★ (5 — Excellent)</option>
            <option value="4">★★★★☆ (4 — Good)</option>
            <option value="3">★★★☆☆ (3 — Average)</option>
            <option value="2">★★☆☆☆ (2 — Fair)</option>
            <option value="1">★☆☆☆☆ (1 — Poor)</option>
          </select>
        </div>
      </div>
      <div class="form-group">
        <label for="fb_comments">Comments (optional)</label>
        <textarea id="fb_comments" name="comments" placeholder="How was the camp organization, queue waiting time, and checkup?"></textarea>
      </div>
      <button type="submit">Submit Feedback</button>
    </form>
  </section>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
