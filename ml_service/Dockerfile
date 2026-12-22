FROM python:3.14-slim

ENV PYTHONDONTWRITEBYTECODE=1 \
    PYTHONUNBUFFERED=1

RUN apt-get update \
    && apt-get upgrade -y \
    && apt-get install -y --no-install-recommends ca-certificates \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /app
COPY ml_service/requirements.txt /app/ml_service/requirements.txt
RUN python -m pip install --no-cache-dir --upgrade pip setuptools==78.1.1 \
    && python -m pip install --no-cache-dir -r /app/ml_service/requirements.txt

COPY --chown=10001:10001 ml_service/ /app/ml_service/
COPY --chown=10001:10001 data/processed/transjakarta_model_ready.csv /app/data/processed/transjakarta_model_ready.csv
RUN addgroup --system --gid 10001 app && \
    adduser --system --uid 10001 --ingroup app app
WORKDIR /app/ml_service
USER app
EXPOSE 8000
CMD ["uvicorn", "app:app", "--host", "0.0.0.0", "--port", "8000"]
