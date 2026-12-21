# API Documentation

## Start

In Docker, FastAPI is private to the Compose network at
`http://ml_service:8000`. It is not published to the host or internet.

For a host-process development instance:
```powershell
python -m uvicorn ml_service.app:app --host 127.0.0.1 --port 8000
```

Interactive documentation: `http://127.0.0.1:8000/docs`

## GET /health
Returns service status and model-load status.

## GET /routes
Returns available corridor identifiers.

## GET /model-info
Returns model name, target, features, units, and limitations.

## GET /analytics
Returns route/direction/hour aggregate values for the application.

## POST /predict
Example:
```json
{
  "route": "12H",
  "date": "2023-04-25",
  "hour": 8,
  "direction": 0
}
```

Invalid routes return HTTP 422. Optional `lag_1`, `lag_24`, and `rolling_3` values override route-specific history-derived fallbacks.
