"""Freeze the reviewed fitted temporal candidate; no training, prediction or search."""
from __future__ import annotations

import argparse
import json
from datetime import datetime, timezone
from pathlib import Path

import joblib

from .dataset import sha256
from .modeling import preprocessing_record
from .runner import ROOT, git_value, write_json
from .temporal_baseline import baseline_x, verify_inputs
from .temporal_imbalance import load_reference
from .temporal_svm_tuning import load_imbalance_reference

LIMITATIONS = [
    "Only 108 genuine students from two OOP classes: 86 training and 22 holdout. There are five at-risk holdout students; each changes sensitivity by 20 percentage points.",
    "36 of 37 at-risk labels represent verified later posttest nonparticipation; only one represents below-70 performance. This primarily models the combined research-defined academic-risk endpoint, particularly later nonparticipation. It is not validated prediction of failing grades.",
    "The holdout was inspected in earlier baseline, imbalance and tuning studies. It is not a fresh independent test; final candidate designation does not erase that limitation.",
    "CV configuration selection and performance reporting used the same five training folds, without nested CV. Fold means can be optimistic; population SD is not a confidence interval.",
    "SMOTE introduces interpolated feature-space points, potentially fractional counts and educationally implausible combinations. These are not additional students or genuine observations.",
    "Experimental/control assignment remains outside X, but intervention, assessment difficulty and class opportunity differences may confound interpretation.",
    "Task and reading evidence have substantial missingness; existing reading totals can include legacy measurements. Numeric coverage does not prove verified active engagement.",
    "No claim of universal optimality, calibrated probabilities, external validity, deployment readiness or an institutional final-grade target. No full-cohort refit has been performed.",
]


def checked_bundle(directory):
    integrity = json.loads((directory / "integrity.json").read_text(encoding="utf-8"))
    if not integrity.get("artifact_sha256"):
        raise ValueError("Missing source integrity inventory.")
    for name, digest in integrity["artifact_sha256"].items():
        if Path(name).name != name or sha256(directory / name) != digest:
            raise ValueError("Historical artifact integrity failed; no packaging allowed.")
    return json.loads((directory / "manifest.json").read_text(encoding="utf-8"))


