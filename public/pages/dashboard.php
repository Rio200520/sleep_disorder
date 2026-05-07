<?php
// public/pages/dashboard.php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/predictor.php';
requireLogin();
$pageTitle  = 'Dashboard';
$prediction = null;
$confidence = null;
$resultKey  = '';
$formData   = [];

// Quick stats
$pdo        = db();
$userId     = (int)$_SESSION['user_id'];
$totalStmt  = $pdo->prepare('SELECT COUNT(*) FROM predictions WHERE user_id=?');
$totalStmt->execute([$userId]);
$totalPred  = (int)$totalStmt->fetchColumn();

$noneStmt   = $pdo->prepare("SELECT COUNT(*) FROM predictions WHERE user_id=? AND prediction_result='None'");
$noneStmt->execute([$userId]);
$totalNone  = (int)$noneStmt->fetchColumn();

$lastStmt   = $pdo->prepare('SELECT prediction_result, created_at FROM predictions WHERE user_id=? ORDER BY id DESC LIMIT 1');
$lastStmt->execute([$userId]);
$lastPred   = $lastStmt->fetch();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['predict'])) {
    $validation = validatePredictionInput($_POST);

    if (!$validation['valid']) {
        foreach ($validation['errors'] as $e) {
            setFlash('error', $e);
        }
        $formData = $_POST;
    } else {
        $data   = $validation['data'];
        $result = callMLAPI($data);

        $prediction = $result['prediction'];
        $confidence = $result['confidence'];
        $source     = $result['source'];

        savePrediction($userId, $data, $prediction, $confidence);
        logActivity($userId, "Submitted Prediction — Result: {$prediction}");
        setFlash('success', 'Prediction completed successfully!');

        $totalPred++;
        if ($prediction === 'None') $totalNone++;
        $lastPred = ['prediction_result' => $prediction, 'created_at' => date('Y-m-d H:i:s')];
    }
}

$riskPct = $totalPred > 0 ? round((($totalPred - $totalNone) / $totalPred) * 100) : 0;

function resultClass(string $p): string {
    return match($p) {
        'Sleep Apnea' => 'apnea',
        'Insomnia'    => 'insomnia',
        default       => 'none',
    };
}
function resultIcon(string $p): string {
    return match($p) {
        'Sleep Apnea' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/>',
        'Insomnia'    => '<path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.718 9.718 0 0118 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 003 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 009.002-5.998z"/>',
        default       => '<path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>',
    };
}

function fv(string $key, array $fd, $default = ''): string {
    return htmlspecialchars($fd[$key] ?? $default, ENT_QUOTES, 'UTF-8');
}
    
include __DIR__ . '/../../includes/header.php';
?>

<!-- Spinner -->
<div class="spinner-overlay" id="spinnerOverlay">
    <div class="spinner-box">
        <div class="spinner-ring"></div>
        <span class="spinner-text">Analyzing your health data…</span>
    </div>
</div>

<div class="page-header">
    <div class="page-header-text">
        <h1>Sleep Disorder Prediction</h1>
        <p>Enter your health data below to receive an AI-powered sleep disorder assessment.</p>
    </div>
</div>

<!-- Stats -->
<div class="stats-grid">
    <div class="stat-card stat-card--blue">
        <span class="stat-label">Total Predictions</span>
        <span class="stat-value"><?= $totalPred ?></span>
        <span class="stat-sub">All time</span>
    </div>
    <div class="stat-card stat-card--green">
        <span class="stat-label">No Disorder</span>
        <span class="stat-value"><?= $totalNone ?></span>
        <span class="stat-sub"><?= $totalPred > 0 ? round(($totalNone/$totalPred)*100) : 0 ?>% of results</span>
    </div>
    <div class="stat-card stat-card--amber">
        <span class="stat-label">Risk Rate</span>
        <span class="stat-value"><?= $riskPct ?>%</span>
        <span class="stat-sub">Disorder detected</span>
    </div>
    <div class="stat-card stat-card--<?= $lastPred ? resultClass($lastPred['prediction_result']) === 'none' ? 'green' : 'red' : 'blue' ?>">
        <span class="stat-label">Last Result</span>
        <span class="stat-value" style="font-size:1rem;padding-top:4px"><?= $lastPred ? sanitize($lastPred['prediction_result']) : '—' ?></span>
        <span class="stat-sub"><?= $lastPred ? date('M j, Y', strtotime($lastPred['created_at'])) : 'No predictions yet' ?></span>
    </div>
