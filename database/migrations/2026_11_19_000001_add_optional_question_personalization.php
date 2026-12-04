<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('learning_topics', fn (Blueprint $t) => $t->string('subject_key')->nullable());
        Schema::table('questions', function (Blueprint $t) {
            $t->foreignId('learning_topic_id')->nullable()->constrained('learning_topics')->restrictOnDelete();
            $t->string('research_item_key', 64)->nullable(); $t->unsignedInteger('original_number')->nullable();
        });
        Schema::table('quiz_attempt_details', function (Blueprint $t) {
            $t->boolean('answered')->nullable();
            $t->unsignedBigInteger('learning_topic_id_snapshot')->nullable();
            $t->string('research_item_key_snapshot', 64)->nullable();
            $t->unsignedInteger('original_number_snapshot')->nullable();
        });
        Schema::table('research_experiments', fn (Blueprint $t) => $t->json('personalization_policy')->nullable());
        Schema::create('quiz_topic_results', function (Blueprint $t) {
            $t->id(); $t->foreignId('quiz_attempt_id')->constrained()->cascadeOnDelete();
            $t->unsignedBigInteger('learning_topic_id'); $t->decimal('score', 12, 4); $t->decimal('max_score', 12, 4);
            $t->decimal('percentage', 8, 4); $t->boolean('weak'); $t->string('policy_version', 48); $t->timestamp('recorded_at');
            $t->unique(['quiz_attempt_id', 'learning_topic_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quiz_topic_results');
        Schema::table('research_experiments', fn (Blueprint $t) => $t->dropColumn('personalization_policy'));
        Schema::table('quiz_attempt_details', fn (Blueprint $t) => $t->dropColumn(['answered', 'learning_topic_id_snapshot', 'research_item_key_snapshot', 'original_number_snapshot']));
        Schema::table('questions', function (Blueprint $t) { $t->dropForeign(['learning_topic_id']); $t->dropColumn(['learning_topic_id', 'research_item_key', 'original_number']); });
        Schema::table('learning_topics', fn (Blueprint $t) => $t->dropColumn('subject_key'));
    }
};
