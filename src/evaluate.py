"""Load and display actual model evaluation artifacts."""

import json
from pathlib import Path


PROJECT_ROOT = Path(__file__).resolve().parents[1]
METRICS_PATH = PROJECT_ROOT / "ml_service" / "artifacts" / "model_metrics.json"
METADATA_PATH = PROJECT_ROOT / "ml_service" / "artifacts" / "model_metadata.json"


def evaluate() -> dict[str, object]:
    if not METRICS_PATH.is_file() or not METADATA_PATH.is_file():
        raise FileNotFoundError(
            "Evaluation artifacts missing. Run `python src/train.py` first."
        )
    return {
        "metrics": json.loads(METRICS_PATH.read_text(encoding="utf-8")),
        "metadata": json.loads(METADATA_PATH.read_text(encoding="utf-8")),
    }


if __name__ == "__main__":
    print(json.dumps(evaluate(), indent=2))
