<?php

// Local defense/demo only. The frozen research feature/target configurations are separate.
return [
    'local_inference' => env('RESEARCH_ML_LOCAL_INFERENCE', false),

    'python' => env(
        'RESEARCH_ML_PYTHON',
        base_path('ml/.venv/Scripts/python.exe')
    ),

    'model_path' => env(
        'RESEARCH_ML_MODEL_PATH',
        base_path('ml/results/oop-temporal-final-candidate-v1/final-model.joblib')
    ),

    'model_version' => env(
        'RESEARCH_ML_MODEL_VERSION',
        'oop-temporal-final-candidate-v1'
    ),

    'timeout' => 20,
];
