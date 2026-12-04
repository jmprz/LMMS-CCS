<?php
namespace App\Services;

use App\Http\Controllers\{QuizController, Student\LearningRoadmapController};
use App\Models\{LearningRecommendation, Quiz, QuizAttempt, ResearchExperiment, User, RecommendationEngagement};
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\{Auth, DB};
use RuntimeException;

/** Deterministic software scenarios only. Uses the existing submit/roadmap lifecycle. */
class DockerPhaseTwoSimulation
{
    public const PROFILES = [
        ['pre' => [2,7,7,7,7], 'post' => [8,8,8,8,8]],
        ['pre' => [7,2,7,7,7], 'post' => [6,6,6,6,6]],
        ['pre' => [6,7,7,7,7], 'post' => [6,7,7,7,7]],
        ['pre' => [7,7,7,7,7], 'post' => [8,8,8,8,8]],
        ['pre' => [8,7,7,7,7], 'post' => [7,7,7,7,7]],
        ['pre' => [9,9,9,9,9], 'post' => [9,9,9,9,9]],
        ['pre' => [0,0,0,0,0], 'post' => [2,2,2,2,2], 'unanswered' => 10],
        ['pre' => null, 'post' => [7,7,7,7,7]],
        ['pre' => [7,7,7,7,2], 'post' => null],
        ['pre' => [8,8,8,8,8], 'post' => [6,6,6,6,6]],
    ];

    public function validateConfiguration(array $input): void
    {
        $ranges = $input['topic_ranges'] ?? DockerExamImporter::TOPIC_RANGES;
        if ($ranges !== DockerExamImporter::TOPIC_RANGES) throw new RuntimeException('Docker topic ranges/names must match the approved five ranges exactly.');
        $n = $input['students_per_group'] ?? 10;
        if ((is_array($n) && array_keys($n) !== ['experimental','control']) || (!is_int($n) && !is_array($n)) || array_filter(is_array($n) ? $n : [$n], fn($count)=>!is_int($count)||$count<2||$count>100) || (isset($input['seed']) && ! is_int($input['seed']))) throw new RuntimeException('Use 2–100 simulated students per group and an integer seed.');
        $profiles = $input['profiles'] ?? self::PROFILES;
        if (! is_array($profiles) || ! count($profiles)) throw new RuntimeException('At least one explicit profile required.');
        foreach ($profiles as $profile) {
            foreach (['pre', 'post'] as $phase) {
                if (! array_key_exists($phase, $profile)) throw new RuntimeException('Profile needs pre/post, nullable for missing assessment.');
                if ($profile[$phase] !== null && (! is_array($profile[$phase]) || count($profile[$phase]) !== 5 || array_filter($profile[$phase], fn ($n) => ! is_int($n) || $n < 0 || $n > 10))) throw new RuntimeException('Five integer correct-item counts (0–10) per assessment required.');
            }
            if (! in_array($profile['engagement'] ?? 'full', ['full','partial','none'], true)) throw new RuntimeException('Engagement must be full, partial or none.');
            $unanswered = $profile['unanswered'] ?? 0;
            if (! is_int($unanswered) || $unanswered < 0 || $unanswered > 50 || ($profile['pre'] !== null && $unanswered > 50 - array_sum($profile['pre']))) throw new RuntimeException('Unanswered count must fit incorrect pretest items.');
        }
        foreach ($input['resources'] ?? [] as $r) if (! in_array($r['topic'] ?? '', array_values($ranges), true)) throw new RuntimeException('Every resource needs an explicit approved Docker topic.');
        $threshold = $input['topic_threshold'] ?? 70;
        if (! is_numeric($threshold) || $threshold < 0 || $threshold > 100) throw new RuntimeException('Topic threshold must be 0–100.');
        if (! app()->environment('testing') && strlen((string) config('research_simulation.password')) < 12) throw new RuntimeException('Set a local simulation-only password of at least 12 characters for dedicated browser accounts.');
    }

