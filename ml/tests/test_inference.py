"""Prediction-only smoke checks: fixture inputs, no outcomes or research fits."""
import json
import subprocess
import sys

import pytest
from sklearn.svm import SVC

from lmms_ml import inference
from lmms_ml.imbalance import AuditedSampler


def payload():
    return {"model_version": inference.VERSION, "predictors": {k: None for k in inference.FEATURES}}


def test_no_evidence_abstains_and_zero_score_is_real(monkeypatch):
    p = payload()
    monkeypatch.setattr(inference, "load_trusted", lambda *a: (_ for _ in ()).throw(AssertionError("No model needed")))
    assert inference.predict(p)["status"] == "insufficient_data"
    p["predictors"].update({k: 0 for k in inference.COUNTS})
    p["predictors"]["reading_total_seconds"] = 0
    assert inference.predict(p)["status"] == "insufficient_data"
    p["predictors"]["quiz_avg"] = 0
    assert inference.has_evidence(inference.validate(p))


@pytest.mark.parametrize("name,value", [("quiz_avg", 101), ("task_avg", -1), ("activity_count", .5),
                                       ("quiz_attempt_count", True), ("materials_accessed", "1"), ("reading_total_seconds", float("nan"))])
def test_invalid_values_rejected(name, value):
    p = payload(); p["predictors"][name] = value
    with pytest.raises(ValueError): inference.predict(p)


def test_unknown_fields_and_version_rejected():
    p = payload(); p["predictors"]["academic_risk_status"] = "at_risk"
    with pytest.raises(ValueError): inference.predict(p)
    p = payload(); p["model_version"] = "another-model"
    with pytest.raises(ValueError, match="model_version_mismatch"): inference.predict(p)


def test_trusted_frozen_pipeline_prediction_skips_training_and_sampling(monkeypatch):
    def forbidden(*args, **kwargs):
        raise AssertionError("Inference must never fit or resample")
    monkeypatch.setattr(SVC, "fit", forbidden)
    monkeypatch.setattr(AuditedSampler, "fit_resample", forbidden)
    p = payload(); p["predictors"].update(quiz_avg=0, quiz_attempt_count=1, materials_accessed=0,
                                            material_session_count=0, reading_total_seconds=0, activity_count=0, late_submission_count=0)
    r = inference.predict(p)
    assert r["status"] == "success" and r["prediction"] in ("at_risk", "not_at_risk")
    assert r["predictors_used"] == p["predictors"] and r["predictors_used"]["task_avg"] is None
    assert set(r) == {"status", "prediction", "model_version", "evaluated_at", "predictors_used"}
    with pytest.raises(ValueError, match="untrusted_model_path"):
        inference.predict(p, inference.ROOT / "other.joblib")


def test_cli_json_only_and_duplicate_keys_rejected():
    cli = inference.ROOT / "ml/tools/predict_student.py"
    completed = subprocess.run([sys.executable, str(cli)], input=json.dumps(payload()), text=True, capture_output=True)
    assert completed.returncode == 0 and json.loads(completed.stdout)["status"] == "insufficient_data"
    bad = subprocess.run([sys.executable, str(cli)], input='{"model_version":1,"model_version":2}', text=True, capture_output=True)
    assert bad.returncode == 2 and json.loads(bad.stdout)["code"] == "duplicate_input_key" and "Traceback" not in bad.stderr