</div>

<!-- Prediction Form -->
<div class="card" style="animation:fadeUp .35s ease">
    <div class="card-header">
        <div class="card-icon card-icon--blue">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                <path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
            </svg>
        </div>
        <div>
            <h3>Health Assessment Form</h3>
            <p style="font-size:.82rem;color:var(--neutral-400);margin-top:2px">All fields are required for accurate prediction</p>
        </div>
    </div>
    <div class="card-body">
        <form id="predictionForm" method="POST" action="" novalidate>
            <div class="form-grid">

                <!-- SECTION: Demographics -->
                <div class="section-divider">
                    <span>👤 Demographics</span>
                </div>

                <div class="form-group">
                    <label for="gender">Gender <span class="required">*</span></label>
                    <select id="gender" name="gender" required>
                        <option value="">Select gender…</option>
                        <option value="Male"   <?= fv('gender',$formData)==='Male'   ? 'selected' : '' ?>>Male</option>
                        <option value="Female" <?= fv('gender',$formData)==='Female' ? 'selected' : '' ?>>Female</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="age">Age <span class="required">*</span></label>
                    <input type="number" id="age" name="age" min="1" max="120"
                           value="<?= fv('age',$formData) ?>" placeholder="e.g. 35" required>
                </div>

                <div class="form-group">
                    <label for="occupation">Occupation <span class="required">*</span></label>
                    <input type="text" id="occupation" name="occupation"
                           value="<?= fv('occupation',$formData) ?>" placeholder="e.g. Nurse, Engineer…" required>
                </div>

                <div class="form-group">
                    <label for="bmi_category">BMI Category <span class="required">*</span></label>
                    <select id="bmi_category" name="bmi_category" required>
                        <option value="">Select category…</option>
                        <option value="Normal"     <?= fv('bmi_category',$formData)==='Normal'     ? 'selected' : '' ?>>Normal</option>
                        <option value="Overweight" <?= fv('bmi_category',$formData)==='Overweight' ? 'selected' : '' ?>>Overweight</option>
                        <option value="Obese"      <?= fv('bmi_category',$formData)==='Obese'      ? 'selected' : '' ?>>Obese</option>
                    </select>
                </div>

                <!-- SECTION: Sleep Metrics -->
                <div class="section-divider">
                    <span>😴 Sleep Metrics</span>
                </div>

                <div class="form-group">
                    <label for="sleep_duration">Sleep Duration (hrs/night) <span class="required">*</span></label>
                    <input type="number" id="sleep_duration" name="sleep_duration"
                           min="0" max="24" step="0.1"
                           value="<?= fv('sleep_duration',$formData,'7.0') ?>" placeholder="e.g. 7.5" required>
                </div>

                <div class="form-group">
                    <label for="quality_sleep">Quality of Sleep (1–10) <span class="required">*</span></label>
                    <div class="range-wrapper">
                        <input type="range" id="quality_sleep" name="quality_sleep"
                               min="1" max="10" value="<?= fv('quality_sleep',$formData,'5') ?>">
                        <span class="range-val" id="quality_sleep_val"><?= fv('quality_sleep',$formData,'5') ?></span>
                    </div>
                    <span class="field-hint">1 = Very poor &nbsp;·&nbsp; 10 = Excellent</span>
                </div>

                <!-- SECTION: Lifestyle -->
                <div class="section-divider">
                    <span>🏃 Lifestyle</span>
                </div>

                <div class="form-group">
                    <label for="physical_activity">Physical Activity Level (1–100) <span class="required">*</span></label>
                    <div class="range-wrapper">
                        <input type="range" id="physical_activity" name="physical_activity"
                               min="1" max="100" value="<?= fv('physical_activity',$formData,'50') ?>">
                        <span class="range-val" id="physical_activity_val"><?= fv('physical_activity',$formData,'50') ?></span>
                    </div>
                    <span class="field-hint">1 = Sedentary &nbsp;·&nbsp; 100 = Highly active</span>
                </div>

                <div class="form-group">
                    <label for="stress_level">Stress Level (1–10) <span class="required">*</span></label>
                    <div class="range-wrapper">
                        <input type="range" id="stress_level" name="stress_level"
                               min="1" max="10" value="<?= fv('stress_level',$formData,'5') ?>">
                        <span class="range-val" id="stress_level_val"><?= fv('stress_level',$formData,'5') ?></span>
                    </div>
                    <span class="field-hint">1 = Very low &nbsp;·&nbsp; 10 = Extremely high</span>
                </div>

                <div class="form-group">
                    <label for="daily_steps">Daily Steps <span class="required">*</span></label>
                    <input type="number" id="daily_steps" name="daily_steps"
                           min="0" value="<?= fv('daily_steps',$formData,'5000') ?>" placeholder="e.g. 8000" required>
                </div>

                <!-- SECTION: Cardiovascular -->
                <div class="section-divider">
                    <span>❤️ Cardiovascular</span>
                </div>

                <div class="form-group">
                    <label for="blood_pressure">Blood Pressure <span class="required">*</span></label>
                    <input type="text" id="blood_pressure" name="blood_pressure"
                           value="<?= fv('blood_pressure',$formData) ?>" placeholder="e.g. 126/83"
                           pattern="\d{2,3}/\d{2,3}" required>
                    <span class="field-hint">Format: systolic/diastolic (e.g. 120/80)</span>
                </div>

                <div class="form-group">
                    <label for="heart_rate">Resting Heart Rate (bpm) <span class="required">*</span></label>
                    <input type="number" id="heart_rate" name="heart_rate"
                           min="30" max="200" value="<?= fv('heart_rate',$formData,'72') ?>" placeholder="e.g. 72" required>
                </div>

                <!-- Submit -->
                <div class="form-group form-group--full" style="margin-top:12px">
                    <div class="btn-group">
                        <button type="submit" name="predict" class="btn btn--primary btn--lg">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                                <path d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/>
                            </svg>
                            Analyze & Predict
                        </button>
                        <button type="reset" class="btn btn--secondary btn--lg">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                                <path d="M3 12a9 9 0 109-9M3 3v5h5"/>
                            </svg>
                            Reset Form
                        </button>
                    </div>
                </div>

            </div>
        </form>
    </div>