    public function run(array $p, callable $verify, callable $ownership): array
    {
        app(DockerExperimentSimulation::class)->assertEnvironment(); $verify($p);
        $clock = Carbon::getTestNow(); $auth = Auth::user();
        try {
            return DB::transaction(function () use ($p, $verify, $ownership) {
                $run = DB::table(DockerExperimentSimulation::TABLE)->where('run_id', $p['run_id'])->lockForUpdate()->first();
                if ($run->state !== 'prepared') throw new RuntimeException('Only prepared simulation runs may execute.');
                $verify($p);
                $cfg = $p['configuration']; $profiles = $cfg['profiles'] ?: self::PROFILES;
                ResearchExperiment::findOrFail($p['ids']['experiment'])->update(['status' => 'active']);
                $cases = [];
                foreach ($p['ids']['students'] as $group => $students) foreach ($students as $index => $userId) {
                    $student = User::findOrFail($userId); Auth::setUser($student);
                    $profile = $profiles[((int) $index) % count($profiles)]; $attempts = [];
                    foreach (['pretest' => 'pre', 'posttest' => 'post'] as $phase => $key) {
                        Carbon::setTestNow(Carbon::parse($cfg[$phase.'_opens_at'])->addMinutes(2));
                        $attempts[$phase] = ($profile[$key] === null || !isset($p['ids']['quizzes'][$group][$phase])) ? null : $this->submit($p['ids']['quizzes'][$group][$phase], $student, $profile[$key], $phase === 'pretest' ? ($profile['unanswered'] ?? 0) : 0, $cfg['seed']);
                        if ($phase === 'pretest') {
                            $recs = LearningRecommendation::where('user_id', $userId)->where('research_experiment_id', $p['ids']['experiment'])->get();
                            $eligible = $group === 'experimental' && $attempts[$phase] && round(100 * $attempts[$phase]->score / $attempts[$phase]->total_points, 2) < $cfg['recommendation_threshold'];
                            if (! $eligible && $recs->isNotEmpty()) throw new RuntimeException('Group/threshold isolation failed.');
                            foreach ($recs as $r) {
                                $topicScore = DB::table('quiz_topic_results')->where('quiz_attempt_id', $attempts[$phase]->id)->where('learning_topic_id', $r->learning_topic_id)->sole();
                                if (! $topicScore->weak) throw new RuntimeException('A non-weak topic received an intervention.');
                            }
                            $view = app(LearningRoadmapController::class)->index($this->request($student));
                            if ($view->getData()['recommendations']->count() !== $recs->count()) throw new RuntimeException('Roadmap recommendation mismatch.');
                            $view->render();
                            foreach (($profile['engagement'] ?? 'full') === 'none' ? collect() : (($profile['engagement'] ?? 'full') === 'partial' ? $recs->take(1) : $recs) as $r) $this->engage($student, $r, ($profile['engagement'] ?? 'full') === 'partial' ? 10 : 30);
                        }
                    }
                    // Separate after-completion exposure; not credited to pre/post intervention.
                    if (($profile['engagement'] ?? 'full') === 'full') foreach (LearningRecommendation::where('user_id', $userId)->where('research_experiment_id', $p['ids']['experiment'])->get() as $r) $this->engage($student, $r, 15);
                    $cases[] = ['case' => $group.'-'.$index, 'data_origin' => 'simulation', 'group' => $group,
                        'engagement_scenario' => $profile['engagement'] ?? 'full', 'pre_score' => $attempts['pretest']?->score, 'post_score' => $attempts['posttest']?->score];
                }
                $analytics = app(ExperimentAnalyticsService::class)->build(ResearchExperiment::findOrFail($p['ids']['experiment']));
                $p['report'] = ['phase2' => true, 'run_id' => $p['run_id'], 'data_origin' => 'simulation',
                    'warning' => 'SIMULATION — NOT RESEARCH DATA; mixed gains, missing assessments and controlled time replay.',
                    'cases' => $cases, 'summary' => $analytics['group_summary'], 'matched_pairs' => array_sum(array_column($analytics['group_summary'], 'matched')),
                    'attempts' => count($analytics['assessment_scores_long']), 'item_rows' => count($analytics['item_responses']), 'topic_rows' => count($analytics['topic_scores'])];
                $p['ownership'] = $ownership($p);
                DB::table(DockerExperimentSimulation::TABLE)->where('run_id', $p['run_id'])->update(['state' => 'simulated', 'payload' => json_encode($p, JSON_THROW_ON_ERROR), 'updated_at' => now()]);
                return $p['report'];
            });
        } finally { Carbon::setTestNow($clock); if ($auth) Auth::setUser($auth); else Auth::forgetUser(); }
    }

