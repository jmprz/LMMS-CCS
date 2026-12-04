"""Bounded search safeguards using fabricated temporary observations only."""
import csv
import hashlib
import json

import numpy as np
import pytest

from lmms_ml import temporal_baseline as baseline
from lmms_ml import temporal_imbalance as comparison
from lmms_ml import temporal_svm_tuning as tuning
from lmms_ml.dataset import CONTRACT, load_dataset, sha256
from lmms_ml.imbalance import AuditedSampler


def candidate(key, c, gamma="scale", recall=.8, specificity=.6, accuracy=.7):
    mean = {name: .7 for name in tuning.METRICS}
    mean.update(recall_sensitivity=recall, specificity=specificity, accuracy=accuracy)
    return {"configuration_id": key, "parameters": {"C": c, "gamma": gamma}, "cv_mean_metrics": mean,
            "cv_std_metrics": {name: .1 for name in tuning.METRICS}}


def test_selection_uses_no_accuracy_or_holdout_and_guards_specificity():
    rows = [candidate("simple", .5, accuracy=.1), candidate("complex", 2, accuracy=1),
            candidate("collapse", 1, recall=1, specificity=0)]
    selected = tuning.select_configuration(rows, {"specificity": .6})
    assert selected["configuration_id"] == "simple"
    rows[1]["holdout_metrics"] = {"recall": 1, "accuracy": 1}
    rows[0]["holdout_metrics"] = {"recall": 0, "accuracy": 0}
    assert tuning.select_configuration(rows, {"specificity": .6}) == selected
    with pytest.raises(ValueError, match="specificity guard"):
        tuning.select_configuration([rows[2]], {"specificity": .6})


def test_bounded_grid_and_explicit_authorization(tmp_path):
    assert len(tuning.CONFIGURATIONS) == 6
    assert {p["C"] for p in tuning.CONFIGURATIONS} == {.5, 1., 2.}
    assert {p["gamma"] for p in tuning.CONFIGURATIONS} == {"scale", "auto"}
    out = tmp_path / "exists"; out.mkdir()
    sentinel = out / "preserve"; sentinel.write_text("keep")
    with pytest.raises(ValueError, match="authorize-training"):
        tuning.run(out, out, out, out, out, out)
    with pytest.raises(FileExistsError):
        tuning.run(out, out, out, out, out, out, authorize=True)
    assert sentinel.read_text() == "keep"


@pytest.fixture
def prepared(tmp_path, monkeypatch):
    path = tmp_path / "fabricated-test-only.csv"
    rows = []
    for i in range(60):
        row = {name: i % 4 for name in CONTRACT["core"]}
        row.update(activity_duration_seconds="", attendance_rate="", task_avg="" if i % 4 == 0 else i,
                   student_group_key=hashlib.sha256(f"SOFTWARE-ONLY-{i}".encode()).hexdigest(),
                   lab_session_id=1, feature_cutoff_at="2026-10-15 17:59:59", feature_version="v5",
                   final_outcome=i % 3, academic_risk_status="at_risk" if i % 3 == 0 else "not_at_risk")
        rows.append(row)
    with path.open("w", newline="") as f:
        writer = csv.DictWriter(f, fieldnames=list(rows[0])); writer.writeheader(); writer.writerows(rows)
    data = load_dataset(path)
    data.report["risk_reason_counts"] = {"nonparticipation": 0, "below_threshold": 20, "meets_threshold": 40}
    schema, provenance = tmp_path / "test.schema.json", tmp_path / "test.provenance.json"
    schema.write_text(json.dumps({"source_feature_filename": path.name})); provenance.write_text("{}")
    for module in [baseline, comparison, tuning]:
        monkeypatch.setattr(module, "verify_inputs", lambda *a: data)
    monkeypatch.setattr(baseline, "MODEL_NAMES", ("svm",))
    monkeypatch.setattr(comparison, "MODEL_NAMES", ("svm",))
    train, test = np.arange(50), np.arange(50, 60)
    folds = [(train[train % 5 != k], train[train % 5 == k]) for k in range(5)]
    monkeypatch.setattr(baseline, "prepare_splits", lambda *a, **kw: (train, test, folds))
    base, imbalance = tmp_path / "baseline", tmp_path / "imbalance"
    baseline.run(path, schema, provenance, base, authorize=True)

    def seal(folder):
        (folder / "integrity.json").write_text(json.dumps({"artifact_sha256": {p.name: sha256(p) for p in folder.iterdir() if p.is_file()}}))

    seal(base)
    monkeypatch.setattr(comparison, "SPLIT_HASH", sha256(base / "split-indices.json"))
    comparison.run(path, schema, provenance, base, imbalance, authorize=True)
    seal(imbalance)
    return path, schema, provenance, base, imbalance, data


