<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Local operational monitoring only; never a research ground-truth source.
        Schema::create('student_risk_predictions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('lab_session_id')->constrained('lab_sessions')->cascadeOnDelete();
            $table->string('risk_status', 32);
            $table->string('model_version', 64);
            $table->timestamp('evaluated_at');
            $table->string('evaluation_source', 32)->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'lab_session_id', 'model_version'], 'student_risk_prediction_current');
            $table->index(['lab_session_id', 'model_version', 'risk_status'], 'student_risk_prediction_monitor');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_risk_predictions');
    }
};
