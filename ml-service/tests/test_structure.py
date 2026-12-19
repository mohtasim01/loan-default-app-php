"""Portable smoke test for CI - checks that the key project files exist."""
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]


def test_source_files_exist():
    for path in ["app.py", "preprocess.py", "models/model_card.json",
                 "models/leakage_aware_xgb.json", "models/paper_baseline_xgb.json",
                 "feature_schema.json", "Dockerfile"]:
        assert (ROOT / path).exists(), path
