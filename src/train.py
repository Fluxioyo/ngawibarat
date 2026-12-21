"""Train and compare chronological models for hourly tap-in demand."""

from __future__ import annotations

import json
from pathlib import Path

import joblib
import pandas as pd
from sklearn.compose import ColumnTransformer
from sklearn.dummy import DummyRegressor
from sklearn.ensemble import RandomForestRegressor
from sklearn.impute import SimpleImputer
from sklearn.linear_model import LinearRegression
from sklearn.metrics import mean_absolute_error, mean_squared_error, r2_score
from sklearn.pipeline import Pipeline
from sklearn.preprocessing import OneHotEncoder


PROJECT_ROOT = Path(__file__).resolve().parents[1]
DATA_PATH = PROJECT_ROOT / "data" / "processed" / "transjakarta_model_ready.csv"
MODEL_DIR = PROJECT_ROOT / "ml_service" / "models"
ARTIFACT_DIR = PROJECT_ROOT / "ml_service" / "artifacts"
MODEL_PATH = MODEL_DIR / "best_model.joblib"
METRICS_PATH = ARTIFACT_DIR / "model_metrics.json"
METADATA_PATH = ARTIFACT_DIR / "model_metadata.json"

TARGET = "passenger_count"
FEATURES = [
    "corridorID",
    "direction",
    "hour",
    "day_of_week",
    "is_weekend",
    "lag_1",
    "lag_24",
    "rolling_3",
]


def build_pipeline(estimator) -> Pipeline:
    categorical = ["corridorID", "direction"]
    numeric = [name for name in FEATURES if name not in categorical]
    preprocessing = ColumnTransformer(
        [
            (
                "categorical",
                Pipeline([
                    ("imputer", SimpleImputer(strategy="most_frequent")),
                    ("onehot", OneHotEncoder(handle_unknown="ignore")),
                ]),
                categorical,
            ),
            (
                "numeric",
                Pipeline([
                    ("imputer", SimpleImputer(strategy="median")),
                ]),
                numeric,
            ),
        ]
    )
    return Pipeline([("preprocessing", preprocessing), ("model", estimator)])


def train() -> dict[str, object]:
    if not DATA_PATH.is_file():
        raise FileNotFoundError(f"Model-ready dataset not found: {DATA_PATH}")

    data = pd.read_csv(DATA_PATH, parse_dates=["timestamp"])
    data = data.sort_values("timestamp").reset_index(drop=True)
    split_index = int(len(data) * 0.8)
    train_data = data.iloc[:split_index]
    test_data = data.iloc[split_index:]

    X_train = train_data[FEATURES]
    y_train = train_data[TARGET]
    X_test = test_data[FEATURES]
    y_test = test_data[TARGET]

    candidates = {
        "Baseline (Median)": DummyRegressor(strategy="median"),
        "Linear Regression": LinearRegression(),
        "Random Forest Regressor": RandomForestRegressor(
            n_estimators=150,
            min_samples_leaf=2,
            random_state=42,
            n_jobs=-1,
        ),
    }

    fitted = {}
    metrics = {}
    for name, estimator in candidates.items():
        pipeline = build_pipeline(estimator)
        pipeline.fit(X_train, y_train)
        predictions = pipeline.predict(X_test)
        metrics[name] = {
            "MAE": float(mean_absolute_error(y_test, predictions)),
            "RMSE": float(mean_squared_error(y_test, predictions) ** 0.5),
            "R2": float(r2_score(y_test, predictions)),
        }
        fitted[name] = pipeline

    best_name = min(metrics, key=lambda name: metrics[name]["RMSE"])
    best_model = fitted[best_name]

    MODEL_DIR.mkdir(parents=True, exist_ok=True)
    ARTIFACT_DIR.mkdir(parents=True, exist_ok=True)
    joblib.dump(
        {
            "pipeline": best_model,
            "model_name": best_name,
            "features": FEATURES,
            "target": TARGET,
        },
        MODEL_PATH,
    )

    metadata = {
        "model_name": best_name,
        "target": TARGET,
        "features": FEATURES,
        "train_rows": len(train_data),
        "test_rows": len(test_data),
        "split_type": "chronological 80/20",
        "train_timestamp_range": [
            str(train_data["timestamp"].min()),
            str(train_data["timestamp"].max()),
        ],
        "test_timestamp_range": [
            str(test_data["timestamp"].min()),
            str(test_data["timestamp"].max()),
        ],
        "excluded_fields": [
            "passenger_count",
            "date",
            "timestamp",
            "payment fields",
            "card and passenger identifiers",
        ],
    }
    METRICS_PATH.write_text(json.dumps(metrics, indent=2), encoding="utf-8")
    METADATA_PATH.write_text(json.dumps(metadata, indent=2), encoding="utf-8")
    return {"metrics": metrics, "metadata": metadata}


if __name__ == "__main__":
    result = train()
    print(json.dumps(result, indent=2))
