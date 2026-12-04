"""Bounded SVM search on saved training folds; lock both choices before holdout use."""
from __future__ import annotations

import argparse
import csv
import json
import warnings
from datetime import datetime, timezone
from pathlib import Path

import joblib
import pandas as pd

from .dataset import sha256
from .imbalance import check_sampling_feasibility, imbalance_record
from .modeling import build_pipeline, evaluate, preprocessing_record
from .runner import ROOT, make_manifest, write_json
from .temporal_baseline import LIMITATIONS, METRICS, baseline_x, verify_inputs
from .temporal_dataset import POLICY_VERSION
from .temporal_imbalance import load_reference, summarize_folds

STRATEGIES = ("class_weight", "smote")
CONFIGURATIONS = tuple({"C": c, "gamma": g} for c in (0.5, 1.0, 2.0) for g in ("scale", "auto"))
SELECTION_POLICY = {
    "information": "Only training-fold validation metrics; no holdout input",
    "specificity_guard": "Mean specificity >= same-strategy untuned mean minus 0.05",
    "specificity_max_decrease": 0.05,
    "priority": ["recall_sensitivity", "f1", "balanced_accuracy", "roc_auc", "specificity"],
    "practical_similarity_band": 0.02,
    "stability_priority": ["recall_sensitivity", "f1", "balanced_accuracy"],
    "tie_break": "After CV means and SD similarity bands: smaller C (stronger regularization), then original gamma=scale",
    "accuracy_used_for_selection": False,
    "final_thesis_model_selection": False,
}
EXTRA_LIMITATIONS = [
    "Only twelve fixed SVM/strategy configurations were compared on the existing training folds; CV selection estimates are optimistic because the same folds select and describe configurations (no nested-CV claim).",
    "The holdout was already inspected in prior baseline/imbalance experiments. One evaluation per selected strategy here does not make it a fresh independent test set.",
    "The 0.02 practical-similarity bands and 0.05 allowable mean-specificity decrease are predeclared CV selection conventions, not clinical/institutional thresholds or changes to the academic target.",
    "SMOTE interpolations are training-only numerical points, not extra genuine students; fractional counts and implausible combinations remain possible. No FPROG data were loaded.",
    "No kernel search, seed search, threshold optimization, feature selection, tuning of SMOTE neighbors, final model selection, full-cohort refit or deployment.",
]


def stamp():
    return datetime.now(timezone.utc).isoformat()


def select_configuration(records, untuned_cv):
    """Pure CV-only selection: cannot access dataset, labels, pipelines or holdout."""
    pool = [r for r in records if r["cv_mean_metrics"]["specificity"] + 1e-12 >=
            untuned_cv["specificity"] - SELECTION_POLICY["specificity_max_decrease"]]
    if not pool:
        raise ValueError("No configuration satisfies the predeclared specificity guard.")
    trace = [{"stage": "specificity_guard", "remaining": [r["configuration_id"] for r in pool]}]
    band = SELECTION_POLICY["practical_similarity_band"]
    for name in SELECTION_POLICY["priority"]:
        best = max(r["cv_mean_metrics"][name] for r in pool)
        pool = [r for r in pool if r["cv_mean_metrics"][name] >= best - band - 1e-12]
        trace.append({"stage": "mean_"+name, "best": best, "remaining": [r["configuration_id"] for r in pool]})
    for name in SELECTION_POLICY["stability_priority"]:
        best = min(r["cv_std_metrics"][name] for r in pool)
        pool = [r for r in pool if r["cv_std_metrics"][name] <= best + band + 1e-12]
        trace.append({"stage": "sd_"+name, "best": best, "remaining": [r["configuration_id"] for r in pool]})
    selected = min(pool, key=lambda r: (r["parameters"]["C"], r["parameters"]["gamma"] != "scale"))
    return {"configuration_id": selected["configuration_id"], "parameters": selected["parameters"],
            "cv_mean_metrics": selected["cv_mean_metrics"], "cv_std_metrics": selected["cv_std_metrics"],
            "selection_trace": trace}


