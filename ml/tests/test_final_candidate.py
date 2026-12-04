"""Packaging tests: fitted sources are fabricated temporary software fixtures only."""
import json

import pytest
from sklearn.svm import SVC

from lmms_ml import final_candidate as final
from lmms_ml import temporal_svm_tuning as tuning
from lmms_ml.dataset import CONTRACT, sha256
from lmms_ml.imbalance import AuditedSampler
from test_temporal_svm_tuning import prepared  # Reuse isolated fabricated sources.


@pytest.fixture
def source(prepared, tmp_path, monkeypatch):
    dataset, schema, provenance, baseline, imbalance, data = prepared
    data.report.update(metadata_never_x=CONTRACT["metadata"]+[CONTRACT["target"], "final_outcome", "risk_reason"],
                       excluded_predictors=CONTRACT["excluded"])
    monkeypatch.setattr(final, "verify_inputs", lambda *args: data)

    def fixture_choice(records, reference):
        # Pin the synthetic SOFTWARE FIXTURE to the approved artifact shape.
        record = next(r for r in records if r["parameters"] == {"C": 1., "gamma": "auto"})
        return {k: record[k] for k in ["configuration_id", "parameters", "cv_mean_metrics", "cv_std_metrics"]}

    monkeypatch.setattr(tuning, "select_configuration", fixture_choice)
    tuned = tmp_path / "tuning"
    tuning.run(dataset, schema, provenance, baseline, imbalance, tuned, authorize=True)
    (tuned / "integrity.json").write_text(json.dumps({"artifact_sha256": {p.name: sha256(p) for p in tuned.iterdir()}}))
    return dataset, schema, provenance, baseline, imbalance, tuned


def test_package_copies_model_and_split_without_training_or_evaluation(source, tmp_path, monkeypatch):
    def forbidden(*args, **kwargs):
        raise AssertionError("Packaging must not fit, predict, evaluate or resample.")

    for name in ["fit", "predict", "decision_function", "score"]:
        monkeypatch.setattr(SVC, name, forbidden)
    monkeypatch.setattr(AuditedSampler, "fit_resample", forbidden)
    previous = {p: sha256(p) for folder in source[3:] for p in folder.iterdir()}
    output = tmp_path / "candidate"
    result = final.package(*source, output)
    assert result["status"] == "frozen_selected_thesis_ml_candidate"
    assert not result["training_performed_during_packaging"] and not result["evaluation_performed_during_packaging"]
    assert (output / "final-model.joblib").read_bytes() == (source[-1] / "svm__smote.joblib").read_bytes()
    assert (output / "split-indices.json").read_bytes() == (source[-1] / "split-indices.json").read_bytes()
    assert {p: sha256(p) for p in previous} == previous
    assert all(sha256(output / name) == h for name, h in result["artifact_sha256"].items())
    assert (output / "manifest.sha256").read_text().split()[0] == sha256(output / "manifest.json")
    assert json.loads((output / "metrics.json").read_text())["parameters"] == {"C": 1., "gamma": "auto"}
    assert json.loads((output / "feature-list.json").read_text())["X"] == [c for c in CONTRACT["core"] if c != "activity_duration_seconds"]
    for name in ["model-card.md", "selection-rationale.md", "thesis-summary.md"]:
        text = (output / name).read_text()
        assert "nonparticipation" in text and "balanced" in text and "CV" in text
    assert "non-resampling comparator" in (output / "thesis-summary.md").read_text()
    assert "SMOTE" in (output / "limitations.txt").read_text()


def test_existing_package_never_overwritten(tmp_path):
    output = tmp_path / "existing"; output.mkdir()
    sentinel = output / "keep"; sentinel.write_text("preserve")
    with pytest.raises(FileExistsError):
        final.package(*([tmp_path / "absent"]*6), output)
    assert sentinel.read_text() == "preserve"


def test_tampered_pipeline_blocks_before_output_or_deserialization(source, tmp_path, monkeypatch):
    (source[-1] / "svm__smote.joblib").write_bytes(b"TAMPERED-SOFTWARE-FIXTURE")
    def forbidden(*args):
        raise AssertionError("Tampered artifact must not be deserialized")
    monkeypatch.setattr(final.joblib, "load", forbidden)
    output = tmp_path / "blocked"
    with pytest.raises(ValueError, match="integrity"):
        final.package(*source, output)
    assert not output.exists()
