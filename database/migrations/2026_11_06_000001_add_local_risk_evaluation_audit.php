<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // MariaDB DDL is not transactional: safely resume if context columns were
        // added before a later CREATE TABLE failed. Existing rows remain untouched.
        if (! Schema::hasColumn('student_risk_predictions', 'feature_cutoff_at')) {
            Schema::table('student_risk_predictions', fn (Blueprint $table) => $table->timestamp('feature_cutoff_at')->nullable());
        }
        if (! Schema::hasColumn('student_risk_predictions', 'evidence_policy_version')) {
            Schema::table('student_risk_predictions', fn (Blueprint $table) => $table->string('evidence_policy_version', 64)->nullable());
        }
        Schema::create('student_risk_prediction_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_risk_prediction_id');
            $table->foreign('student_risk_prediction_id', 'local_risk_revision_prediction_fk')
                ->references('id')->on('student_risk_predictions')->cascadeOnDelete();
            $table->string('risk_status', 32);
            $table->string('model_version', 64);
            $table->dateTime('evaluated_at');
            $table->string('evaluation_source', 32)->nullable();
            $table->dateTime('feature_cutoff_at')->nullable();
            $table->string('evidence_policy_version', 64)->nullable();
            $table->dateTime('original_created_at')->nullable();
            $table->dateTime('original_updated_at')->nullable();
            $table->dateTime('superseded_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_risk_prediction_revisions');
        Schema::table('student_risk_predictions', function (Blueprint $table) {
            $table->dropColumn(['feature_cutoff_at', 'evidence_policy_version']);
        });
    }
};
