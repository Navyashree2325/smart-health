<?php
// CSV Report Exporter (Admin Only)
// Streams Excel-compatible CSV files for camps, appointments, or health records.

require 'config.php';
require_role('admin');

$type = $_GET['type'] ?? '';

if (!in_array($type, ['camps', 'appointments', 'records'], true)) {
    http_response_code(400);
    exit('Invalid export type.');
}

// Prevent CSV formula injection in spreadsheet apps (Excel/Calc)
function csv_safe($value): string
{
    $str = (string)($value ?? '');
    if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
        return "'" . $str;
    }
    return $str;
}

$filename = 'health_camp_' . $type . '_' . date('Ymd_His') . '.csv';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$out = fopen('php://output', 'w');
// UTF-8 BOM for proper Excel rendering
fwrite($out, "\xEF\xBB\xBF");

if ($type === 'camps') {
    fputcsv($out, ['Camp ID', 'Title', 'Date', 'Time', 'Location', 'Services', 'Capacity', 'Bookings', 'Lead Doctor', 'Status']);
    $rows = $pdo->query(
        "SELECT c.id, c.title, c.camp_date, c.camp_time, c.location, c.services, c.max_capacity,
                (SELECT COUNT(*) FROM appointments a WHERE a.camp_id = c.id AND a.status != 'Cancelled') AS bookings,
                u.name AS doctor_name, c.status
         FROM camps c
         LEFT JOIN users u ON u.id = c.doctor_id
         ORDER BY c.camp_date DESC"
    )->fetchAll();
    foreach ($rows as $r) {
        fputcsv($out, array_map('csv_safe', [
            $r['id'], $r['title'], $r['camp_date'], $r['camp_time'], $r['location'],
            $r['services'], $r['max_capacity'], $r['bookings'], $r['doctor_name'] ?: 'Unassigned', $r['status']
        ]));
    }
} elseif ($type === 'appointments') {
    fputcsv($out, ['Appointment ID', 'Token Code', 'Token No', 'Patient Name', 'Email', 'Phone', 'Camp', 'Camp Date', 'Status', 'Booked At']);
    $rows = $pdo->query(
        "SELECT a.id, a.token_code, a.token_no, u.name, u.email, u.phone,
                c.title, c.camp_date, a.status, a.created_at
         FROM appointments a
         JOIN users u ON u.id = a.patient_id
         JOIN camps c ON c.id = a.camp_id
         ORDER BY c.camp_date DESC, a.token_no ASC"
    )->fetchAll();
    foreach ($rows as $r) {
        fputcsv($out, array_map('csv_safe', [
            $r['id'], $r['token_code'], $r['token_no'], $r['name'], $r['email'],
            $r['phone'], $r['title'], $r['camp_date'], $r['status'], $r['created_at']
        ]));
    }
} elseif ($type === 'records') {
    fputcsv($out, ['Token Code', 'Patient', 'Camp', 'Date', 'BP', 'Heart Rate', 'Blood Sugar', 'Temp (C)', 'Weight (kg)', 'Height (cm)', 'BMI', 'BMI Category', 'Doctor', 'Follow-up', 'Notes', 'Prescription']);
    $rows = $pdo->query(
        "SELECT a.token_code, p.name AS patient, c.title AS camp, c.camp_date,
                hr.blood_pressure, hr.heart_rate, hr.blood_sugar, hr.temperature,
                hr.weight, hr.height, hr.bmi, hr.bmi_category,
                d.name AS doctor, hr.follow_up_date, hr.notes, hr.prescription
         FROM health_records hr
         JOIN appointments a ON a.id = hr.appointment_id
         JOIN users p ON p.id = a.patient_id
         JOIN camps c ON c.id = a.camp_id
         LEFT JOIN users d ON d.id = hr.doctor_id
         ORDER BY c.camp_date DESC"
    )->fetchAll();
    foreach ($rows as $r) {
        fputcsv($out, array_map('csv_safe', array_values($r)));
    }
}

fclose($out);
exit;
