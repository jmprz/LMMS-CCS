"""Strict file-only inference for the trusted frozen local demonstration candidate."""
import importlib.metadata
import json
import math
from datetime import datetime, timezone
from pathlib import Path

from .dataset import sha256

ROOT = Path(__file__).resolve().parents[2]
VERSION = "oop-temporal-final-candidate-v1"
PACKAGE = ROOT / "ml/results" / VERSION
MANIFEST_SHA = "1c883807c17ec52b104d191c3e9b1347227a67980c14e2426932a06b0aa17ff7"
MODEL_SHA = "e71469f2297a955687812fbcacdddfdce2ecd69acf6f6d0f7bde84978d96a645"
FEATURES = ["quiz_avg", "quiz_attempt_count", "task_avg", "submission_rate", "late_submission_count",
            "materials_accessed", "material_session_count", "reading_total_seconds", "reading_avg_seconds", "activity_count"]
COUNTS = {"quiz_attempt_count", "late_submission_count", "materials_accessed", "material_session_count", "activity_count"}
PERCENTAGES = {"quiz_avg", "task_avg", "submission_rate"}


def validate(payload):
    if not isinstance(payload, dict) or set(payload) != {"model_version", "predictors"}:
        raise ValueError("invalid_input")
    if payload["model_version"] != VERSION:
        raise ValueError("model_version_mismatch")
    values = payload["predictors"]
    if not isinstance(values, dict) or set(values) != set(FEATURES):
        raise ValueError("invalid_predictors")
    for name, value in values.items():
        if value is None:
            continue
        if type(value) not in (int, float) or not math.isfinite(value) or value < 0:
            raise ValueError("invalid_predictors")
        if (name in COUNTS and value != int(value)) or (name in PERCENTAGES and value > 100):
            raise ValueError("invalid_predictors")
    return {name: values[name] for name in FEATURES}


def has_evidence(values):
    # Demo abstention only: no new academic threshold or modification to v5 formulas.
    return (any(values[name] is not None for name in ["quiz_avg", "task_avg", "submission_rate", "reading_avg_seconds"]) or
            any((values[name] or 0) > 0 for name in FEATURES if name not in ["quiz_avg", "task_avg", "submission_rate", "reading_avg_seconds"]))


def load_trusted(model_path):
    if model_path.resolve() != (PACKAGE / "final-model.joblib").resolve():
        raise ValueError("untrusted_model_path")
    manifest_path = PACKAGE / "manifest.json"
    if sha256(manifest_path) != MANIFEST_SHA or sha256(model_path) != MODEL_SHA:
        raise ValueError("model_integrity_error")
    manifest = json.loads(manifest_path.read_text(encoding="utf-8"))
    feature_path = PACKAGE / "feature-list.json"
    if (sha256(feature_path) != manifest["artifact_sha256"]["feature-list.json"] or
            json.loads(feature_path.read_text())["X"] != FEATURES or manifest["predictors"] != FEATURES):
        raise ValueError("model_contract_error")
    for name, version in manifest["software"].items():
        if name != "python" and importlib.metadata.version(name) != version:
            raise ValueError("dependency_version_mismatch")
    import joblib
    pipeline = joblib.load(model_path)
    if (list(pipeline.named_steps) != ["impute", "scale", "sampler", "model"] or
            pipeline.named_steps["model"].get_params() != manifest["parameters"] or
            list(pipeline.named_steps["impute"].feature_names_in_) != FEATURES):
        raise ValueError("model_contract_error")
    return pipeline


def predict(payload, model_path=None):
    values = validate(payload)
    if not has_evidence(values):
        return {"status": "insufficient_data", "message": "No available learning evidence to evaluate yet.", "model_version": VERSION}
    pipeline = load_trusted(Path(model_path) if model_path else PACKAGE / "final-model.joblib")
    import pandas as pd
    frame = pd.DataFrame([[float("nan") if values[n] is None else values[n] for n in FEATURES]], columns=FEATURES)
    # imblearn Pipeline.predict skips fit-only sampling. Never call fit/fit_resample.
    label = int(pipeline.predict(frame)[0])
    if label not in (0, 1):
        raise ValueError("invalid_model_output")
    return {"status": "success", "prediction": "at_risk" if label == 1 else "not_at_risk", "model_version": VERSION,
            "evaluated_at": datetime.now(timezone.utc).isoformat(), "predictors_used": values}


def unique_object(pairs):
    obj = {}
    for name, value in pairs:
        if name in obj:
            raise ValueError("duplicate_input_key")
        obj[name] = value
    return obj


def main(argv=None):
    import argparse
    import sys
    class Parser(argparse.ArgumentParser):
        def error(self, message):
            raise ValueError("invalid_arguments")
    try:
        parser = Parser(add_help=False)
        parser.add_argument("--model", type=Path, default=PACKAGE / "final-model.joblib")
        args = parser.parse_args(argv)
        raw = sys.stdin.buffer.read(16385)
        if len(raw) > 16384:
            raise ValueError("input_too_large")
        payload = json.loads(raw.decode("utf-8"), object_pairs_hook=unique_object,
                             parse_constant=lambda _: (_ for _ in ()).throw(ValueError("invalid_input")))
        result = predict(payload, args.model)
        code = 0
    except Exception as error:
        allowed = {"invalid_input", "model_version_mismatch", "invalid_predictors", "untrusted_model_path", "model_integrity_error",
                   "model_contract_error", "dependency_version_mismatch", "invalid_model_output", "duplicate_input_key", "invalid_arguments", "input_too_large"}
        reason = str(error) if type(error) is ValueError and str(error) in allowed else "inference_unavailable"
        result, code = {"status": "error", "code": reason, "message": "Local evaluation is unavailable. Please contact the administrator."}, 2
    print(json.dumps(result, allow_nan=False))
    return code