def verify_candidate(dataset, schema, provenance, baseline, imbalance, tuning):
    data = verify_inputs(dataset, schema, provenance)
    base, train, test, _ = load_reference(data, baseline)
    load_imbalance_reference(imbalance, data, baseline)
    manifests = {"baseline": checked_bundle(baseline), "imbalance": checked_bundle(imbalance), "tuning": checked_bundle(tuning)}
    current = manifests["tuning"]
    if current["status"] != "completed_bounded_training_only_svm_tuning":
        raise ValueError("Tuning experiment is not complete.")
    choices_path = tuning / "selected-configurations.json"
    choices = json.loads(choices_path.read_text(encoding="utf-8"))
    if (sha256(choices_path) != current["selected_configurations_sha256"] or
            choices["selected_using"] != "training CV only" or choices["holdout_evaluations_at_selection"] != 0 or
            current["holdout_evaluations"] != {"class_weight": 1, "smote": 1} or
            choices["strategies"]["smote"]["parameters"] != {"C": 1.0, "gamma": "auto"}):
        raise ValueError("Stored choice differs from the user-authorized final candidate.")
    for folder in [imbalance, tuning]:
        if (folder / "split-indices.json").read_bytes() != (baseline / "split-indices.json").read_bytes():
            raise ValueError("Historical split bytes differ.")
    if any(current[k] != base[k] for k in ["dataset_sha256", "train", "test", "software", "partition_index_sha256", "predictors"]):
        raise ValueError("Selected source does not match the original cohort, predictors or split.")
    if current["student_group_overlap"] != 0 or current["predictors"] != list(baseline_x(data)):
        raise ValueError("Grouping/predictor contract mismatch.")
    for name, digest in current["implementation_sha256"].items():
        path = ROOT / "ml" / name if name.startswith("requirements") else Path(__file__).parent / name
        if sha256(path) != digest:
            raise ValueError("Tuning source/dependency definitions changed; review required.")
    search = json.loads((tuning / "cv-search-results.json").read_text(encoding="utf-8"))
    records = {r["configuration_id"]: r for r in search["configurations"]}
    for strategy in ["smote", "class_weight"]:
        result = current["algorithms"][strategy]
        choice = choices["strategies"][strategy]
        fold_record = records[choice["configuration_id"]]
        if (result != json.loads((tuning / ("svm__"+strategy+".metrics.json")).read_text(encoding="utf-8")) or
                result["parameters"] != choice["parameters"] or
                any(result[k] != choice[k] or result[k] != fold_record[k] for k in ["cv_mean_metrics", "cv_std_metrics"]) or
                sha256(tuning / ("svm__"+strategy+".joblib")) != result["model_sha256"]):
            raise ValueError("Choice, fitted-model metadata or metrics disagree.")
    candidate = current["algorithms"]["smote"]
    # Trusted local pipeline is deserialized only after verifying the recorded SHA-256.
    # Inspect fitted state/parameters; never call fit, predict, score or transform.
    pipeline = joblib.load(tuning / "svm__smote.joblib")
    if (list(pipeline.named_steps) != ["impute", "scale", "sampler", "model"] or
            pipeline.named_steps["model"].get_params() != candidate["hyperparameters"] or
            preprocessing_record(pipeline) != candidate["preprocessing"] or
            list(pipeline.named_steps["impute"].feature_names_in_) != current["predictors"]):
        raise ValueError("Fitted pipeline state does not match recorded preprocessing/parameters.")
    sampler = pipeline.named_steps["sampler"]
    if (sampler.sampler_.get_params() != candidate["imbalance"]["sampler_parameters"] or
            any(candidate["imbalance"].get(k) != v for k, v in sampler.record_.items())):
        raise ValueError("Fitted sampler does not match the recorded SMOTE configuration/counts.")
    return data, manifests, choices, records


def table(headers, rows):
    return "\n".join(["| "+" | ".join(headers)+" |", "|"+"|".join("---" for _ in headers)+"|",
                      *["| "+" | ".join(map(str, row))+" |" for row in rows]])


def value(metric, number):
    return f"{number:.3f}" if metric in ("f1", "roc_auc") else f"{100*number:.2f}%"