def configured_pipeline(strategy, parameters, reference_parameters):
    pipeline = build_pipeline("svm", seed=42, strategy=strategy, smote_k=5)
    pipeline.set_params(model__C=parameters["C"], model__gamma=parameters["gamma"])
    expected = {**reference_parameters, **parameters}
    if pipeline.named_steps["model"].get_params() != expected:
        raise ValueError("SVM changed beyond the authorized C/gamma parameters.")
    if (strategy == "smote") != ("sampler" in pipeline.named_steps):
        raise ValueError("Unexpected sampling pipeline.")
    return pipeline


def search(training_x, training_y, folds, references):
    """Only training rows are passed into this function; global row indices are retained."""
    records = []
    if set(training_x.index) != set(training_y.index):
        raise ValueError("Training features and labels do not align.")
    for strategy in STRATEGIES:
        reference = references[strategy]
        for parameters in CONFIGURATIONS:
            key = f"{strategy}__C{parameters['C']:g}__gamma-{parameters['gamma']}"
            results = []
            for fit, valid in folds:
                if set(fit) & set(valid) or set(fit) | set(valid) != set(training_x.index):
                    raise ValueError("CV indices escape the training-only search input.")
                pipeline = configured_pipeline(strategy, parameters, reference["hyperparameters"])
                y_fit = training_y.loc[fit].to_numpy()
                pipeline.fit(training_x.loc[fit], y_fit)
                results.append({"metrics": evaluate(pipeline, training_x.loc[valid], training_y.loc[valid].to_numpy()),
                                "preprocessing": preprocessing_record(pipeline),
                                "imbalance": imbalance_record(pipeline, y_fit, strategy),
                                "real_validation_rows": len(valid), "validation_synthetic_rows": 0})
            mean, std = summarize_folds(results)
            row = {"configuration_id": key, "strategy": strategy, "parameters": dict(parameters),
                   "hyperparameters": pipeline.named_steps["model"].get_params(),
                   "cv": results, "cv_mean_metrics": mean, "cv_std_metrics": std,
                   "versus_untuned_cv_delta": {k: mean[k] - reference["cv_mean_metrics"][k] for k in METRICS},
                   "cv_improving_folds_vs_untuned": {k: sum(f["metrics"][k] > b["metrics"][k] for f, b in zip(results, reference["cv"])) for k in METRICS}}
            if parameters == {"C": 1.0, "gamma": "scale"}:
                if mean != reference["cv_mean_metrics"] or std != reference["cv_std_metrics"] or results != reference["cv"]:
                    raise ValueError("Untuned training-CV reference did not reproduce exactly.")
                row["untuned_cv_reproduced_exactly"] = True
            records.append(row)
    return records


def load_imbalance_reference(path, data, baseline):
    integrity = json.loads((path / "integrity.json").read_text(encoding="utf-8"))
    for name, digest in integrity["artifact_sha256"].items():
        if Path(name).name != name or sha256(path / name) != digest:
            raise ValueError("Imbalance experiment artifact integrity failed.")
    manifest = json.loads((path / "manifest.json").read_text(encoding="utf-8"))
    if (manifest["status"] != "completed_controlled_imbalance_comparison" or
            manifest["dataset_sha256"] != data.report["dataset_sha256"] or
            (path / "split-indices.json").read_bytes() != (baseline / "split-indices.json").read_bytes()):
        raise ValueError("Imbalance reference does not match the reviewed cohort/partitions.")
    for name, digest in manifest["implementation_sha256"].items():
        source = ROOT / "ml" / name if name.startswith("requirements") else Path(__file__).parent / name
        if sha256(source) != digest:
            raise ValueError("Imbalance implementation changed; review required.")
    # Deliberately project out all historical holdout results before tuning/selection.
    return {s: {k: manifest["algorithms"]["svm__"+s][k] for k in
                ["hyperparameters", "cv", "cv_mean_metrics", "cv_std_metrics"]} for s in STRATEGIES}


