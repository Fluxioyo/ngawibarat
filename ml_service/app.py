from datetime import date

from fastapi import FastAPI, HTTPException
from fastapi.middleware.cors import CORSMiddleware
from pydantic import BaseModel, Field

from predictor import Predictor


app = FastAPI(title="TransJakarta Demand Intelligence API")
app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],
    allow_methods=["*"],
    allow_headers=["*"],
)

predictor = Predictor()


class PredictionRequest(BaseModel):
    route: str = Field(min_length=1)
    date: date
    hour: int = Field(ge=0, le=23)
    direction: int = Field(default=0, ge=0, le=1)
    lag_1: float | None = Field(default=None, ge=0)
    lag_24: float | None = Field(default=None, ge=0)
    rolling_3: float | None = Field(default=None, ge=0)


@app.get("/health")
def health():
    return {"status": "ok", "model_loaded": True}


@app.get("/routes")
def routes():
    return {"routes": predictor.routes()}


@app.get("/model-info")
def model_info():
    return {
        "name": predictor.model_name,
        "target": "passenger_count",
        "unit": "tap-in transactions/hour",
        "features": predictor.features,
        "limitations": [
            "Estimate of recorded tap-in transaction demand",
            "Not actual bus occupancy",
            "Trained on April 2023 data",
        ],
    }


@app.get("/analytics")
def analytics():
    return predictor.historical_rows().to_dict(orient="records")


@app.post("/predict")
def predict(request: PredictionRequest):
    if request.route not in predictor.routes():
        raise HTTPException(status_code=422, detail="Route is not available in the model.")

    day_of_week = request.date.weekday()
    features = predictor.resolve_features(
        route=request.route,
        direction=request.direction,
        hour=request.hour,
        day_of_week=day_of_week,
        lag_1=request.lag_1,
        lag_24=request.lag_24,
        rolling_3=request.rolling_3,
    )
    prediction = predictor.predict(features)
    return {
        "success": True,
        "prediction": {
            "route": request.route,
            "direction": request.direction,
            "predicted_passenger_demand": prediction,
            "unit": "passengers/hour",
            "note": "Estimated recorded tap-in demand, not bus occupancy.",
        },
        "model": {"name": predictor.model_name},
    }