    private function request(User $u, array $body = []): Request
    {
        $r = Request::create('/', 'POST', $body); $r->setUserResolver(fn () => $u); return $r;
    }

    private function submit(int $id, User $u, array $correctCounts, int $unanswered, int $seed): QuizAttempt
    {
        $quiz = Quiz::with('questions.options')->findOrFail($id);
        $answers = []; $incorrect = []; $expectedScore=0;
        if(count($correctCounts)!==$quiz->questions->groupBy(fn($q)=>$q->learning_topic_id??0)->count())throw new RuntimeException('Topic profile validation failed; no incomplete mapping can simulate.');
        foreach ($quiz->questions->sortBy('original_number')->groupBy(fn ($q) => $q->learning_topic_id ?? 0)->values() as $topicIndex => $questions) {
            $ordered = $questions->sortBy(fn ($q) => hash('sha256', $seed.':'.$q->research_item_key))->values();
            foreach ($ordered as $i => $q) {
                $right = $i < $correctCounts[$topicIndex];
                $answers[$q->id] = $right ? $q->options->where('is_correct',true)->pluck('option_text')->all() : [$q->options->firstWhere('is_correct',false)?->option_text ?? ''];
                if($right)$expectedScore+=(int)$q->points;
                if (! $right) $incorrect[] = $q->id;
            }
        }
        foreach (array_slice($incorrect, 0, $unanswered) as $questionId) unset($answers[$questionId]);
        $response = app(QuizController::class)->submit($this->request($u, ['answers' => $answers, 'start_time' => now()->subMinute()->toIso8601String()]), $id)->getData(true);
        if (! ($response['success'] ?? false) || ! empty($response['recommendation_warning'])) throw new RuntimeException('Real submission or topic processing failed; isolated run rolled back.');
        $a = QuizAttempt::where('user_id', $u->id)->where('quiz_id', $id)->sole();
        if ((float) $a->score !== (float) $expectedScore || $a->details()->count() !== $quiz->questions->count()
            || DB::table('quiz_topic_results')->where('quiz_attempt_id', $a->id)->count() !== ($quiz->questions->whereNotNull('learning_topic_id')->pluck('learning_topic_id')->unique()->count())) throw new RuntimeException('Scoring/topic response reconciliation failed.');
        $a->update(['is_simulated' => true]); return $a;
    }

    private function engage(User $u, LearningRecommendation $r, int $seconds): void
    {
        $controller = app(LearningRoadmapController::class);
        $start = $controller->engagementStart($this->request($u), $r)->getData(true);
        $e = RecommendationEngagement::findOrFail($start['engagement_id']);
        Carbon::setTestNow(now()->addSeconds($seconds));
        $controller->engagementHeartbeat($this->request($u, ['duration_seconds' => $seconds]), $e);
        $controller->engagementEnd($this->request($u, ['duration_seconds' => $seconds]), $e->fresh());
    }

    public function export(string $run): string
    {
        app(DockerExperimentSimulation::class)->assertEnvironment();
        $row = DB::table(DockerExperimentSimulation::TABLE)->where('run_id', $run)->first();
        if (! $row || $row->state !== 'simulated') throw new RuntimeException('Completed simulation required.');
        $p = json_decode($row->payload, true, 512, JSON_THROW_ON_ERROR);
        $service = app(ExperimentAnalyticsService::class); $data = $service->build(ResearchExperiment::findOrFail($p['ids']['experiment']));
        $files = $service->files($data); $directory = storage_path('app/simulation-reports/'.$run.'-statistics-v1');
        if (file_exists($directory) || ! mkdir($directory, 0700, true)) throw new RuntimeException('Report directory exists or cannot be created; never overwrite.');
        foreach ($files as $name => $contents) {
            $h = fopen($directory.'/'.$name, 'x'); if (! $h) throw new RuntimeException('Cannot create immutable simulation export.'); fwrite($h, $contents); fclose($h);
        }
        return 'storage/app/simulation-reports/'.$run.'-statistics-v1';
    }
}
