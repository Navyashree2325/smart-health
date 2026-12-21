<?php
// =====================================================================
// Smart Health Camp Management System - Configuration & Helpers
// =====================================================================

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

$host   = 'localhost';
$dbname = 'smart_health_camp';
$dbuser = 'root';
$dbpass = ''; // Default XAMPP MySQL password is empty

try {
    $pdo = new PDO(
        "mysql:host={$host};dbname={$dbname};charset=utf8mb4",
        $dbuser,
        $dbpass,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    exit(
        '<!doctype html><html><head><meta charset="utf-8"><title>Database Error</title>'
        . '<style>body{font-family:Segoe UI,Arial,sans-serif;background:#f4f7f9;padding:40px;color:#1e2f3d}'
        . '.box{max-width:560px;margin:auto;background:#fff;padding:28px;border-radius:12px;box-shadow:0 4px 20px rgba(0,0,0,.08)}'
        . 'h2{color:#b42318;margin-top:0}code{background:#eef3f7;padding:2px 6px;border-radius:4px}</style></head>'
        . '<body><div class="box"><h2>Database Connection Failed</h2>'
        . '<p>Make sure <strong>MySQL</strong> is running in XAMPP, <code>database.sql</code> is imported into phpMyAdmin, '
        . 'and credentials in <code>config.php</code> are correct.</p></div></body></html>'
    );
}

define('APP_NAME', 'HealthCamp+');
define('APP_TITLE', 'Smart Health Camp Management System');

// -------------------- Output Escaping --------------------
function h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// -------------------- CSRF Protection --------------------
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . h(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        exit('Invalid or expired security token. Please go back, refresh the page, and try again.');
    }
}

// -------------------- Flash Messages --------------------
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array
{
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

// -------------------- Authentication Helpers --------------------
function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool
{
    return !empty($_SESSION['user']);
}

function require_login(): void
{
    if (!is_logged_in()) {
        set_flash('error', 'Please log in to continue.');
        header('Location: login.php');
        exit;
    }
}

function require_role(string ...$roles): void
{
    require_login();
    if (!in_array($_SESSION['user']['role'] ?? '', $roles, true)) {
        http_response_code(403);
        exit('Access denied. You do not have permission to view this page.');
    }
}

function redirect_dashboard(): void
{
    $role = $_SESSION['user']['role'] ?? '';
    if ($role === 'admin') {
        header('Location: admin.php');
    } elseif ($role === 'doctor') {
        header('Location: doctor.php');
    } else {
        header('Location: patient.php');
    }
    exit;
}

function dashboard_url(): string
{
    $role = $_SESSION['user']['role'] ?? '';
    if ($role === 'admin') return 'admin.php';
    if ($role === 'doctor') return 'doctor.php';
    return 'patient.php';
}

// -------------------- Domain Helpers --------------------
function calculate_bmi(?float $weightKg, ?float $heightCm): array
{
    if ($weightKg === null || $heightCm === null || $weightKg <= 0 || $heightCm <= 0) {
        return ['bmi' => null, 'category' => null];
    }
    $heightM = $heightCm / 100.0;
    $bmi = round($weightKg / ($heightM * $heightM), 1);

    if ($bmi < 18.5) {
        $category = 'Underweight';
    } elseif ($bmi < 25.0) {
        $category = 'Normal';
    } elseif ($bmi < 30.0) {
        $category = 'Overweight';
    } else {
        $category = 'Obese';
    }
    return ['bmi' => $bmi, 'category' => $category];
}

function status_badge_class(string $status): string
{
    return match (strtolower(trim($status))) {
        'completed', 'normal'       => 'badge-success',
        'checked in', 'ongoing'     => 'badge-info',
        'booked', 'upcoming'        => 'badge-primary',
        'cancelled', 'obese'        => 'badge-danger',
        'overweight', 'underweight' => 'badge-warning',
        default                     => 'badge-neutral',
    };
}

function format_date(?string $date): string
{
    if (!$date) return '—';
    $ts = strtotime($date);
    return $ts ? date('d M Y', $ts) : h($date);
}

function format_time(?string $time): string
{
    if (!$time) return 'All Day';
    $ts = strtotime($time);
    return $ts ? date('h:i A', $ts) : h($time);
}

function make_token_code(int $campId, int $tokenNo): string
{
    return sprintf('SHC-%03d-%03d', $campId, $tokenNo);
}
