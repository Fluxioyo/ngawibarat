FROM python:3.14-slim

ENV PYTHONDONTWRITEBYTECODE=1 \
    PYTHONUNBUFFERED=1

WORKDIR /app
COPY ml_service/requirements.txt /app/ml_service/requirements.txt
RUN python -m pip install --no-cache-dir --upgrade pip \
    && python -m pip install --no-cache-dir -r /app/ml_service/requirements.txt

COPY ml_service/ /app/ml_service/
COPY data/processed/transjakarta_model_ready.csv /app/data/processed/transjakarta_model_ready.csv
WORKDIR /app/ml_service
EXPOSE 8000
CMD ["uvicorn", "app:app", "--host", "0.0.0.0", "--port", "8000"]
