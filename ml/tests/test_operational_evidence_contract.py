"""Cross-language operational gate checks; no model loading, fitting or predictions."""
import json
import shutil
import subprocess

import pytest

from lmms_ml import inference


def test_laravel_gate_is_stricter_without_changing_python_contract():
    php = shutil.which("php")
    if php is None:
        pytest.skip("PHP required for the Laravel/Python boundary check")
    empty = dict.fromkeys(inference.FEATURES, 0)
    empty.update(dict.fromkeys(["quiz_avg", "task_avg", "submission_rate", "reading_avg_seconds"]))
    vectors = [empty, {**empty, "submission_rate": 0}]
    vectors += [{**empty, name: value} for name, value in [
        ("quiz_avg", 0), ("task_avg", 0), ("reading_avg_seconds", 0),
        ("quiz_attempt_count", 1), ("submission_rate", 100), ("late_submission_count", 1),
        ("materials_accessed", 1), ("material_session_count", 1),
        ("reading_total_seconds", 1), ("activity_count", 1),
    ]]
    script = """require 'vendor/autoload.php';
    $rows=json_decode(stream_get_contents(STDIN),true,512,JSON_THROW_ON_ERROR);
    echo json_encode(array_map(fn($x)=>App\\Services\\OperationalRiskEvidence::qualifies($x),$rows));"""
    result = subprocess.run([php, "-r", script], cwd=inference.ROOT,
                            input=json.dumps(vectors), capture_output=True, text=True, check=True)
    accepted = json.loads(result.stdout)
    assert accepted == [False, False] + [True] * 10
    for values, qualifies in zip(vectors, accepted):
        validated = inference.validate({"model_version": inference.VERSION, "predictors": values})
        assert validated == values
        if qualifies:
            assert inference.has_evidence(validated)
    # Deliberate compatibility exception: Python retains its historical demo gate;
    # operational abstention now happens before Laravel starts the Python process.
    assert inference.has_evidence(vectors[1])