</div>

<!-- Prediction Result -->
<?php if ($prediction): ?>
<?php
$rk = resultClass($prediction);
$badge = match($rk) {
    'none'    => 'None Detected',
    'apnea'   => 'Sleep Apnea',
    'insomnia'=> 'Insomnia',
    default   => $prediction,
};
?>
<div class="result-card" id="resultCard">
    <div class="result-header result-header--<?= $rk ?>">
        <div class="result-icon result-icon--<?= $rk ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <?= resultIcon($prediction) ?>
            </svg>
        </div>
        <div>
            <div class="result-title">
                <?= $rk === 'none' ? 'No Sleep Disorder Detected' : $prediction . ' Detected' ?>
            </div>
            <div class="result-subtitle">
                <?php if ($rk === 'none'): ?>
                    Your sleep patterns appear healthy. Keep maintaining good habits!
                <?php elseif ($rk === 'apnea'): ?>
                    Signs of Sleep Apnea detected. Please consult a sleep specialist.
                <?php else: ?>
                    Signs of Insomnia detected. Consider lifestyle changes and professional advice.
                <?php endif; ?>
            </div>
        </div>
        <span class="result-badge badge--<?= $rk ?>"><?= sanitize($badge) ?></span>
    </div>

    <?php if ($confidence): ?>
    <div class="confidence-bar">
        <div class="confidence-label">
            <span>Model Confidence</span>
            <span><?= round($confidence) ?>%</span>
        </div>
        <div class="bar-track">
            <div class="bar-fill bar-fill--<?= $rk ?>" data-width="<?= round($confidence) ?>" style="width:0"></div>
        </div>
    </div>
    <?php endif; ?>

    <div style="padding:0 24px 24px">
        <a href="<?= BASE_URL ?>/pages/history.php" class="btn btn--secondary btn--sm">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/></svg>
            View Full History
        </a>
    </div>
</div>

<script>
document.getElementById('resultCard').scrollIntoView({ behavior: 'smooth', block: 'start' });
</script>
<?php endif; ?>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
