<?php

namespace App\Services;

use App\Models\LabSession;
use App\Models\LearningRecommendation;
use App\Models\QuizAttempt;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Read-only projection of existing topic support. Risk classification is never an input. */
class LearningSupportSummaryService
{
    public function __construct(private LearningRecommendationService $recommendations) {}

    public function summary(User $student, LabSession $class): array
    {
        abort_unless(app()->environment('local'), 404);
        // Same per-class active/experimental/consented access conditions as the
        // existing roadmap's individual-resource authorization. Never bypass control.
        $experiments = DB::table('research_groups as rg')
            ->join('research_participants as rp', 'rp.research_group_id', '=', 'rg.id')
            ->join('research_experiments as re', 're.id', '=', 'rg.research_experiment_id')
            ->where('rg.lab_session_id', $class->id)->where('rp.user_id', $student->id)
            ->where('rg.group_type', 'experimental')->where('rg.recommendations_enabled', true)
            ->where('rp.consent_status', 'consented')->where('re.status', 'active')
            ->pluck('re.id')->unique();
        if ($experiments->isEmpty()) {
            return $this->state('restricted', 'Learning Support Restricted', [], []);
        }

        $existing = LearningRecommendation::where('user_id', $student->id)->where('lab_session_id', $class->id)
            ->whereIn('research_experiment_id', $experiments)->where('recommended_at', '<=', now())
            ->with(['topic', 'libraryResource', 'professorMaterial', 'engagements'])->get();
        // Existing recommendations preserve their original topic evidence even if
        // quiz content was edited later. Do not reinterpret or update those records.
        $topics = $existing->filter(fn ($row) => $row->topic)
            ->mapWithKeys(fn ($row) => [$row->learning_topic_id => $row->topic->name])->all();
        $attempts = QuizAttempt::where('user_id', $student->id)->where('is_simulated', false)
            ->whereNotNull('score')->where('total_points', '>', 0)->where('score', '>=', 0)
            ->whereColumn('score', '<=', 'total_points')->where('created_at', '<=', now())
            ->whereHas('quiz', function ($query) use ($class, $experiments) {
                $query->where('subject_id', $class->id)->whereNotNull('learning_topic_id')
                    // Unrecorded historical topic provenance is not assumed. This
                    // prevents retroactive support from a newly tagged old quiz.
                    ->whereColumn('quizzes.updated_at', '<=', 'quiz_attempts.created_at')
                    ->whereExists(fn ($q) => $q->selectRaw('1')->from('research_assessments as ra')
                        ->whereColumn('ra.quiz_id', 'quizzes.id')->where('ra.assessment_type', 'pretest')
                        ->whereIn('ra.research_experiment_id', $experiments));
            })->with('quiz.labSession')->get();
        foreach ($attempts as $attempt) {
            $weak = $this->recommendations->weakTopicContext($attempt);
            if ($weak !== null && $attempt->quiz->learningTopic) {
                $topics[$attempt->quiz->learning_topic_id] = $attempt->quiz->learningTopic->name;
            }
        }
        if ($topics === []) {
            return $attempts->isEmpty()
                ? $this->state('insufficient_evidence', 'Insufficient Learning Evidence', [], [])
                : $this->state('no_weak_topic', 'No Weak Topic Identified', [], []);
        }

        $matching = [];
        $resourceCount = 0;
        foreach ($topics as $id => $name) {
            $materials = $this->recommendations->matchingMaterialIds($class, (int) $id)->all();
            $library = $this->recommendations->matchingLibraryResourceIds($class, (int) $id)->all();
            $matching[$id] = ['materials' => $materials, 'library' => $library];
            $resourceCount += count($materials) + count($library);
        }
        $available = [];
        foreach ($existing as $row) {
            $scope = $matching[$row->learning_topic_id] ?? ['materials' => [], 'library' => []];
            $resource = $row->learning_resource_id && in_array($row->learning_resource_id, $scope['library'])
                ? $row->libraryResource
                : ($row->material_id && in_array($row->material_id, $scope['materials']) ? $row->professorMaterial : null);
            if (! $resource) {
                continue;
            }
            $available[] = ['topic' => $topics[$row->learning_topic_id], 'title' => $resource->title,
                'status' => $row->status, 'opened' => $row->engagements->isNotEmpty(),
                'engagement_count' => $row->engagements->count()];
        }
        if ($available !== []) {
            return $this->state('resources_available', 'Resources Available', array_values($topics), $available);
        }
        // Do not retroactively create recommendations just because a resource was
        // approved later. Availability in the library is not a populated roadmap.
        return $resourceCount > 0
            ? $this->state('not_on_roadmap', 'Approved Resources Not Yet on Roadmap', array_values($topics), [])
            : $this->state('no_resources', 'No Approved Resources', array_values($topics), []);
    }

    private function state(string $key, string $label, array $topics, array $recommendations): array
    {
        return ['state' => $key, 'label' => $label, 'weak_topics' => $topics,
            'recommendations' => $recommendations, 'recommendation_count' => count($recommendations)];
    }
}