def run(dataset_path, schema_path, provenance_path, baseline, imbalance, output, *, authorize=False):
    if not authorize:
        raise ValueError("Explicit --authorize-training required for bounded SVM tuning.")
    if output.exists():
        raise FileExistsError("Result directory exists; no overwriting allowed.")
    data = verify_inputs(dataset_path, schema_path, provenance_path)
    _, train, test, folds = load_reference(data, baseline)
    references = load_imbalance_reference(imbalance, data, baseline)
    x, y = baseline_x(data), data.y
    for fit, _ in [(train, test), *folds]:
        check_sampling_feasibility(y[fit], "smote", k_neighbors=5)
    files = [dataset_path, schema_path, provenance_path,
             schema_path.parent / json.loads(schema_path.read_text(encoding="utf-8"))["source_feature_filename"]]
    files += [p for folder in [baseline, imbalance] for p in folder.iterdir() if p.is_file()]
    bound = {p: sha256(p) for p in files}
    manifest = make_manifest(data, 42, train, test, folds, list(x.columns))
    manifest.update(dataset_contract="oop-temporal-v1", target_policy_version=POLICY_VERSION,
                    export_schema_sha256=sha256(schema_path), provenance_sha256=sha256(provenance_path),
                    reused_split_sha256=sha256(baseline / "split-indices.json"),
                    split_strategy="Exact stored baseline holdout AND all five training CV folds; no split generation",
                    authorization="User request: Run Bounded Training-Only Hyperparameter Tuning for Selected SVM Imbalance Candidates, 2026-10-21",
                    source_schema_training_authorized=False, algorithms_tuned=["svm"],
                    strategies=list(STRATEGIES), configurations_per_strategy=list(CONFIGURATIONS),
                    expected_search_fits=60, expected_final_fits=2, test_size=0.2, cv_folds=5,
                    selection_policy=SELECTION_POLICY, cv_std_definition="population SD, ddof=0; not a confidence interval",
                    smote_k_neighbors=5, synthetic_fprog_training_rows=0,
                    excluded_all_missing=["activity_duration_seconds", "attendance_rate"],
                    missingness=data.report["predictors"], risk_reason_counts=data.report["risk_reason_counts"],
                    database_access="none; explicit local files only", limitations=LIMITATIONS+EXTRA_LIMITATIONS,
                    input_hashes={str(p.relative_to(ROOT)) if p.is_relative_to(ROOT) else p.name: h for p, h in bound.items()},
                    events=[], holdout_evaluations={s: 0 for s in STRATEGIES})
    output.mkdir(parents=True, exist_ok=False)
    caught = []
    try:
        write_json(output / "validation.json", data.report)
        with (output / "split-indices.json").open("xb") as stream:
            stream.write((baseline / "split-indices.json").read_bytes())
        write_json(output / "selection-policy.json", SELECTION_POLICY)
        manifest["files_created"] += ["validation.json", "split-indices.json", "selection-policy.json"]
        manifest["events"].append({"event": "policy_locked_before_search", "at": stamp(), "sha256": sha256(output / "selection-policy.json")})
        with warnings.catch_warnings(record=True) as caught:
            warnings.simplefilter("always")
            records = search(x.iloc[train].copy(), pd.Series(y[train], index=train), folds, references)
            write_json(output / "cv-search-results.json", {"configurations": records, "untuned_references": references,
                       "selection_policy": SELECTION_POLICY, "holdout_evaluations": 0})
            with (output / "cv-search-results.csv").open("x", encoding="utf-8", newline="") as stream:
                writer = csv.DictWriter(stream, fieldnames=["configuration_id", "strategy", "C", "gamma", *[p+k for p in ["mean_", "sd_"] for k in METRICS]])
                writer.writeheader()
                for r in records:
                    writer.writerow({"configuration_id": r["configuration_id"], "strategy": r["strategy"], **r["parameters"],
                        **{"mean_"+k: r["cv_mean_metrics"][k] for k in METRICS}, **{"sd_"+k: r["cv_std_metrics"][k] for k in METRICS}})
            selections = {s: select_configuration([r for r in records if r["strategy"] == s], references[s]["cv_mean_metrics"]) for s in STRATEGIES}
            selected_payload = {"selected_using": "training CV only", "holdout_evaluations_at_selection": 0,
                                "selection_policy": SELECTION_POLICY, "strategies": selections, "selected_at_utc": stamp()}
            write_json(output / "selected-configurations.json", selected_payload)
            selected_hash = sha256(output / "selected-configurations.json")
            manifest["events"].append({"event": "both_choices_locked_before_any_holdout_evaluation", "at": stamp(), "sha256": selected_hash})
            manifest["files_created"] += ["cv-search-results.csv", "cv-search-results.json", "selected-configurations.json"]
            manifest["selected_configurations_sha256"] = selected_hash
            for strategy in STRATEGIES:
                selection = selections[strategy]
                record = next(r for r in records if r["configuration_id"] == selection["configuration_id"])
                pipeline = configured_pipeline(strategy, selection["parameters"], references[strategy]["hyperparameters"])
                pipeline.fit(x.iloc[train], y[train])
                manifest["events"].append({"event": "selected_training_fit_complete", "strategy": strategy, "at": stamp()})
                # The only holdout evaluation for this strategy, after both CV choices are locked.
                holdout = evaluate(pipeline, x.iloc[test], y[test])
                manifest["holdout_evaluations"][strategy] += 1
                manifest["events"].append({"event": "single_holdout_evaluation_complete", "strategy": strategy, "at": stamp()})
                result = {"strategy": strategy, "parameters": selection["parameters"],
                          "hyperparameters": pipeline.named_steps["model"].get_params(),
                          "selected_configuration_id": selection["configuration_id"],
                          "cv_mean_metrics": record["cv_mean_metrics"], "cv_std_metrics": record["cv_std_metrics"],
                          "versus_untuned_cv_delta": record["versus_untuned_cv_delta"],
                          "cv_improving_folds_vs_untuned": record["cv_improving_folds_vs_untuned"],
                          "holdout_metrics": holdout, "holdout_evaluations": 1,
                          "preprocessing": preprocessing_record(pipeline), "imbalance": imbalance_record(pipeline, y[train], strategy)}
                joblib.dump(pipeline, output / ("svm__"+strategy+".joblib"))
                result["model_sha256"] = sha256(output / ("svm__"+strategy+".joblib"))
                write_json(output / ("svm__"+strategy+".metrics.json"), result)
                manifest["algorithms"][strategy] = result
                manifest["files_created"] += ["svm__"+strategy+".joblib", "svm__"+strategy+".metrics.json"]
        write_json(output / "comparison.json", {"selected": list(manifest["algorithms"].values()), "final_model_selected": False})
        with (output / "comparison.csv").open("x", encoding="utf-8", newline="") as stream:
            writer = csv.DictWriter(stream, fieldnames=["strategy", "C", "gamma", *METRICS, *[p+k for p in ["cv_mean_", "cv_sd_"] for k in METRICS]])
            writer.writeheader()
            for a in manifest["algorithms"].values():
                writer.writerow({"strategy": a["strategy"], **a["parameters"], **{k: a["holdout_metrics"][k] for k in METRICS},
                    **{"cv_mean_"+k: a["cv_mean_metrics"][k] for k in METRICS}, **{"cv_sd_"+k: a["cv_std_metrics"][k] for k in METRICS}})
        write_json(output / "confusion-matrices.json", {s: {"order": ["not_at_risk", "at_risk"], "axes": "actual rows, predicted columns",
                   "matrix": a["holdout_metrics"]["confusion_matrix"]} for s, a in manifest["algorithms"].items()})
        with (output / "limitations.txt").open("x", encoding="utf-8") as stream:
            stream.write("\n\n".join(manifest["limitations"])+"\n")
        manifest["files_created"] += ["comparison.csv", "comparison.json", "confusion-matrices.json", "limitations.txt"]
        if sha256(output / "selected-configurations.json") != selected_hash or any(sha256(p) != h for p, h in bound.items()):
            raise ValueError("Selection or protected inputs changed during experiment.")
        manifest["inputs_unchanged"] = True
        manifest["status"] = "completed_bounded_training_only_svm_tuning"
    except Exception:
        manifest["status"] = "failed; partial artifacts are not completed results"
        raise
    finally:
        manifest["runtime_warnings"] = sorted({str(w.message) for w in caught})
        manifest["files_created"].append("manifest.json")
        write_json(output / "manifest.json", manifest)
    return manifest


def main(argv=None):
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("dataset", type=Path)
    for name in ["schema", "provenance", "baseline", "imbalance", "output"]:
        parser.add_argument("--"+name, type=Path, required=True)
    parser.add_argument("--authorize-training", action="store_true")
    a = parser.parse_args(argv)
    result = run(a.dataset.resolve(), a.schema.resolve(), a.provenance.resolve(), a.baseline.resolve(), a.imbalance.resolve(), a.output.resolve(), authorize=a.authorize_training)
    print(json.dumps({"status": result["status"], "holdout_evaluations": result["holdout_evaluations"],
                      "selected": {s: a["parameters"] for s, a in result["algorithms"].items()}, "output": str(a.output)}, indent=2))
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
