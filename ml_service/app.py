from datetime import date
import logging
import os
import secrets
import threading
import time

from fastapi import Depends, FastAPI, Header, HTTPException
from pydantic import BaseModel, Field
from fastapi.responses import JSONResponse
from starlette.middleware.base import BaseHTTPMiddleware
from starlette.requests import Request

from predictor import Predictor


app = FastAPI(title="TransJakarta Demand Intelligence API")
predictor = Predictor()
logger = logging.getLogger(__name__)


class InternalRateLimitMiddleware(BaseHTTPMiddleware):
    def __init__(self, app, limit: int = 120, window_seconds: int = 60) -> None:
        super().__init__(app)
        self.limit = limit
        self.window_seconds = window_seconds
        self.buckets: dict[str, tuple[float, int]] = {}
        self.lock = threading.Lock()

    async def dispatch(self, request: Request, call_next):
        if request.url.path in {"/health", "/docs", "/openapi.json", "/redoc"}:
            return await call_next(request)

        forwarded = request.headers.get("X-Forwarded-For", "")
        client = forwarded.split(",", 1)[0].strip() if forwarded else (
            request.client.host if request.client else "unknown"
        )
        now = time.monotonic()

        with self.lock:
            started_at, count = self.buckets.get(client, (now, 0))
            if now - started_at >= self.window_seconds:
                started_at, count = now, 0
            if count >= self.limit:
                remaining = 0
                retry_after = max(1, int(self.window_seconds - (now - started_at)))
            else:
                count += 1
                remaining = max(0, self.limit - count)
                retry_after = 0
                self.buckets[client] = (started_at, count)

        if retry_after:
            return JSONResponse(
                status_code=429,
                content={"detail": "Internal request rate limit exceeded."},
                headers={"Retry-After": str(retry_after)},
            )

        response = await call_next(request)
        response.headers["X-RateLimit-Limit"] = str(self.limit)
        response.headers["X-RateLimit-Remaining"] = str(remaining)
        return response


app.add_middleware(InternalRateLimitMiddleware)


def require_internal_token(
    x_ai_service_token: str | None = Header(default=None, alias="X-AI-Service-Token"),
) -> None:
    expected = os.getenv("AI_SERVICE_TOKEN", "")
    if not expected:
        raise HTTPException(status_code=503, detail="Internal service authentication is not configured.")
    if not x_ai_service_token or not secrets.compare_digest(x_ai_service_token, expected):
        raise HTTPException(status_code=401, detail="Unauthorized.")


@app.exception_handler(Exception)
async def unhandled_exception(_request: Request, exc: Exception) -> JSONResponse:
    logger.error(
        "Unhandled FastAPI exception",
        exc_info=(type(exc), exc, exc.__traceback__),
    )
    return JSONResponse(status_code=500, content={"detail": "Internal server error."})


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


@app.get("/routes", dependencies=[Depends(require_internal_token)])
def routes():
    return {"routes": predictor.routes()}


@app.get("/model-info", dependencies=[Depends(require_internal_token)])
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


@app.get("/analytics", dependencies=[Depends(require_internal_token)])
def analytics():
    return predictor.historical_rows().to_dict(orient="records")


@app.post("/predict", dependencies=[Depends(require_internal_token)])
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
