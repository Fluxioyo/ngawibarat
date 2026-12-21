from pathlib import Path

import joblib
import pandas as pd


PROJECT_ROOT = Path(__file__).resolve().parents[1]
MODEL_PATH = PROJECT_ROOT / "ml_service" / "models" / "best_model.joblib"
MODEL_READY_PATH = PROJECT_ROOT / "data" / "processed" / "transjakarta_model_ready.csv"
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


class Predictor:
    def __init__(self) -> None:
        if not MODEL_PATH.is_file():
            raise RuntimeError("Best model has not been trained.")
        artifact = joblib.load(MODEL_PATH)
        self.pipeline = artifact["pipeline"]
        self.model_name = artifact["model_name"]
        self.features = artifact["features"]

        if not MODEL_READY_PATH.is_file():
            raise RuntimeError("Model-ready history dataset is missing.")
        self.history = pd.read_csv(MODEL_READY_PATH, parse_dates=["timestamp"])

    def routes(self) -> list[str]:
        return sorted(self.history["corridorID"].astype(str).unique().tolist())

    def historical_rows(self) -> pd.DataFrame:
        rows = (
            self.history.groupby(["corridorID", "direction", "hour"], as_index=False)
            .agg(
                passenger_count=("passenger_count", "mean"),
                lag_1=("lag_1", "mean"),
                lag_24=("lag_24", "mean"),
                rolling_3=("rolling_3", "mean"),
            )
        )
        return rows

    def resolve_features(
        self,
        route: str,
        direction: int,
        hour: int,
        day_of_week: int,
        lag_1: float | None,
        lag_24: float | None,
        rolling_3: float | None,
    ) -> dict[str, object]:
        subset = self.history[
            (self.history["corridorID"].astype(str) == route)
            & (self.history["direction"] == direction)
        ]

        if lag_1 is None:
            lag_1 = (
                float(subset["lag_1"].median())
                if not subset.empty
                else float(self.history["lag_1"].median())
            )
        if lag_24 is None:
            lag_24 = (
                float(subset["lag_24"].median())
                if not subset.empty
                else float(self.history["lag_24"].median())
            )
        if rolling_3 is None:
            rolling_3 = (
                float(subset["rolling_3"].median())
                if not subset.empty
                else float(self.history["rolling_3"].median())
            )

        return {
            "corridorID": route,
            "direction": float(direction),
            "hour": hour,
            "day_of_week": day_of_week,
            "is_weekend": int(day_of_week >= 5),
            "lag_1": max(0.0, lag_1),
            "lag_24": max(0.0, lag_24),
            "rolling_3": max(0.0, rolling_3),
        }

    def predict(self, features: dict[str, object]) -> float:
        frame = pd.DataFrame([features], columns=self.features)
        prediction = float(self.pipeline.predict(frame)[0])
        return round(max(0.0, prediction), 2)