def documents(data, manifests, records):
    current = manifests["tuning"]
    selected, weighted = current["algorithms"]["smote"], current["algorithms"]["class_weight"]
    original_weighted = manifests["imbalance"]["algorithms"]["svm__class_weight"]
    keys = ["accuracy", "precision", "recall_sensitivity", "specificity", "f1", "balanced_accuracy", "roc_auc"]
    headings = ["Accuracy", "Precision", "Recall", "Specificity", "F1", "Balanced accuracy", "AUC"]
    metric_table = table(["Metric", "Training CV mean", "CV population SD", "Recorded holdout"], [
        [h, value(k, selected["cv_mean_metrics"][k]), value(k, selected["cv_std_metrics"][k]), value(k, selected["holdout_metrics"][k])]
        for k, h in zip(keys, headings)])
    comparator_table = table(["Candidate", "C / gamma", "CV recall", "CV F1", "CV BA", "CV AUC", "Recall SD"], [
        [label, f"{r['parameters']['C']:g} / {r['parameters']['gamma']}" if "parameters" in r else "1 / scale",
         value("recall_sensitivity", r["cv_mean_metrics"]["recall_sensitivity"]), value("f1", r["cv_mean_metrics"]["f1"]),
         value("balanced_accuracy", r["cv_mean_metrics"]["balanced_accuracy"]), value("roc_auc", r["cv_mean_metrics"]["roc_auc"]),
         value("recall_sensitivity", r["cv_std_metrics"]["recall_sensitivity"])]
        for label, r in [("Selected SMOTE SVM", selected), ("Selected weighted SVM comparator", weighted), ("Untuned weighted SVM comparator", original_weighted)]])
    limits = "\n".join("- "+s for s in LIMITATIONS)
    scope = (f"{data.report['total_rows']} real students/rows, {len(current['predictors'])} frozen-v5 scalar predictors; "
             f"{current['train']['rows']} training / {current['test']['rows']} holdout; seed 42; five saved training-group CV folds; student overlap zero.")
    rationale = ("# Selection rationale\n\nSVM + SMOTE is designated the selected thesis ML candidate by the user's explicit freeze request. "
                 "It is not claimed universally optimal. The primary rationale is stronger **training-only CV at-risk recall, F1 and balanced accuracy**, "
                 "rather than holdout accuracy. The bounded-tuning choices were locked before their holdout evaluations.\n\n"+comparator_table+
                 "\n\nThe principal non-resampling comparator remains **SVM + balanced class weights**. Both its selected and untuned forms remain visible. "
                 "The selected weighted comparator has higher CV AUC and lower recall SD, and avoids interpolated training samples. "
                 "Both selected strategies have the same recorded holdout confusion matrix "+json.dumps(selected["holdout_metrics"]["confusion_matrix"])+
                 ". Thus holdout results do not establish SMOTE superiority. The candidate's minority-class CV advantage is a research choice with interpolation and stability trade-offs. "
                 "Bounded tuning did not materially improve classification metrics over untuned SVM/SMOTE.\n\n"+limits+"\n")
    card = ("# Model card: genuine OOP temporal final candidate v1\n\n**Selected thesis ML candidate: RBF SVM + SMOTE, C=1, gamma=auto.** "
            "Research analysis artifact; not a claim of universal optimality or deployment validation.\n\n"+scope+
            "\n\n## Intended endpoint and population\n\nThe combined research-defined academic-risk endpoint concerns later posttest nonparticipation or below-70 performance "
            "in OOPRG_2A/2B, using cutoff 2026-10-15 17:59:59 UTC+08. Of 37 at-risk cases, 36 are verified nonparticipation and one is below-70 performance. "
            "It primarily reflects this combined endpoint, particularly later nonparticipation; it is not validated prediction of failing grades.\n\n"
            "## Fitted pipeline and inputs\n\n"+", ".join("`"+p+"`" for p in current["predictors"])+
            ".\n\nTraining-fold median imputation -> training-fold StandardScaler -> fit-only SMOTE -> SVC. "
            "Missingness remains distinct from legitimate zeros. SMOTE: k_neighbors=5, sampling_strategy=auto, random_state=42. "
            "SVC retains the recorded remaining defaults, with probability=False; AUC uses decision scores, not calibrated probabilities. "
            "Target mapping: not_at_risk=0, at_risk=1. Default SVC decision boundary is unchanged.\n\n"
            "The copied final artifact was already fitted on the 86 training students only; no full-cohort refit. "
            "Its SMOTE fit added "+str(selected["imbalance"]["added_training_rows"])+" interpolated points, yielding "+
            str(selected["imbalance"]["effective_training_rows_after_resampling"])+" effective training rows. These are not extra genuine students. "
            "SMOTE was applied separately within training folds; all validation/holdout rows remained genuine. No synthetic FPROG records were used.\n\n"
            "## Recorded performance\n\n"+metric_table+"\n\nConfusion matrix [[TN,FP],[FN,TP]]: "+
            json.dumps(selected["holdout_metrics"]["confusion_matrix"])+". No evaluation was rerun during packaging.\n\n"
            "## Comparator\n\nSVM + balanced class weights remains the principal non-resampling comparator.\n\n"+
            comparator_table+"\n\nSee selection-rationale.md for trade-offs.\n\n## Limitations\n\n"+limits+"\n")
    baseline_rows = [[name.replace("_", " "), *[value(k, a["holdout_metrics"][k]) for k in keys]] for name, a in manifests["baseline"]["algorithms"].items()]
    imbalance_rows = []
    for a in manifests["imbalance"]["algorithms"].values():
        if a["algorithm"] == "svm":
            imbalance_rows.append([a["strategy"], *[value(k, a["cv_mean_metrics"][k]) for k in ["recall_sensitivity", "f1", "balanced_accuracy"]],
                                   *[value(k, a["holdout_metrics"][k]) for k in ["recall_sensitivity", "specificity", "f1", "balanced_accuracy", "roc_auc"]]])
    tuning_rows = [[r["strategy"], r["parameters"]["C"], r["parameters"]["gamma"],
                    *[value(k, r["cv_mean_metrics"][k])+" +/- "+value(k, r["cv_std_metrics"][k]) for k in ["recall_sensitivity", "f1", "balanced_accuracy", "roc_auc"]]] for r in records.values()]
    thesis = ("# Thesis summary: selected genuine temporal ML candidate\n\n**Final candidate: SVM + SMOTE (RBF, C=1, gamma=auto).** "
              "Selected primarily for training-only CV minority-class recall, F1 and balanced accuracy. No universal-optimality claim.\n\n"+scope+
              "\n\n**Interpretation:** 36/37 at-risk labels are verified later nonparticipation; only one is below-70 performance. "
              "The endpoint is combined research-defined academic risk, especially later nonparticipation, not validated failing-grade prediction. "
              "There are five at-risk holdout cases; each changes recall by 20 percentage points.\n\n"
              "## 1. Six-model real-only baseline\n\nRecorded fixed-holdout metrics, positive class at_risk.\n\n"+
              table(["Model", *headings], baseline_rows)+
              "\n\n## 2. SVM imbalance-strategy comparison\n\nAll use the same ten predictors, seed, holdout and training folds.\n\n"+
              table(["Strategy", "CV recall", "CV F1", "CV BA", "Test recall", "Test specificity", "Test F1", "Test BA", "Test AUC"], imbalance_rows)+
              "\n\n## 3. Bounded SVM tuning (training CV only)\n\nMeans +/- population SD across five folds; not confidence intervals. "
              "Both strategy choices were locked before either holdout evaluation. No kernel/seed/threshold search.\n\n"+
              table(["Strategy", "C", "Gamma", "CV recall", "CV F1", "CV BA", "CV AUC"], tuning_rows)+
              "\n\nLocked choices: SMOTE C=1,gamma=auto; weighted comparator C=0.5,gamma=scale. Selection-policy similarity bands explain "
              "why the selected configuration need not have the largest numerical value in every CV column. Tuning offered no material classification gain.\n\n"
              "## 4. Final candidate performance\n\n"+metric_table+"\n\nConfusion matrix [[TN,FP],[FN,TP]]: "+
              json.dumps(selected["holdout_metrics"]["confusion_matrix"])+
              ". These are previously recorded results, not new evaluations.\n\n## Principal non-resampling comparator\n\n"+
              comparator_table+"\n\nBalanced weighting achieved the same holdout confusion matrix while avoiding interpolated observations. "
              "Its weaker CV minority metrics support retaining it as the main comparator rather than suppressing the alternative.\n\n"
              "## SMOTE disclosure and inference limits\n\nSMOTE was confined to training folds and the final 86-student training fit. "
              "CV validation and holdout observations stayed genuine. No synthetic FPROG records or synthetic holdout observations were used. "
              "Selection was based on training CV. The holdout had already been inspected in previous studies and is not independent confirmation.\n\n"+limits+"\n")
    reproduction = ("# Reproducibility and preservation\n\nThis package copies an existing trusted fitted artifact; no fit, prediction, "
                    "evaluation, threshold change or search occurs. final-model.joblib must hash exactly to the tuning source svm__smote.joblib. "
                    "split-indices.json is copied byte-for-byte. Recorded metrics and all CV fold details are preserved.\n\n"
                    "From ml/, package an independently verified copy into a **new** destination only:\n\n"
                    "```powershell\n.venv/Scripts/python.exe -m lmms_ml.final_candidate ../storage/app/risk-datasets/oop-temporal-labeled-v1.csv "
                    "--schema ../storage/app/risk-datasets/oop-temporal-labeled-v1.schema.json --provenance ../storage/app/risk-datasets/oop-temporal-labeled-v1.provenance.json "
                    "--baseline results/oop-temporal-baseline-v1 --imbalance results/oop-temporal-imbalance-v1 --tuning results/oop-temporal-svm-tuning-v1 "
                    "--output results/<new-package-name>\n```\n\n"
                    "Manifest records input/source hashes, source and packaging commits, Python/library versions, original parameters, fitted-model "
                    "hashes and exact split hash. manifest.sha256 independently checks manifest bytes; manifest artifact hashes check package files. "
                    "Packaging timestamp/worktree state can differ on a later copy, while copied model/split bytes and recorded metrics stay the same.\n\n"
                    "Use only the pinned trusted local environment and original hash-bound inputs. Joblib is pickle-based; never load untrusted models. "
                    "The original schema remains validation-only; explicit subsequent user authorizations for experiments and this candidate are "
                    "recorded separately, without rewriting old manifests. Files are immutable by convention, exclusive creation and hash verification, "
                    "not a claim of filesystem/WORM protection. Never overwrite or edit a published package; create a new version for any later change.\n\n"
                    "Tests: from ml/, .venv/Scripts/python.exe -m pytest -q. Software tests use fabricated temporary fixtures only. "
                    "No database connection is needed. No real observations are copied into this package; only metadata, pseudonymous-row split positions, "
                    "aggregate metrics and fitted artifacts. Group identifiers remain grouping-only and never enter X. Protect model access as research data.\n")
    return {"model-card.md": card, "selection-rationale.md": rationale, "thesis-summary.md": thesis,
            "reproducibility.md": reproduction, "limitations.txt": "\n\n".join(LIMITATIONS)+"\n"}


