"""
SleepGuard AI — Model Training Script
======================================
Trains a Random Forest classifier on the Sleep Health & Lifestyle dataset.

Dataset columns expected (CSV):
    Gender, Age, Occupation, Sleep Duration, Quality of Sleep,
    Physical Activity Level, Stress Level, BMI Category,
    Blood Pressure, Heart Rate, Daily Steps, Sleep Disorder

Usage:
    pip install scikit-learn pandas numpy joblib matplotlib seaborn
    python train_model.py --data Sleep_health_and_lifestyle_dataset.csv
"""

import argparse
import os
import numpy as np
import pandas as pd
import joblib
import matplotlib.pyplot as plt
from sklearn.model_selection import train_test_split, cross_val_score
from sklearn.ensemble import RandomForestClassifier, GradientBoostingClassifier
from sklearn.preprocessing import LabelEncoder
from sklearn.metrics import (
    classification_report, confusion_matrix, accuracy_score
)
from sklearn.pipeline import Pipeline

# ── Argument Parsing ─────────────────────────────────────────
parser = argparse.ArgumentParser()
parser.add_argument("--data",  default="Sleep_health_and_lifestyle_dataset.csv")
parser.add_argument("--out",   default="model.pkl")
parser.add_argument("--model", choices=["rf", "gb"], default="rf",
                    help="rf=RandomForest, gb=GradientBoosting")
args = parser.parse_args()

# ── Load Data ─────────────────────────────────────────────────
print(f"Loading data from: {args.data}")
df = pd.read_csv(args.data)
print(f"Shape: {df.shape}")
print(df["Sleep Disorder"].value_counts())

# ── Preprocessing ─────────────────────────────────────────────
df["Sleep Disorder"] = df["Sleep Disorder"].fillna("None")

# Encode gender
df["Gender"] = df["Gender"].map({"Male": 1, "Female": 0})

# Encode BMI
df["BMI Category"] = df["BMI Category"].map({"Normal": 0, "Overweight": 1, "Obese": 2})

# Parse blood pressure
def parse_bp(bp):
    try:
        s, d = str(bp).split("/")
        return int(s), int(d)
    except Exception:
        return 120, 80

df[["Systolic BP", "Diastolic BP"]] = pd.DataFrame(
    df["Blood Pressure"].apply(parse_bp).tolist(),
    index=df.index
)

# Encode target
le = LabelEncoder()
df["target"] = le.fit_transform(df["Sleep Disorder"])
print(f"\nLabel encoding: {dict(zip(le.classes_, le.transform(le.classes_)))}")

# Feature selection (must match build_feature_vector in ml_api.py)
FEATURES = [
    "Gender", "Age", "Sleep Duration", "Quality of Sleep",
    "Physical Activity Level", "Stress Level", "BMI Category",
    "Systolic BP", "Diastolic BP", "Heart Rate", "Daily Steps"
]

X = df[FEATURES].values
y = df["target"].values

# ── Train/Test Split ──────────────────────────────────────────
X_train, X_test, y_train, y_test = train_test_split(
    X, y, test_size=0.2, random_state=42, stratify=y
)

# ── Model ─────────────────────────────────────────────────────
if args.model == "gb":
    clf = GradientBoostingClassifier(
        n_estimators=200, max_depth=4, learning_rate=0.1,
        subsample=0.8, random_state=42
    )
else:
    clf = RandomForestClassifier(
        n_estimators=200, max_depth=None, min_samples_split=4,
        random_state=42, n_jobs=-1, class_weight="balanced"
    )

# ── Training ──────────────────────────────────────────────────
print(f"\nTraining {args.model.upper()} model…")
clf.fit(X_train, y_train)

# ── Evaluation ───────────────────────────────────────────────
y_pred = clf.predict(X_test)
acc    = accuracy_score(y_test, y_pred)
cv     = cross_val_score(clf, X, y, cv=5, scoring="accuracy")

print(f"\nTest Accuracy  : {acc:.4f}")
print(f"Cross-val Mean : {cv.mean():.4f} ± {cv.std():.4f}")
print("\nClassification Report:")
print(classification_report(y_test, y_pred, target_names=le.classes_))

# Feature importance
importances = clf.feature_importances_
sorted_idx  = np.argsort(importances)[::-1]
print("\nFeature Importances:")
for i in sorted_idx:
    print(f"  {FEATURES[i]:30s}: {importances[i]:.4f}")

# ── Save Model ────────────────────────────────────────────────
joblib.dump(clf, args.out)
print(f"\nModel saved → {args.out}")

# Also save label encoder mapping
import json
mapping = {int(le.transform([c])[0]): c for c in le.classes_}
with open("label_mapping.json", "w") as f:
    json.dump(mapping, f, indent=2)
print("Label mapping saved → label_mapping.json")
print("Done!")
