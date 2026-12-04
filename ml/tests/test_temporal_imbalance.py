"""Temporary fabricated software fixtures only; no genuine dataset or database access."""
import csv
import hashlib
import json

import numpy as np
import pytest

from lmms_ml import temporal_baseline as baseline
from lmms_ml import temporal_imbalance as comparison
from lmms_ml.dataset import CONTRACT, load_dataset, sha256
from lmms_ml.imbalance import AuditedSampler


@pytest.fixture
def prepared(tmp_path, monkeypatch):
    path = tmp_path / "fabricated-only.csv"
    rows = []
    for i in range(60):
        row = {name: i % 4 for name in CONTRACT["core"]}
        row.update(activity_duration_seconds="", attendance_rate="", task_avg="" if i % 4 == 0 else i,
                   student_group_key=hashlib.sha256(f"SOFTWARE-TEST-ONLY-{i}".encode()).hexdigest(),
                   lab_session_id=1, feature_cutoff_at="2026-10-15 17:59:59", feature_version="v5",
                   final_outcome=i % 3, academic_risk_status="at_risk" if i % 3 == 0 else "not_at_risk")
        rows.append(row)
    with path.open("w", newline="") as f:
        writer = csv.DictWriter(f, fieldnames=list(rows[0])); writer.writeheader(); writer.writerows(rows)
    data = load_dataset(path)
    data.report["risk_reason_counts"] = {"nonparticipation": 0, "below_threshold": 20, "meets_threshold": 40}
    schema, provenance = tmp_path / "test.schema.json", tmp_path / "test.provenance.json"
    schema.write_text(json.dumps({"source_feature_filename": path.name})); provenance.write_text("{}")
    monkeypatch.setattr(baseline, "verify_inputs", lambda *args: data)
    monkeypatch.setattr(comparison, "verify_inputs", lambda *args: data)
    # Two algorithms suffice to exercise every strategy and native weighting support.
    monkeypatch.setattr(baseline, "MODEL_NAMES", ("logistic_regression", "gradient_boosting"))
    monkeypatch.setattr(comparison, "MODEL_NAMES", ("logistic_regression", "gradient_boosting"))
    # Fixed fabricated fixture partitions, independent of the genuine research split.
    train, test = np.arange(50), np.arange(50, 60)
    cv = [(train[train % 5 != k], train[train % 5 == k]) for k in range(5)]
    monkeypatch.setattr(baseline, "prepare_splits", lambda *a, **kw: (train, test, cv))
    reference = tmp_path / "baseline"
    baseline.run(path, schema, provenance, reference, authorize=True)
    artifacts = {p.name: sha256(p) for p in reference.iterdir() if p.is_file()}
    (reference / "integrity.json").write_text(json.dumps({"artifact_sha256": artifacts}))
    monkeypatch.setattr(comparison, "SPLIT_HASH", sha256(reference / "split-indices.json"))
    return path, schema, provenance, reference, data


def test_requires_authorization_and_existing_output_is_never_touched(tmp_path):
    out = tmp_path / "existing"; out.mkdir(); sentinel = out / "preserve.txt"; sentinel.write_text("keep")
    absent = tmp_path / "absent"
    with pytest.raises(ValueError, match="authorize-training"):
        comparison.run(absent, absent, absent, absent, out)
    with pytest.raises(FileExistsError):
        comparison.run(absent, absent, absent, absent, out, authorize=True)
    assert sentinel.read_text() == "keep"


def test_reused_partitions_no_holdout_fit_and_fold_only_resampling(prepared, tmp_path, monkeypatch):
    path, schema, provenance, reference, data = prepared
    split = json.loads((reference / "split-indices.json").read_text())
    train, test, cv = comparison.read_partitions(data, split)
    reference_hashes = {p.name: sha256(p) for p in reference.iterdir()}
    original_build, original_resample = comparison.build_pipeline, AuditedSampler.fit_resample
    fit_positions, resample_sizes = [], []

    def build(*args, **kwargs):
        pipe = original_build(*args, **kwargs)
        original_fit = pipe.fit

        def fit(x, y):
            assert set(x.index).isdisjoint(test)
            assert list(x.columns) == [k for k in CONTRACT["core"] if k != "activity_duration_seconds"]
            fit_positions.append(set(x.index))
            return original_fit(x, y)

        pipe.fit = fit
        return pipe

    def sample(self, x, y):
        resample_sizes.append(len(y))
        return original_resample(self, x, y)

    monkeypatch.setattr(comparison, "build_pipeline", build)
    monkeypatch.setattr(AuditedSampler, "fit_resample", sample)
    monkeypatch.setattr(comparison.joblib, "dump", lambda model, p: p.write_bytes(b"TEST-ONLY-NOT-A-MODEL"))
    out = tmp_path / "comparison"
    result = comparison.run(path, schema, provenance, reference, out, authorize=True)
    assert result["status"] == "completed_controlled_imbalance_comparison"
    assert len(result["algorithms"]) == 7
    assert result["unsupported_combinations"][0]["algorithm"] == "gradient_boosting"
    assert "gradient_boosting__class_weight" not in result["algorithms"]
    assert fit_positions == ([set(a) for a, _ in cv] + [set(train)]) * 7
    assert resample_sizes == ([len(a) for a, _ in cv] + [len(train)]) * 4
    assert (out / "split-indices.json").read_bytes() == (reference / "split-indices.json").read_bytes()
    assert {p.name: sha256(p) for p in reference.iterdir()} == reference_hashes
    for key, model in result["algorithms"].items():
        assert model["imbalance"]["test_synthetic_rows"] == 0
        assert all(f["validation_synthetic_rows"] == 0 for f in model["cv"])
        if model["strategy"] == "none":
            assert model["historical_baseline_reproduced_exactly"] is True
        if model["strategy"] in ("smote", "random_over"):
            assert model["imbalance"]["added_training_rows"] > 0
            assert model["imbalance"]["effective_training_at_risk"] == model["imbalance"]["effective_training_not_at_risk"]
        for k in comparison.METRICS:
            assert model["cv_std_metrics"][k] == pytest.approx(np.std([f["metrics"][k] for f in model["cv"]], ddof=0))
    assert result["algorithms"]["logistic_regression__class_weight"]["imbalance"]["class_weight_applied"] == "balanced"
    assert result["algorithms"]["gradient_boosting__smote"]["preprocessing"]["scaling"] == "training-fold StandardScaler"


def test_modified_stored_split_and_source_parameters_block_before_output(prepared, tmp_path):
    path, schema, provenance, reference, _ = prepared
    split = reference / "split-indices.json"
    split.write_text(split.read_text()+" ")
    out = tmp_path / "blocked"
    with pytest.raises(ValueError, match="integrity"):
        comparison.run(path, schema, provenance, reference, out, authorize=True)
    assert not out.exists()


@pytest.mark.parametrize("change", ["duplicate", "holdout_in_cv", "missing_training_row", "repeated_validation"])
def test_malformed_partition_positions_rejected(prepared, change):
    _, _, _, reference, data = prepared
    split = json.loads((reference / "split-indices.json").read_text())
    if change == "duplicate": split["train"].append(split["train"][0])
    elif change == "holdout_in_cv": split["cv"][0]["fit"][0] = split["test"][0]
    elif change == "missing_training_row": split["train"].pop()
    else: split["cv"][1] = split["cv"][0]
    with pytest.raises(ValueError): comparison.read_partitions(data, split)