def package(dataset, schema, provenance, baseline, imbalance, tuning, output):
    if output.exists():
        raise FileExistsError("Candidate package already exists; no overwrite allowed.")
    data, manifests, choices, records = verify_candidate(dataset, schema, provenance, baseline, imbalance, tuning)
    current = manifests["tuning"]
    selected, comparator = current["algorithms"]["smote"], current["algorithms"]["class_weight"]
    inputs = [dataset, schema, provenance, schema.parent / json.loads(schema.read_text(encoding="utf-8"))["source_feature_filename"]]
    inputs += [p for folder in [baseline, imbalance, tuning] for p in folder.iterdir() if p.is_file()]
    bound = {p: sha256(p) for p in inputs}
    content = documents(data, manifests, records)
    output.mkdir(parents=True, exist_ok=False)
    try:
        for source, name in [(tuning / "svm__smote.joblib", "final-model.joblib"), (tuning / "split-indices.json", "split-indices.json")]:
            with (output / name).open("xb") as stream:
                stream.write(source.read_bytes())
        write_json(output / "metrics.json", selected)
        write_json(output / "comparator-metrics.json", comparator)
        write_json(output / "confusion-matrix.json", {"order": ["not_at_risk", "at_risk"], "axes": "actual rows, predicted columns",
                   "matrix": selected["holdout_metrics"]["confusion_matrix"]})
        write_json(output / "cv-summary.json", {"means": selected["cv_mean_metrics"], "population_sd": selected["cv_std_metrics"],
                   "folds": records[choices["strategies"]["smote"]["configuration_id"]]["cv"],
                   "selection": choices, "comparator_cv": records[choices["strategies"]["class_weight"]["configuration_id"]],
                   "untuned_weighted_comparator_cv": manifests["imbalance"]["algorithms"]["svm__class_weight"]["cv_mean_metrics"]})
        write_json(output / "feature-list.json", {"feature_version": "v5", "X": current["predictors"],
                   "excluded_all_missing": current["excluded_all_missing"], "missingness": current["missingness"],
                   "metadata_target_outcomes_not_X": data.report["metadata_never_x"], "excluded_predictors": data.report["excluded_predictors"],
                   "structured_topics_not_encoded": ["topic_quiz_performance_json", "topic_task_performance_json"]})
        for name, text in content.items():
            with (output / name).open("x", encoding="utf-8") as stream:
                stream.write(text)
        if (sha256(output / "final-model.joblib") != selected["model_sha256"] or
                any(sha256(p) != h for p, h in bound.items())):
            raise ValueError("Copied artifact or protected source changed during packaging.")
        manifest = {"status": "frozen_selected_thesis_ml_candidate", "candidate": "SVM + SMOTE", "parameters": selected["hyperparameters"],
                    "authorization": "Explicit user request: Freeze and Document Final ML Candidate, 2026-10-21",
                    "selection_basis": "Completed training-only CV minority recall/F1/balanced accuracy; not universal optimality",
                    "generated_at_utc": datetime.now(timezone.utc).isoformat(),
                    "source_git_commit": current["git_commit"], "packaging_git_commit": git_value("rev-parse", "HEAD"),
                    "git_worktree_dirty": bool(git_value("status", "--porcelain")), "packager_sha256": sha256(Path(__file__)),
                    "software": current["software"], "feature_version": "v5", "target_policy_version": current["target_policy_version"],
                    "feature_cutoffs": current["feature_cutoffs"], "dataset_sha256": current["dataset_sha256"],
                    "schema_sha256": sha256(schema), "provenance_sha256": sha256(provenance), "model_sha256": selected["model_sha256"],
                    "split_sha256": sha256(tuning / "split-indices.json"), "partition_index_sha256": current["partition_index_sha256"],
                    "seed": 42, "train": current["train"], "holdout": current["test"], "student_overlap": 0,
                    "predictors": current["predictors"], "preprocessing": selected["preprocessing"], "smote": selected["imbalance"],
                    "principal_comparator": {"name": "SVM + balanced class weights", "parameters": comparator["hyperparameters"],
                        "source_model_sha256": comparator["model_sha256"], "metrics_file": "comparator-metrics.json"},
                    "holdout_metrics": selected["holdout_metrics"], "cv_mean_metrics": selected["cv_mean_metrics"], "cv_population_sd": selected["cv_std_metrics"],
                    "training_performed_during_packaging": False, "evaluation_performed_during_packaging": False,
                    "database_access": "none", "synthetic_fprog_rows_used": 0, "synthetic_validation_holdout_rows": 0,
                    "source_inputs_unchanged": True, "immutability": "exclusive creation and SHA-256 inventory; not WORM storage",
                    "source_sha256": {str(p.relative_to(ROOT)) if p.is_relative_to(ROOT) else p.name: h for p, h in bound.items()},
                    "artifact_sha256": {p.name: sha256(p) for p in sorted(output.iterdir()) if p.is_file()}, "limitations": LIMITATIONS}
        write_json(output / "manifest.json", manifest)
        with (output / "manifest.sha256").open("x", encoding="ascii") as stream:
            stream.write(sha256(output / "manifest.json")+"  manifest.json\n")
    except Exception:
        write_json(output / "FAILED.json", {"status": "failed; partial package must not be used"})
        raise
    return manifest


def main(argv=None):
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("dataset", type=Path)
    for name in ["schema", "provenance", "baseline", "imbalance", "tuning", "output"]:
        parser.add_argument("--"+name, type=Path, required=True)
    a = parser.parse_args(argv)
    result = package(*[getattr(a, name).resolve() for name in ["dataset", "schema", "provenance", "baseline", "imbalance", "tuning", "output"]])
    print(json.dumps({"status": result["status"], "candidate": result["candidate"], "model_sha256": result["model_sha256"],
                      "training_performed": False, "evaluation_performed": False, "output": str(a.output)}, indent=2))
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