def test_train_only_search_choices_locked_before_exactly_two_holdout_evaluations(prepared, tmp_path, monkeypatch):
    path, schema, provenance, base, imbalance, data = prepared
    out = tmp_path / "tuning"
    stored = json.loads((base / "split-indices.json").read_text())
    test_set = set(stored["test"])
    hashes = {p: sha256(p) for d in [base, imbalance] for p in d.iterdir()}
    original_configure, original_eval, original_sample = tuning.configured_pipeline, tuning.evaluate, AuditedSampler.fit_resample
    fits, holdouts, samples = [], [], []

    def configure(strategy, parameters, reference):
        pipe = original_configure(strategy, parameters, reference)
        original_fit = pipe.fit

        def fit(x, y):
            assert set(x.index).isdisjoint(test_set)
            assert list(x.columns) == [k for k in CONTRACT["core"] if k != "activity_duration_seconds"]
            assert pipe.named_steps["model"].get_params()["kernel"] == "rbf"
            assert (strategy == "smote") == ("sampler" in pipe.named_steps)
            if len(x) == 50:
                selection = json.loads((out / "selected-configurations.json").read_text())
                assert len(selection["strategies"]) == 2 and selection["holdout_evaluations_at_selection"] == 0
                assert len(fits) >= 60
            else:
                assert not holdouts and not (out / "selected-configurations.json").exists()
            fits.append(set(x.index))
            return original_fit(x, y)

        pipe.fit = fit
        return pipe

    def evaluate(pipe, x, y):
        if set(x.index) == test_set:
            assert (out / "selected-configurations.json").exists()
            holdouts.append(len(x))
        else:
            assert set(x.index).isdisjoint(test_set)
        return original_eval(pipe, x, y)

    def sample(self, x, y):
        samples.append(len(y))
        return original_sample(self, x, y)

    monkeypatch.setattr(tuning, "configured_pipeline", configure)
    monkeypatch.setattr(tuning, "evaluate", evaluate)
    monkeypatch.setattr(AuditedSampler, "fit_resample", sample)
    monkeypatch.setattr(tuning.joblib, "dump", lambda model, p: p.write_bytes(b"TEST-ONLY-NOT-A-MODEL"))
    result = tuning.run(path, schema, provenance, base, imbalance, out, authorize=True)
    assert result["status"] == "completed_bounded_training_only_svm_tuning"
    assert len(fits) == 62 and len(samples) == 31 and holdouts == [10, 10]
    assert result["holdout_evaluations"] == {"class_weight": 1, "smote": 1}
    assert {p: sha256(p) for p in hashes} == hashes
    assert (out / "split-indices.json").read_bytes() == (base / "split-indices.json").read_bytes()
    search = json.loads((out / "cv-search-results.json").read_text())
    assert search["holdout_evaluations"] == 0 and len(search["configurations"]) == 12
    assert all("holdout_metrics" not in r for r in search["configurations"])
    assert sum(r.get("untuned_cv_reproduced_exactly", False) for r in search["configurations"]) == 2
    assert result["events"][1]["event"] == "both_choices_locked_before_any_holdout_evaluation"


def test_modified_imbalance_artifact_blocks_before_search(prepared, tmp_path):
    path, schema, provenance, base, imbalance, _ = prepared
    comparison_file = imbalance / "comparison.json"
    comparison_file.write_text(comparison_file.read_text()+" ")
    out = tmp_path / "blocked"
    with pytest.raises(ValueError, match="integrity"):
        tuning.run(path, schema, provenance, base, imbalance, out, authorize=True)
    assert not out.exists()
