/* ============================================================
   SleepGuard AI — main.js
   ============================================================ */

document.addEventListener('DOMContentLoaded', () => {

    /* ── Sidebar toggle (mobile) ──────────────────────────── */
    const sidebar  = document.getElementById('sidebar');
    const toggle   = document.getElementById('sidebarToggle');
    const overlay  = document.getElementById('sidebarOverlay');

    if (toggle) {
        toggle.addEventListener('click', () => {
            sidebar.classList.toggle('open');
            overlay.classList.toggle('open');
        });
        overlay.addEventListener('click', () => {
            sidebar.classList.remove('open');
            overlay.classList.remove('open');
        });
    }

    /* ── Range slider live values ─────────────────────────── */
    document.querySelectorAll('input[type="range"]').forEach(r => {
        const display = document.getElementById(r.id + '_val');
        if (display) {
            display.textContent = r.value;
            r.addEventListener('input', () => { display.textContent = r.value; });
        }
    });

    /* ── Auto-dismiss flash messages ─────────────────────── */
    const flash = document.getElementById('flashMsg');
    if (flash) {
        setTimeout(() => {
            flash.style.transition = 'opacity .5s';
            flash.style.opacity = '0';
            setTimeout(() => flash.remove(), 500);
        }, 5000);
    }

    /* ── Prediction form ──────────────────────────────────── */
    const predForm = document.getElementById('predictionForm');
    const spinner  = document.getElementById('spinnerOverlay');

    if (predForm) {
        predForm.addEventListener('submit', e => {
            if (!validatePredictionForm()) {
                e.preventDefault();
                return;
            }
            if (spinner) spinner.classList.add('active');
        });
    }

    /* ── Client-side form validation ─────────────────────── */
    function validatePredictionForm() {
        let valid = true;
        clearErrors();

        const rules = [
            { id: 'gender',            msg: 'Please select a gender.' },
            { id: 'age',               msg: 'Age must be 1–120.',      min: 1,   max: 120,   isInt: true },
            { id: 'occupation',        msg: 'Occupation is required.' },
            { id: 'sleep_duration',    msg: 'Sleep duration must be 0–24.', min: 0, max: 24 },
            { id: 'quality_sleep',     msg: null, isRange: true },
            { id: 'physical_activity', msg: null, isRange: true },
            { id: 'stress_level',      msg: null, isRange: true },
            { id: 'bmi_category',      msg: 'Please select BMI category.' },
            { id: 'blood_pressure',    msg: 'Format: systolic/diastolic (e.g. 120/80)', regex: /^\d{2,3}\/\d{2,3}$/ },
            { id: 'heart_rate',        msg: 'Heart rate must be 30–200.', min: 30, max: 200, isInt: true },
            { id: 'daily_steps',       msg: 'Daily steps must be ≥ 0.', min: 0, isInt: true },
        ];

        rules.forEach(rule => {
            const el = document.getElementById(rule.id);
            if (!el) return;
            const val = el.value.trim();

            if (rule.isRange) return; // Ranges always have a value

            if (!val) {
                showError(el, rule.msg);
                valid = false;
                return;
            }
            if (rule.regex && !rule.regex.test(val)) {
                showError(el, rule.msg);
                valid = false;
                return;
            }
            if (rule.min !== undefined || rule.max !== undefined) {
                const num = rule.isInt ? parseInt(val) : parseFloat(val);
                if (isNaN(num) || (rule.min !== undefined && num < rule.min)
                               || (rule.max !== undefined && num > rule.max)) {
                    showError(el, rule.msg);
                    valid = false;
                }
            }
        });

        return valid;
    }

    function showError(el, msg) {
        el.classList.add('error');
        const hint = document.createElement('span');
        hint.className = 'field-error';
        hint.textContent = msg;
        el.parentNode.appendChild(hint);
    }

    function clearErrors() {
        document.querySelectorAll('.field-error').forEach(e => e.remove());
        document.querySelectorAll('.error').forEach(e => e.classList.remove('error'));
    }

    /* ── Confidence bar animation ─────────────────────────── */
    const bars = document.querySelectorAll('.bar-fill[data-width]');
    bars.forEach(bar => {
        const w = bar.getAttribute('data-width');
        setTimeout(() => { bar.style.width = w + '%'; }, 100);
    });

    /* ── Export to CSV ────────────────────────────────────── */
    const exportBtn = document.getElementById('exportCsvBtn');
    if (exportBtn) {
        exportBtn.addEventListener('click', () => {
            window.location.href = exportBtn.dataset.url;
        });
    }

    /* ── Register password strength ──────────────────────── */
    const pwInput = document.getElementById('password');
    const pwBar   = document.getElementById('pwStrengthBar');
    const pwLabel = document.getElementById('pwStrengthLabel');

    if (pwInput && pwBar) {
        pwInput.addEventListener('input', () => {
            const val = pwInput.value;
            let strength = 0;
            if (val.length >= 8)             strength++;
            if (/[A-Z]/.test(val))           strength++;
            if (/[0-9]/.test(val))           strength++;
            if (/[^A-Za-z0-9]/.test(val))   strength++;

            const labels  = ['', 'Weak', 'Fair', 'Good', 'Strong'];
            const colors  = ['', '#ef5350', '#ffa726', '#42a5f5', '#66bb6a'];
            const widths  = [0, 25, 50, 75, 100];

            pwBar.style.width = widths[strength] + '%';
            pwBar.style.background = colors[strength];
            if (pwLabel) pwLabel.textContent = labels[strength];
        });
    }

});
