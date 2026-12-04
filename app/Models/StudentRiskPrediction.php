<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Current local monitoring state, separate from research snapshots and ground truth. */
class StudentRiskPrediction extends Model
{
    protected $fillable = ['user_id', 'lab_session_id', 'risk_status', 'model_version', 'evaluated_at', 'evaluation_source'];

    protected $casts = ['evaluated_at' => 'datetime', 'feature_cutoff_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function labSession(): BelongsTo
    {
        return $this->belongsTo(LabSession::class);
    }
}
