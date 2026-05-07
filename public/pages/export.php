<?php
// public/pages/export.php — Export predictions to CSV

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';
requireLogin();

$userId = (int)$_SESSION['user_id'];

$stmt = db()->prepare(
    'SELECT gender, age, occupation, sleep_duration, quality_sleep, physical_activity,
            stress_level, bmi_category, blood_pressure, heart_rate, daily_steps,
            prediction_result, confidence, created_at
     FROM predictions WHERE user_id=? ORDER BY created_at DESC'
);
$stmt->execute([$userId]);
$rows = $stmt->fetchAll();

$filename = 'sleepguard_history_' . date('Ymd_His') . '.csv';

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$out = fopen('php://output', 'w');
fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF)); // UTF-8 BOM for Excel

fputcsv($out, [
    'Gender','Age','Occupation','Sleep Duration (h)','Quality of Sleep (1-10)',
    'Physical Activity (1-100)','Stress Level (1-10)','BMI Category',
    'Blood Pressure','Heart Rate (bpm)','Daily Steps',
    'Prediction Result','Confidence (%)','Date/Time',
]);

foreach ($rows as $row) {
    fputcsv($out, [
        $row['gender'], $row['age'], $row['occupation'],
        $row['sleep_duration'], $row['quality_sleep'],
        $row['physical_activity'], $row['stress_level'],
        $row['bmi_category'], $row['blood_pressure'],
        $row['heart_rate'], $row['daily_steps'],
        $row['prediction_result'],
        $row['confidence'] ? round($row['confidence']) . '%' : '',
        $row['created_at'],
    ]);
}

fclose($out);
exit;
