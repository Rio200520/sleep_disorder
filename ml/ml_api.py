"""
SleepGuard AI — Flask ML Prediction API
========================================
Serves the trained ML model (scikit-learn .pkl) via REST API.

Endpoint : POST /predict
Content-Type: application/json

Payload example:
{
  "gender": "Male",
  "age": 35,
  "occupation": "Engineer",
  "sleep_duration": 6.5,
  "quality_sleep": 5,
  "physical_activity": 42,
  "stress_level": 7,
  "bmi_category": "Overweight",
  "blood_pressure": "126/83",
  "heart_rate": 78,
  "daily_steps": 6200
}

Response:
{
  "prediction": "Insomnia",
  "confidence": 82.4
}

Setup:
  pip install flask scikit-learn pandas numpy joblib
  python ml_api.py
"""

from flask import Flask, request, jsonify, abort
from flask_cors import CORS
import numpy as np
import joblib
import os
import logging

logging.basicConfig(level=logging.INFO)
logger = logging.getLogger(__name__)

app = Flask(__name__)
CORS(app, resources={r"/predict": {"origins": "*"}})  # Restrict in production

# ── Model Loading ────────────────────────────────────────────
MODEL_PATH = os.getenv("MODEL_PATH", "model.pkl")

model       = None
label_enc   = None  # Optional: if target labels were encoded

def load_model():
    global model
    if not os.path.exists(MODEL_PATH):
        logger.warning(f"Model file not found at {MODEL_PATH}. Using fallback heuristic.")
        return
    try:
        model = joblib.load(MODEL_PATH)
        logger.info("Model loaded successfully.")
    except Exception as e:
        logger.error(f"Failed to load model: {e}")

# ── Feature Engineering ───────────────────────────────────────
GENDER_MAP     = {"Male": 1, "Female": 0}
BMI_MAP        = {"Normal": 0, "Overweight": 1, "Obese": 2}
DISORDER_LABELS= ["None", "Insomnia", "Sleep Apnea"]

def parse_blood_pressure(bp_str: str):
    """Parse '126/83' → (126, 83)"""
    try:
        parts = bp_str.strip().split("/")
        return int(parts[0]), int(parts[1])
    except Exception:
        return 120, 80  # safe default

def build_feature_vector(data: dict) -> np.ndarray:
    """Convert JSON payload → numpy feature array matching training schema."""
    systolic, diastolic = parse_blood_pressure(data.get("blood_pressure", "120/80"))

    features = [
        GENDER_MAP.get(data.get("gender", "Male"), 1),
        int(data.get("age", 30)),
        float(data.get("sleep_duration", 7.0)),
        int(data.get("quality_sleep", 7)),
        int(data.get("physical_activity", 50)),
        int(data.get("stress_level", 5)),
        BMI_MAP.get(data.get("bmi_category", "Normal"), 0),
        systolic,
        diastolic,
        int(data.get("heart_rate", 70)),
        int(data.get("daily_steps", 7000)),
    ]
    return np.array(features, dtype=float).reshape(1, -1)

# ── Fallback Heuristic (when no model available) ──────────────
def heuristic_predict(data: dict) -> tuple[str, float]:
    score = 0
    if int(data.get("stress_level", 5)) >= 7:       score += 3
    if int(data.get("quality_sleep", 7)) <= 4:       score += 3
    if float(data.get("sleep_duration", 7)) < 6:     score += 2
    if data.get("bmi_category") == "Obese":          score += 2
    if int(data.get("heart_rate", 70)) > 85:         score += 1
    if int(data.get("physical_activity", 50)) < 30:  score += 1
    sys, _ = parse_blood_pressure(data.get("blood_pressure", "120/80"))
    if sys > 130: score += 1

    if score >= 7:
        return "Sleep Apnea", min(95.0, 60 + score * 3.0)
    elif score >= 4:
        return "Insomnia", min(90.0, 50 + score * 4.0)
    else:
        return "None", min(95.0, 70 + (7 - score) * 3.0)

# ── Prediction Endpoint ───────────────────────────────────────
@app.route("/predict", methods=["POST"])
def predict():
    if not request.is_json:
        abort(400, description="Request must be JSON.")

    data = request.get_json(force=True, silent=True)
    if not data:
        abort(400, description="Invalid or empty JSON body.")

    # Required field check
    required = [
        "gender", "age", "occupation", "sleep_duration", "quality_sleep",
        "physical_activity", "stress_level", "bmi_category",
        "blood_pressure", "heart_rate", "daily_steps"
    ]
    missing = [k for k in required if k not in data]
    if missing:
        abort(400, description=f"Missing fields: {', '.join(missing)}")

    # Predict
    if model is None:
        # No model available — use rule-based fallback
        prediction, confidence = heuristic_predict(data)
        source = "heuristic"
    else:
        try:
            X = build_feature_vector(data)

            pred_idx = int(model.predict(X)[0])

            # Confidence via predict_proba if available
            confidence = None
            if hasattr(model, "predict_proba"):
                proba = model.predict_proba(X)[0]
                confidence = round(float(proba.max()) * 100, 1)

            # Map index → label
            if pred_idx < len(DISORDER_LABELS):
                prediction = DISORDER_LABELS[pred_idx]
            else:
                prediction = str(pred_idx)  # raw label if not in map

            source = "ml_model"
        except Exception as e:
            logger.error(f"Prediction error: {e}")
            # Fallback on runtime error
            prediction, confidence = heuristic_predict(data)
            source = "heuristic_fallback"

    response = {
        "prediction": prediction,
        "source": source,
    }
    if confidence is not None:
        response["confidence"] = confidence

    logger.info(f"Prediction: {prediction} (source={source}, confidence={confidence})")
    return jsonify(response)

# ── Health Check ──────────────────────────────────────────────
@app.route("/health", methods=["GET"])
def health():
    return jsonify({
        "status": "ok",
        "model_loaded": model is not None,
        "model_path": MODEL_PATH,
    })

# ── Error Handlers ────────────────────────────────────────────
@app.errorhandler(400)
def bad_request(e):
    return jsonify({"error": str(e.description)}), 400

@app.errorhandler(500)
def server_error(e):
    return jsonify({"error": "Internal server error."}), 500

# ── Entry Point ───────────────────────────────────────────────
if __name__ == "__main__":
    load_model()
    port = int(os.getenv("PORT", 5000))
    debug = os.getenv("FLASK_DEBUG", "false").lower() == "true"
    logger.info(f"Starting SleepGuard ML API on port {port}")
    app.run(host="0.0.0.0", port=port, debug=debug)
