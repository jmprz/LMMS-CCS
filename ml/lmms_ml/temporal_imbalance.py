"""Authorized OOP imbalance comparison using stored baseline partitions, never new splits."""
from __future__ import annotations

import argparse
import csv
import json
import warnings
from collections import Counter
from pathlib import Path

import joblib
import numpy as np

from .dataset import sha256
from .imbalance import STRATEGIES, check_sampling_feasibility, imbalance_record
from .modeling import MODEL_NAMES, build_pipeline, check_partition, evaluate, preprocessing_record
from .runner import ROOT, make_manifest, write_json
from .temporal_baseline import LIMITATIONS, METRICS, baseline_x, verify_inputs
from .temporal_dataset import POLICY_VERSION

SPLIT_HASH = "a6e94b80e18869a21744dda2eb48bd41d9542b9398276d9e4d9fe3a533318990"
WEIGHT_SUPPORTED = {"logistic_regression", "decision_tree", "random_forest", "svm"}
EXTRA_LIMITATIONS = [
    "The exact baseline holdout and all five CV folds were read from saved indices, not regenerated. Repeated inspection of this small holdout does not provide independent confirmation; no tuning or final selection may use it.",
    "SMOTE is training-only numerical interpolation, not additional genuine students. It can create fractional counts and educationally implausible combinations; no synthetic FPROG observations are used.",
    "The existing approved SMOTE pipeline scales all models before interpolation, including trees. This exception is retained; its tree results reflect both the sampling strategy and this prescribed preprocessing difference.",
    "Fold metrics are dependent and small-sample estimates. Population SD across five folds is descriptive, not a confidence interval or proof of significant improvement.",
]


def read_partitions(data, payload):
    """Validate stored positions without invoking any random splitter."""
    def positions(values):
        if (not isinstance(values, list) or not values or any(type(v) is not int or not 0 <= v < len(data.frame) for v in values)
                or len(values) != len(set(values))):
            raise ValueError("Invalid stored baseline row positions.")
        return np.asarray(values, dtype=int)

    train, test = positions(payload["train"]), positions(payload["test"])
    check_partition(data.y, data.groups, train, test)
    if set(train) | set(test) != set(range(len(data.frame))):
        raise ValueError("Stored train/test do not cover the exact cohort.")
    if len(payload["cv"]) != 5:
        raise ValueError("Exactly five stored baseline folds required.")
    folds, validated = [], []
    for row in payload["cv"]:
        fit, valid = positions(row["fit"]), positions(row["validation"])
        check_partition(data.y, data.groups, fit, valid)
        if set(fit) | set(valid) != set(train) or set(data.groups[fit]) & set(data.groups[test]) or set(data.groups[valid]) & set(data.groups[test]):
            raise ValueError("Stored CV contains holdout observations or does not partition training.")
        folds.append((fit, valid))
        validated.extend(valid.tolist())
    if Counter(validated) != Counter(train.tolist()):
        raise ValueError("Stored CV must validate each training row exactly once.")
    return train, test, folds


def load_reference(data, baseline):
    integrity = json.loads((baseline / "integrity.json").read_text(encoding="utf-8"))
    for name, digest in integrity["artifact_sha256"].items():
        if Path(name).name != name or sha256(baseline / name) != digest:
            raise ValueError("Baseline artifact integrity failed.")
    split_path = baseline / "split-indices.json"
    if sha256(split_path) != SPLIT_HASH:
        raise ValueError("Stored split differs from the approved baseline; no new split allowed.")
    manifest = json.loads((baseline / "manifest.json").read_text(encoding="utf-8"))
    if (manifest["status"] != "completed_candidate_evaluation" or manifest["dataset_sha256"] != data.report["dataset_sha256"] or
            manifest["random_seed"] != 42 or manifest["cv_folds"] != 5 or manifest["resampling_strategy"] != "none" or
            manifest["predictors"] != list(baseline_x(data))):
        raise ValueError("Baseline manifest does not match this approved experiment.")
    for name, digest in manifest["implementation_sha256"].items():
        path = ROOT / "ml" / name if name.startswith("requirements") else Path(__file__).parent / name
        if sha256(path) != digest:
            raise ValueError("Baseline implementation/dependency definition changed; review required.")
    payload = json.loads(split_path.read_text(encoding="utf-8"))
    train, test, cv = read_partitions(data, payload)
    current = make_manifest(data, 42, train, test, cv, list(baseline_x(data)))
    for name in ["train", "test", "partition_index_sha256", "software"]:
        if current[name] != manifest[name]:
            raise ValueError("Stored partitions, population or installed libraries differ from baseline.")
    return manifest, train, test, cv


