<?php
// includes/predictor.php  —  ML model integration

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

/**
 * Call Flask ML API and return prediction result.
 * Falls back to rule-based heuristic if API is unavailable.
 */
function callMLAPI(array $data): array {
    $payload = json_encode($data);

    $ch = curl_init(ML_API_URL);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_CONNECTTIMEOUT => 5,
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($curlError || $httpCode !== 200) {
        // Fallback: rule-based heuristic
        return fallbackPredict($data);
    }

    $result = json_decode($response, true);
    if (!$result || !isset($result['prediction'])) {
        return fallbackPredict($data);
    }

    return [
        'prediction'  => $result['prediction'],
        'confidence'  => $result['confidence'] ?? null,
        'source'      => 'ml_api',
    ];
}

/**
 * Simple rule-based fallback when ML API is down.
 */
function fallbackPredict(array $d): array {
    $score = 0;

    if ($d['stress_level'] >= 7)        $score += 3;
    if ($d['quality_sleep'] <= 4)       $score += 3;
    if ($d['sleep_duration'] < 6)       $score += 2;
    if ($d['bmi_category'] === 'Obese') $score += 2;
    if ($d['heart_rate'] > 85)          $score += 1;
    if ($d['physical_activity'] < 30)   $score += 1;

    // Parse systolic BP
    $bp = explode('/', $d['blood_pressure']);
    if (isset($bp[0]) && (int)$bp[0] > 130) $score += 1;

    if ($score >= 7) {
        $prediction = 'Sleep Apnea';
        $confidence = min(95, 60 + $score * 3);
    } elseif ($score >= 4) {
        $prediction = 'Insomnia';
        $confidence = min(90, 50 + $score * 4);
    } else {
        $prediction = 'None';
        $confidence = min(95, 70 + (7 - $score) * 3);
    }

    return [
        'prediction'  => $prediction,
        'confidence'  => $confidence,
        'source'      => 'fallback',
    ];
}

/**
 * Save a prediction to the database and return inserted ID.
 */
function savePrediction(int $userId, array $input, string $prediction, ?float $confidence): int {
    $sql = '
        INSERT INTO predictions
            (user_id, gender, age, occupation, sleep_duration, quality_sleep,
             physical_activity, stress_level, bmi_category, blood_pressure,
             heart_rate, daily_steps, prediction_result, confidence)
        VALUES
            (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ';
    $stmt = db()->prepare($sql);
    $stmt->execute([
        $userId,
        $input['gender'],
        $input['age'],
        $input['occupation'],
        $input['sleep_duration'],
        $input['quality_sleep'],
        $input['physical_activity'],
        $input['stress_level'],
        $input['bmi_category'],
        $input['blood_pressure'],
        $input['heart_rate'],
        $input['daily_steps'],
        $prediction,
        $confidence,
    ]);
    return (int) db()->lastInsertId();
}

/**
 * Fetch paginated history for a user.
 */
function getUserHistory(int $userId, int $page = 1, int $perPage = 10): array {
    $offset = ($page - 1) * $perPage;
    $stmt = db()->prepare(
        'SELECT * FROM predictions WHERE user_id = ? ORDER BY created_at DESC LIMIT ? OFFSET ?'
    );
    $stmt->execute([$userId, $perPage, $offset]);
    $rows = $stmt->fetchAll();

    $count = db()->prepare('SELECT COUNT(*) FROM predictions WHERE user_id = ?');
    $count->execute([$userId]);
    $total = (int) $count->fetchColumn();

    return ['data' => $rows, 'total' => $total, 'pages' => ceil($total / $perPage)];
}

/**
 * Validate and sanitize prediction form input.
 * Returns ['valid' => bool, 'data' => array, 'errors' => array]
 */
function validatePredictionInput(array $post): array {
    $errors = [];
    $data   = [];

    $genders = ['Male', 'Female'];
    $bmis    = ['Normal', 'Overweight', 'Obese'];

    $data['gender']            = in_array($post['gender'] ?? '', $genders) ? $post['gender'] : null;
    $data['age']               = filter_var($post['age'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 120]]);
    $data['occupation']        = trim(substr($post['occupation'] ?? '', 0, 100));
    $data['sleep_duration']    = filter_var($post['sleep_duration'] ?? '', FILTER_VALIDATE_FLOAT);
    $data['quality_sleep']     = filter_var($post['quality_sleep'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 10]]);
    $data['physical_activity'] = filter_var($post['physical_activity'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100]]);
    $data['stress_level']      = filter_var($post['stress_level'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 10]]);
    $data['bmi_category']      = in_array($post['bmi_category'] ?? '', $bmis) ? $post['bmi_category'] : null;
    $data['blood_pressure']    = trim($post['blood_pressure'] ?? '');
    $data['heart_rate']        = filter_var($post['heart_rate'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 30, 'max_range' => 200]]);
    $data['daily_steps']       = filter_var($post['daily_steps'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);

    if (!$data['gender'])            $errors[] = 'Gender is required.';
    if ($data['age'] === false)      $errors[] = 'Age must be 1–120.';
    if (!$data['occupation'])        $errors[] = 'Occupation is required.';
    if ($data['sleep_duration'] === false || $data['sleep_duration'] < 0 || $data['sleep_duration'] > 24)
                                     $errors[] = 'Sleep duration must be 0–24 hours.';
    if ($data['quality_sleep'] === false)   $errors[] = 'Quality of sleep must be 1–10.';
    if ($data['physical_activity'] === false) $errors[] = 'Physical activity must be 1–100.';
    if ($data['stress_level'] === false)    $errors[] = 'Stress level must be 1–10.';
    if (!$data['bmi_category'])      $errors[] = 'BMI category is required.';
    if (!preg_match('/^\d{2,3}\/\d{2,3}$/', $data['blood_pressure']))
                                     $errors[] = 'Blood pressure must be in format 120/80.';
    if ($data['heart_rate'] === false) $errors[] = 'Heart rate must be 30–200 bpm.';
    if ($data['daily_steps'] === false) $errors[] = 'Daily steps must be a positive number.';

    return ['valid' => empty($errors), 'data' => $data, 'errors' => $errors];
}
