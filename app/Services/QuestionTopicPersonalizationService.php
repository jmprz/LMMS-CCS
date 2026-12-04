<?php

namespace App\Services;

use App\Models\{LabSession, LearningRecommendation, LearningTopic, QuizAttempt, ResearchAssessment, User};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/** New opt-in recommendation policy. Never an ML predictor or academic-risk label. */
class QuestionTopicPersonalizationService
{
    public const VERSION = 'question-topics-v1';

    public function applicable(QuizAttempt $attempt): bool
    {
        return ResearchAssessment::with('experiment')->where('quiz_id', $attempt->quiz_id)->get()
            ->contains(fn ($mapping) => ($mapping->experiment?->personalization_policy['version'] ?? null) === self::VERSION);
    }

    public function assertTopic(int $id, LabSession $class): void
    {
        $topic = LearningTopic::find($id);
        $adminOwned = $topic && User::whereKey($topic->created_by)->where('role', 'admin')->exists();
        $subject = strtoupper(Str::slug($class->subject_name, '_'));
        if (! $topic || (! $adminOwned && (int) $topic->created_by !== (int) $class->faculty_id)
            || $topic->subject_key !== $subject) {
            throw ValidationException::withMessages(['questions' => 'Question topic must belong to this professor/approved catalog and the same subject scope.']);
        }
    }

    public function editorTopics(LabSession $class)
    {
        return LearningTopic::where(function ($q) use ($class) {
            $q->where('created_by', $class->faculty_id)->orWhereIn('created_by', User::where('role', 'admin')->select('id'));
        })->where(function ($q) use ($class) {
            $q->where('subject_key', strtoupper(Str::slug($class->subject_name, '_')));
        })->orderBy('name')->get();
    }

    public function generate(QuizAttempt $attempt): int
    {
        return DB::transaction(function () use ($attempt) {
            $attempt->loadMissing('quiz.labSession');
            $maps = ResearchAssessment::with('experiment')->where('quiz_id', $attempt->quiz_id)->get()
                ->filter(fn ($r) => ($r->experiment?->personalization_policy['version'] ?? null) === self::VERSION);
            if ($maps->count() !== 1) throw new RuntimeException('Question-topic policy has ambiguous assessment mappings.');
            $mapping = $maps->first(); $experiment = $mapping->experiment;
            $member = DB::table('research_groups as rg')->join('research_participants as rp', 'rp.research_group_id', '=', 'rg.id')
                ->where('rg.research_experiment_id', $experiment->id)->where('rg.lab_session_id', $attempt->quiz->subject_id)
                ->where('rp.user_id', $attempt->user_id)->where('rp.consent_status', 'consented')
                ->whereNotNull('rp.consented_at')->where('rp.consented_at', '<=', $attempt->created_at)
                ->select('rg.*')->first();
            if (! $member || $experiment->status !== 'active') return 0;
            if ($attempt->is_simulated) app(DockerExperimentSimulation::class)->assertEnvironment();
            $questions = $attempt->quiz->questions()->get()->keyBy('id');
            $details = $attempt->details()->get();
            if ($questions->isEmpty() || $details->count() !== $questions->count() || $details->pluck('question_id')->unique()->count() !== $questions->count()) {
                throw new RuntimeException('Incomplete item-response evidence; no topic results or recommendations generated.');
            }
            $totals = [];
            foreach ($details as $detail) {
                $question = $questions->get($detail->question_id);
                $topicId = $detail->learning_topic_id_snapshot;
                if (! $question || ! $topicId || (int) $question->learning_topic_id !== (int) $topicId || $detail->answered === null
                    || $detail->points_possible <= 0 || $detail->points_earned < 0 || $detail->points_earned > $detail->points_possible) {
                    throw new RuntimeException('Incomplete or invalid question-topic mappings/responses; no misleading topic results generated.');
                }
                $this->assertTopic((int) $topicId, $attempt->quiz->labSession);
                $totals[$topicId] ??= ['score' => 0, 'max_score' => 0];
                $totals[$topicId]['score'] += $detail->points_earned; $totals[$topicId]['max_score'] += $detail->points_possible;
            }
            if (abs(array_sum(array_column($totals, 'score')) - $attempt->score) > .00001 || abs(array_sum(array_column($totals, 'max_score')) - $attempt->total_points) > .00001) {
                throw new RuntimeException('Topic totals do not reconcile with recorded assessment.');
            }
            foreach ($totals as $topicId => $t) {
                $pct = 100 * $t['score'] / $t['max_score'];
                DB::table('quiz_topic_results')->insertOrIgnore(['quiz_attempt_id' => $attempt->id, 'learning_topic_id' => $topicId,
                    ...$t, 'percentage' => $pct, 'weak' => $pct < $experiment->personalization_policy['topic_threshold'],
                    'policy_version' => self::VERSION, 'recorded_at' => now()]);
            }
            if ($mapping->assessment_type !== 'pretest' || $member->group_type !== 'experimental' || ! $member->recommendations_enabled
                || $attempt->total_points <= 0 || round(100 * $attempt->score / $attempt->total_points, 2) >= (float) $experiment->weak_topic_threshold
                || ($experiment->intervention_starts_at && now()->lt($experiment->intervention_starts_at))
                || ($experiment->intervention_ends_at && now()->gt($experiment->intervention_ends_at))) return 0;
            $created = 0; $matcher = app(LearningRecommendationService::class);
            foreach (DB::table('quiz_topic_results')->where('quiz_attempt_id', $attempt->id)->where('weak', true)->get() as $result) {
                foreach (['material_id' => $matcher->matchingMaterialIds($attempt->quiz->labSession, $result->learning_topic_id),
                    'learning_resource_id' => $matcher->matchingLibraryResourceIds($attempt->quiz->labSession, $result->learning_topic_id)] as $kind => $ids) {
                    foreach ($ids as $resourceId) {
                        $recommendation = LearningRecommendation::firstOrCreate(['user_id' => $attempt->user_id, 'quiz_attempt_id' => $attempt->id,
                            'learning_topic_id' => $result->learning_topic_id, $kind => $resourceId],
                            ['lab_session_id' => $attempt->quiz->subject_id, 'research_experiment_id' => $experiment->id,
                                'trigger_quiz_percentage' => 100 * $attempt->score / $attempt->total_points, 'status' => 'recommended', 'recommended_at' => now()]);
                        $created += (int) $recommendation->wasRecentlyCreated;
                    }
                }
            }
            return $created;
        });
    }
}