def summarize_folds(folds):
    return ({k: float(np.mean([f["metrics"][k] for f in folds])) for k in METRICS},
            {k: float(np.std([f["metrics"][k] for f in folds], ddof=0)) for k in METRICS})


def check_parameters(model, strategy, reference):
    expected = dict(reference)
    if strategy == "class_weight":
        expected["class_weight"] = "balanced"
    if model.get_params() != expected:
        raise ValueError("Estimator parameters differ from the baseline beyond approved class weighting.")


def compare_result(result, none):
    return {"holdout_delta": {k: result["holdout_metrics"][k] - none["holdout_metrics"][k] for k in METRICS},
            "cv_mean_delta": {k: result["cv_mean_metrics"][k] - none["cv_mean_metrics"][k] for k in METRICS},
            "cv_fold_deltas": [{k: f["metrics"][k] - b["metrics"][k] for k in METRICS} for f, b in zip(result["cv"], none["cv"])],
            "cv_improving_fold_counts": {k: sum(f["metrics"][k] > b["metrics"][k] for f, b in zip(result["cv"], none["cv"])) for k in METRICS}}


def run(dataset_path, schema_path, provenance_path, baseline, output, *, authorize=False):
    if not authorize:
        raise ValueError("Explicit --authorize-training required for this controlled comparison.")
    if output.exists():
        raise FileExistsError("Results directory already exists; no overwrite allowed.")
    data = verify_inputs(dataset_path, schema_path, provenance_path)
    reference, train, test, cv = load_reference(data, baseline)
    x, y = baseline_x(data), data.y
    for fit, _ in [(train, test), *cv]:
        for strategy in STRATEGIES:
            check_sampling_feasibility(y[fit], strategy, k_neighbors=5)
        if len(fit) < 5 or not x.iloc[fit].notna().any().any():
            raise ValueError("Infeasible baseline training partition.")
    # Bind every existing baseline artifact as well as all cohort companions.
    input_files = [dataset_path, schema_path, provenance_path,
                   schema_path.parent / json.loads(schema_path.read_text(encoding="utf-8"))["source_feature_filename"]]
    input_files += [p for p in baseline.iterdir() if p.is_file()]
    bound = {p: sha256(p) for p in input_files}
    manifest = make_manifest(data, 42, train, test, cv, list(x.columns))
    manifest.update(dataset_contract="oop-temporal-v1", target_policy_version=POLICY_VERSION,
                    export_schema_sha256=sha256(schema_path), provenance_sha256=sha256(provenance_path),
                    source_schema_training_authorized=False,
                    authorization="Explicit user request: Run Controlled Imbalance Strategy Comparison, 2026-10-21",
                    authorization_scope="This temporal comparison only; official-grade gates and source schema remain unchanged",
                    baseline_manifest_sha256=sha256(baseline / "manifest.json"),
                    reused_split_sha256=sha256(baseline / "split-indices.json"),
                    split_strategy="Exact saved baseline train/test AND five grouped/stratified CV partitions; no split generation",
                    test_size=0.2, cv_folds=5, imbalance_strategies=list(STRATEGIES), smote_k_neighbors=5,
                    excluded_all_missing=["activity_duration_seconds", "attendance_rate"],
                    missingness=data.report["predictors"], constant_predictors=data.report["constant_predictors"],
                    risk_reason_counts=data.report["risk_reason_counts"],
                    synthetic_fprog_training_rows=0, input_real_rows=len(data.frame),
                    participant_count_policy="108 genuine participants only; sampled/interpolated training rows are never students",
                    database_access="none; explicit local CSV/JSON files only",
                    selection_policy="Fixed candidate/strategy comparison; no tuning, automatic selection or full-cohort refit",
                    limitations=LIMITATIONS + EXTRA_LIMITATIONS, unsupported_combinations=[],
                    inputs={str(p.relative_to(ROOT)) if p.is_relative_to(ROOT) else p.name: h for p, h in bound.items()})
    output.mkdir(parents=True, exist_ok=False)
    caught = []
    try:
        write_json(output / "validation.json", data.report)
        with (output / "split-indices.json").open("xb") as stream:
            stream.write((baseline / "split-indices.json").read_bytes())
        manifest["files_created"] += ["validation.json", "split-indices.json"]
        with warnings.catch_warnings(record=True) as caught:
            warnings.simplefilter("always")
            for name in MODEL_NAMES:
                none = None
                for strategy in STRATEGIES:
                    key = name + "__" + strategy
                    if strategy == "class_weight" and name not in WEIGHT_SUPPORTED:
                        manifest["unsupported_combinations"].append({"algorithm": name, "strategy": strategy,
                            "status": "unsupported; not fitted", "reason": "Estimator has no native class_weight parameter"})
                        continue
                    folds = []
                    for fit, valid in cv:
                        pipeline = build_pipeline(name, seed=42, strategy=strategy, smote_k=5)
                        check_parameters(pipeline.named_steps["model"], strategy, reference["algorithms"][name]["hyperparameters"])
                        pipeline.fit(x.iloc[fit], y[fit])
                        folds.append({"metrics": evaluate(pipeline, x.iloc[valid], y[valid]),
                                      "preprocessing": preprocessing_record(pipeline),
                                      "imbalance": imbalance_record(pipeline, y[fit], strategy),
                                      "real_validation_rows": len(valid), "validation_synthetic_rows": 0})
                    pipeline = build_pipeline(name, seed=42, strategy=strategy, smote_k=5)
                    check_parameters(pipeline.named_steps["model"], strategy, reference["algorithms"][name]["hyperparameters"])
                    pipeline.fit(x.iloc[train], y[train])
                    mean, std = summarize_folds(folds)
                    result = {"algorithm": name, "strategy": strategy, "estimator": type(pipeline.named_steps["model"]).__name__,
                              "hyperparameters": pipeline.named_steps["model"].get_params(),
                              "preprocessing": preprocessing_record(pipeline), "cv": folds,
                              "imbalance": imbalance_record(pipeline, y[train], strategy),
                              "cv_mean_metrics": mean, "cv_std_metrics": std,
                              "cv_std_definition": "population SD across five folds; not a confidence interval",
                              "holdout_metrics": evaluate(pipeline, x.iloc[test], y[test])}
                    if strategy == "none":
                        for field in ["holdout_metrics", "cv_mean_metrics", "cv_std_metrics", "preprocessing", "cv"]:
                            if result[field] != reference["algorithms"][name][field]:
                                raise ValueError("None strategy did not reproduce the historical baseline exactly.")
                        result["historical_baseline_reproduced_exactly"] = True
                        none = result
                    result["versus_same_model_none"] = compare_result(result, none)
                    joblib.dump(pipeline, output / (key + ".joblib"))
                    result["model_sha256"] = sha256(output / (key + ".joblib"))
                    write_json(output / (key + ".metrics.json"), result)
                    manifest["algorithms"][key] = result
                    manifest["files_created"] += [key + ".joblib", key + ".metrics.json"]
        variants = list(manifest["algorithms"].values())
        write_json(output / "comparison.json", {"variants": variants, "unsupported_combinations": manifest["unsupported_combinations"],
                   "selection_policy": manifest["selection_policy"], "reused_split_sha256": manifest["reused_split_sha256"]})
        columns = ["algorithm", "strategy", "class_weight_status", "resampling_used", "real_train_rows", "effective_train_rows",
                   "added_training_rows", "test_rows", "TN", "FP", "FN", "TP", *METRICS,
                   *["cv_mean_"+k for k in METRICS], *["cv_std_"+k for k in METRICS],
                   *["holdout_delta_"+k for k in METRICS], *["cv_delta_"+k for k in METRICS]]
        with (output / "comparison.csv").open("x", encoding="utf-8", newline="") as stream:
            writer = csv.DictWriter(stream, fieldnames=columns); writer.writeheader()
            for a in variants:
                h, b = a["holdout_metrics"], a["imbalance"]
                tn, fp, fn, tp = np.asarray(h["confusion_matrix"]).ravel().tolist()
                writer.writerow({"algorithm": a["algorithm"], "strategy": a["strategy"], "class_weight_status": b["class_weight_status"],
                    "resampling_used": a["strategy"] in ("random_over", "smote"), "real_train_rows": len(train),
                    "effective_train_rows": b["effective_training_rows_after_resampling"], "added_training_rows": b["added_training_rows"],
                    "test_rows": len(test), "TN": tn, "FP": fp, "FN": fn, "TP": tp, **{k: h[k] for k in METRICS},
                    **{"cv_mean_"+k: a["cv_mean_metrics"][k] for k in METRICS}, **{"cv_std_"+k: a["cv_std_metrics"][k] for k in METRICS},
                    **{"holdout_delta_"+k: a["versus_same_model_none"]["holdout_delta"][k] for k in METRICS},
                    **{"cv_delta_"+k: a["versus_same_model_none"]["cv_mean_delta"][k] for k in METRICS}})
        write_json(output / "confusion-matrices.json", {a["algorithm"]+"__"+a["strategy"]: {
            "order": ["not_at_risk", "at_risk"], "axes": "actual rows, predicted columns", "matrix": a["holdout_metrics"]["confusion_matrix"]} for a in variants})
        with (output / "limitations.txt").open("x", encoding="utf-8") as stream:
            stream.write("\n\n".join(manifest["limitations"])+"\n")
        manifest["files_created"] += ["comparison.json", "comparison.csv", "confusion-matrices.json", "limitations.txt"]
        if any(sha256(p) != digest for p, digest in bound.items()):
            raise ValueError("Input or historical baseline changed during comparison; results invalid.")
        manifest["inputs_unchanged"] = True
        manifest["status"] = "completed_controlled_imbalance_comparison"
    except Exception:
        manifest["status"] = "failed; partial artifacts are not a completed comparison"
        raise
    finally:
        manifest["runtime_warnings"] = sorted({str(w.message) for w in caught})
        manifest["files_created"].append("manifest.json")
        write_json(output / "manifest.json", manifest)
    return manifest


def main(argv=None):
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("dataset", type=Path)
    parser.add_argument("--schema", type=Path, required=True)
    parser.add_argument("--provenance", type=Path, required=True)
    parser.add_argument("--baseline", type=Path, required=True)
    parser.add_argument("--output", type=Path, required=True)
    parser.add_argument("--authorize-training", action="store_true")
    args = parser.parse_args(argv)
    result = run(args.dataset.resolve(), args.schema.resolve(), args.provenance.resolve(), args.baseline.resolve(), args.output.resolve(), authorize=args.authorize_training)
    print(json.dumps({"status": result["status"], "valid_combinations": len(result["algorithms"]),
                      "unsupported_combinations": result["unsupported_combinations"], "train": result["train"], "test": result["test"],
                      "reused_split_sha256": result["reused_split_sha256"], "output": str(args.output)}, indent=2))
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
