<?php

namespace App\Services;

use App\Models\{QuizAttempt, ResearchExperiment, User};
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\{DB, Schema};

/** Read-only, portable analytics. No keys, response text, imputation or inferential tests. */
class ExperimentAnalyticsService
{
    public function authorize(User $user, ResearchExperiment $experiment): void
    {
        abort_unless($user->role === 'admin' || ($user->role === 'professor'
            && $experiment->groups()->exists()
            && ! $experiment->groups()->whereDoesntHave('labSession')->exists()
            && ! $experiment->groups()->whereHas('labSession', fn ($q) => $q->where('faculty_id', '!=', $user->id))->exists()), 403);
    }

    private function key(string $kind, $value): string
    {
        if (! config('app.key')) throw new \RuntimeException('Application key required for stable pseudonyms.');
        return $kind.'-'.substr(hash_hmac('sha256', $kind.':'.$value, config('app.key')), 0, 24);
    }

    public static function stats(array $values): array
    {
        $values = array_values(array_filter($values, fn ($v) => $v !== null)); sort($values); $n = count($values);
        $mean = $n ? array_sum($values) / $n : null;
        return ['n' => $n, 'mean' => $mean, 'sd' => $n > 1 ? sqrt(array_sum(array_map(fn ($v) => ($v - $mean) ** 2, $values)) / ($n - 1)) : null,
            'median' => $n ? ($values[(int) floor(($n - 1) / 2)] + $values[(int) floor($n / 2)]) / 2 : null,
            'min' => $n ? min($values) : null, 'max' => $n ? max($values) : null];
    }

    public function build(ResearchExperiment $experiment): array
    {
        $simulation = config('research_simulation.enabled') === true;
        if ($simulation) app(DockerExperimentSimulation::class)->assertEnvironment();
        $experiment->load(['groups.labSession', 'groups.participants', 'assessments.quiz']);
        $quizIds = $experiment->assessments->pluck('quiz_id');
        $attempts = QuizAttempt::with('details')->whereIn('quiz_id', $quizIds)
            ->where('is_simulated', $simulation)->orderByDesc('created_at')->orderByDesc('id')->get();
        $recs = DB::table('learning_recommendations')->where('research_experiment_id', $experiment->id)->get();
        $engagements = DB::table('recommendation_engagements')->whereIn('learning_recommendation_id', $recs->pluck('id'))->get();
        $topics = DB::table('learning_topics')->pluck('name', 'id');
        $topicResults = Schema::hasTable('quiz_topic_results') ? DB::table('quiz_topic_results')->whereIn('quiz_attempt_id', $attempts->pluck('id'))->get()->groupBy('quiz_attempt_id') : collect();
        $rows = []; $long = []; $items = []; $topicRows = []; $exposures = []; $warnings = [];
        foreach ($experiment->groups as $group) foreach ($group->participants as $participant) {
            $pid = $this->key('p', $participant->user_id); $class = $this->key('class', $group->lab_session_id);
            $row = ['participant_id' => $pid, 'experiment_id' => $experiment->id, 'class_id' => $class,
                'assigned_group' => $group->group_type, 'consent_status' => $participant->consent_status,
                'data_origin' => $simulation ? 'simulation' : 'real'];
            $selected = []; $postOpens = null;
            foreach (['pretest', 'posttest'] as $phase) {
                $maps = $experiment->assessments->filter(fn ($m) => $m->assessment_type === $phase && (int) $m->quiz?->subject_id === (int) $group->lab_session_id);
                $map = $maps->count() === 1 ? $maps->first() : null;
                if (! $map) $warnings[] = $class.': '.$phase.' mapping missing/ambiguous; assessment excluded.';
                if ($phase === 'posttest') $postOpens = $map?->quiz?->published_at;
                $attempt = $map && $participant->consent_status === 'consented' && $participant->consented_at
                    ? $attempts->first(fn ($a) => $a->user_id === $participant->user_id && $a->quiz_id === $map->quiz_id
                        && $a->created_at->gte($participant->consented_at)
                        && (! $map->quiz->published_at || $a->created_at->gte($map->quiz->published_at))
                        && (! $map->quiz->expires_at || $a->created_at->lte($map->quiz->expires_at))
                        && $a->total_points > 0 && $a->score >= 0 && $a->score <= $a->total_points) : null;
                $selected[$phase] = $attempt;
                $pct = $attempt ? 100 * $attempt->score / $attempt->total_points : null;
                $row[$phase.'_score'] = $attempt ? (float) $attempt->score : null;
                $row[$phase.'_maximum'] = $attempt ? (float) $attempt->total_points : null;
                $row[$phase.'_percentage'] = $pct;
                $row[$phase.'_completed_at'] = $attempt?->created_at?->toIso8601String();
                $row[$phase.'_status'] = $attempt ? 'completed' : ($participant->consent_status !== 'consented' ? 'not_consented' : 'missing_or_invalid');
                if (! $attempt) continue;
                $long[] = ['participant_id' => $pid, 'class_id' => $class, 'assigned_group' => $group->group_type, 'phase' => $phase,
                    'score' => (float) $attempt->score, 'maximum' => (float) $attempt->total_points, 'percentage' => $pct,
                    'completed_at' => $row[$phase.'_completed_at'], 'data_origin' => $row['data_origin']];
                foreach ($attempt->details as $detail) $items[] = ['participant_id' => $pid, 'phase' => $phase,
                    'question_key' => $detail->research_item_key_snapshot ?? $this->key('legacy-item', $detail->question_id),
                    'original_number' => $detail->original_number_snapshot, 'topic' => $topics[$detail->learning_topic_id_snapshot] ?? null,
                    'answered' => $detail->answered === null ? 'unknown' : ($detail->answered ? 'answered' : 'unanswered'),
                    'correct' => $detail->is_correct === null ? null : (int) $detail->is_correct, 'points_earned' => $detail->points_earned === null ? null : (float) $detail->points_earned,
                    'maximum_points' => $detail->points_possible === null ? null : (float) $detail->points_possible, 'data_origin' => $row['data_origin']];
                foreach ($topicResults->get($attempt->id, collect()) as $t) $topicRows[] = ['participant_id' => $pid, 'assigned_group' => $group->group_type,
                    'phase' => $phase, 'topic' => $topics[$t->learning_topic_id] ?? 'Unavailable topic', 'score' => (float) $t->score,
                    'maximum' => (float) $t->max_score, 'percentage' => (float) $t->percentage, 'weak' => (int) $t->weak, 'policy_version' => $t->policy_version];
            }
            $chronology = ! $selected['pretest'] || ! $selected['posttest'] || $selected['posttest']->created_at->gt($selected['pretest']->created_at);
            if (! $chronology) $warnings[] = $class.': pre/post chronology conflict; no paired gain calculated.';
            $row['chronology_verified'] = (int) ($selected['pretest'] && $selected['posttest'] && $chronology);
            $row['matched_pair'] = (int) ($selected['pretest'] && $selected['posttest'] && $chronology);
            $row['raw_score_gain'] = $row['matched_pair'] ? $row['posttest_score'] - $row['pretest_score'] : null;
            $row['percentage_point_gain'] = $row['matched_pair'] ? $row['posttest_percentage'] - $row['pretest_percentage'] : null;
            $row['score_based_eligible'] = $row['pretest_percentage'] === null ? null : (int) (round($row['pretest_percentage'], 2) < (float) $experiment->weak_topic_threshold);
            $preTime = $selected['pretest']?->created_at;
            $inWindow = $preTime && (! $experiment->intervention_starts_at || $preTime->gte($experiment->intervention_starts_at)) && (! $experiment->intervention_ends_at || $preTime->lte($experiment->intervention_ends_at));
            $row['intervention_eligible'] = (int) ($inWindow && $row['score_based_eligible'] && $group->group_type === 'experimental' && $group->recommendations_enabled && $participant->consent_status === 'consented');
            $own = $participant->consent_status === 'consented' ? $recs->where('user_id', $participant->user_id)->where('lab_session_id', $group->lab_session_id) : collect();
            $ownEngagements = $engagements->whereIn('learning_recommendation_id', $own->pluck('id'))->where('user_id', $participant->user_id);
            $row['recommendations_generated'] = $own->count();
            $row['roadmap_displayed'] = (int) $own->whereNotNull('displayed_at')->isNotEmpty();
            $row['engagement_session_count'] = $ownEngagements->count();
            $row['resources_accessed'] = $ownEngagements->pluck('learning_recommendation_id')->unique()->count();
            $row['unclosed_engagement_sessions'] = $ownEngagements->whereNull('closed_at')->count();
            $row['unmeasured_engagement_sessions'] = $ownEngagements->whereNull('duration_seconds')->count();
            $row['recorded_review_seconds'] = $ownEngagements->sum('duration_seconds');
            foreach (['before_posttest_open', 'before_individual_posttest_completion', 'after_individual_posttest_completion'] as $window) $row[$window.'_seconds'] = 0;
            $row['unallocated_engagement_sessions'] = 0;
            foreach ($own as $rec) if (! $ownEngagements->contains('learning_recommendation_id', $rec->id)) {
                $exposures[] = ['participant_id' => $pid, 'recommendation_key' => $this->key('rec', $rec->id),
                    'topic' => $topics[$rec->learning_topic_id] ?? null, 'generated_at' => $rec->recommended_at,
                    'displayed_at' => $rec->displayed_at, 'opened_at' => null, 'closed_at' => null, 'recorded_seconds' => null,
                    'before_posttest_open' => null, 'before_individual_posttest_completion' => null, 'after_individual_posttest_completion' => null];
            }
            foreach ($ownEngagements as $e) {
                $rec = $own->firstWhere('id', $e->learning_recommendation_id);
                $open = Carbon::parse($e->opened_at); $closed = $e->closed_at ? Carbon::parse($e->closed_at) : null;
                $postDone = $selected['posttest']?->created_at;
                $preDone = $selected['pretest']?->created_at;
                $valid = $e->duration_seconds !== null && $closed && $closed->gte($open) && $preDone && $open->gte($preDone);
                $beforeOpen = $valid && $postOpens && $closed->lte(Carbon::parse($postOpens));
                $beforeDone = $valid && $postDone && $closed->lte($postDone);
                $afterDone = $valid && $postDone && $open->gte($postDone);
                foreach (['before_posttest_open' => $beforeOpen, 'before_individual_posttest_completion' => $beforeDone, 'after_individual_posttest_completion' => $afterDone] as $window => $yes) if ($yes) $row[$window.'_seconds'] += $e->duration_seconds;
                if (! $valid || (! $beforeOpen && ! $beforeDone && ! $afterDone)) $row['unallocated_engagement_sessions']++;
                $exposures[] = ['participant_id' => $pid, 'recommendation_key' => $this->key('rec', $rec->id),
                    'topic' => $topics[$rec->learning_topic_id] ?? null, 'generated_at' => $rec->recommended_at,
                    'displayed_at' => $rec->displayed_at, 'opened_at' => $e->opened_at, 'closed_at' => $e->closed_at,
                    'recorded_seconds' => $e->duration_seconds, 'before_posttest_open' => (int) $beforeOpen,
                    'before_individual_posttest_completion' => (int) $beforeDone, 'after_individual_posttest_completion' => (int) $afterDone];
            }
            $rows[] = $row;
        }
        $simulationProvenance = null;
        if ($simulation) foreach (DB::table(DockerExperimentSimulation::TABLE)->where('run_id','!=','__environment__')->get(['run_id','payload']) as $run) {
            $payload = json_decode($run->payload, true, 512, JSON_THROW_ON_ERROR);
            if (($payload['ids']['experiment'] ?? null) == $experiment->id) $simulationProvenance = ['run_id'=>$run->run_id,
                'exam_source_sha256'=>$payload['exam']['source_sha256'], 'exam_content_sha256'=>$payload['exam']['content_sha256'],
                'seed'=>$payload['configuration']['seed'] ?? null, 'configuration_sha256'=>hash('sha256',json_encode($payload['configuration'],JSON_THROW_ON_ERROR))];
        }
        $summary = [];
        foreach (['experimental', 'control'] as $g) {
            $assigned = collect($rows)->where('assigned_group', $g); $consented = $assigned->where('consent_status', 'consented'); $matched = $consented->where('matched_pair', 1);
            $s = ['assigned_group' => $g, 'assigned' => $assigned->count(), 'consented' => $consented->count(), 'matched' => $matched->count(),
                'pretest_completed' => $consented->whereNotNull('pretest_score')->count(), 'posttest_completed' => $consented->whereNotNull('posttest_score')->count(),
                'missing_pretest' => $consented->whereNull('pretest_score')->count(), 'missing_posttest' => $consented->whereNull('posttest_score')->count(),
                'score_eligible' => $consented->sum('score_based_eligible'), 'intervention_eligible' => $consented->sum('intervention_eligible'),
                'recommended_participants' => $consented->where('recommendations_generated', '>', 0)->count(), 'engaged_participants' => $consented->where('resources_accessed', '>', 0)->count(),
                'improved' => $matched->where('percentage_point_gain', '>', 0)->count(), 'unchanged' => $matched->where('percentage_point_gain', 0)->count(), 'decreased' => $matched->where('percentage_point_gain', '<', 0)->count()];
            foreach (['pretest', 'posttest'] as $phase) foreach (['matched' => $matched, 'all_available' => $consented] as $scope => $set) foreach (self::stats($set->pluck($phase.'_percentage')->all()) as $stat => $value) $s[$scope.'_'.$phase.'_'.$stat] = $value;
            foreach (self::stats($matched->pluck('percentage_point_gain')->all()) as $stat => $value) $s['matched_gain_'.$stat] = $value;
            $summary[] = $s;
        }
        return ['participant_scores' => $rows, 'assessment_scores_long' => $long, 'item_responses' => $items, 'topic_scores' => $topicRows,
            'recommendation_engagement' => $exposures, 'group_summary' => $summary,
            'participation_status' => array_map(fn ($r) => array_intersect_key($r, array_flip(['participant_id', 'class_id', 'assigned_group', 'consent_status', 'pretest_status', 'posttest_status', 'matched_pair', 'data_origin'])), $rows),
            'metadata' => ['schema' => 'experiment-statistics-v1', 'experiment_id' => $experiment->id, 'generated_at' => now()->toIso8601String(), 'timezone' => config('app.timezone'),
                'simulation_provenance' => $simulationProvenance, 'data_origin' => $simulation ? 'simulation' : 'real', 'recommendation_threshold' => $experiment->weak_topic_threshold,
                'personalization_policy' => $experiment->personalization_policy, 'topic_breakdown_unavailable_attempts' => $attempts->filter(fn($a)=>! $topicResults->has($a->id))->count(), 'warnings' => array_values(array_unique($warnings)),
                'attempt_selection' => 'Latest valid consented attempt within mapped quiz availability; ambiguous mappings excluded.',
                'statistics' => 'Descriptive only; sample SD (n-1), matched and all-available denominators separate. No inferential tests.',
                'limitations' => ['Missing assessments are not zero.', 'Legacy answered/item pairing may be unknown.', 'Exposure windows overlap; never sum windows. Boundary-crossing sessions are not proportionally allocated.', 'Duration is recorded tracker time, not comprehension.', 'Source applicability/exemptions require documented review; absence is not a failing score.']]];
    }

    public function files(array $data): array
    {
        $files = []; $dictionary = [];
        $emptyHeaders = ['participant_scores' => ['participant_id', 'assigned_group', 'pretest_score', 'posttest_score'], 'assessment_scores_long' => ['participant_id', 'phase', 'score', 'maximum', 'percentage'],
            'item_responses' => ['participant_id', 'phase', 'question_key', 'answered', 'correct', 'points_earned', 'maximum_points'], 'topic_scores' => ['participant_id', 'phase', 'topic', 'score', 'maximum', 'percentage'],
            'recommendation_engagement' => ['participant_id', 'recommendation_key', 'opened_at', 'closed_at', 'recorded_seconds'], 'group_summary' => ['assigned_group', 'assigned', 'consented', 'matched'], 'participation_status' => ['participant_id', 'consent_status', 'pretest_status', 'posttest_status']];
        foreach ($emptyHeaders as $name => $headers) {
            $rows = $data[$name]; $headers = $rows ? array_keys($rows[0]) : $headers;
            $handle = fopen('php://temp', 'r+'); fputcsv($handle, $headers);
            foreach ($rows as $row) fputcsv($handle, array_map(function ($h) use ($row) {
                $value = $row[$h] ?? null;
                return is_string($value) && preg_match('/^[=+@\t\r]/', $value) ? "'".$value : $value;
            }, $headers));
            rewind($handle); $files[$name.'.csv'] = stream_get_contents($handle); fclose($handle);
            foreach ($headers as $field) $dictionary[] = ['file' => $name.'.csv', 'field' => $field,
                'definition' => $this->definition($field), 'missing' => 'Empty cell = unavailable/not applicable; zero retained', 'role' => 'Statistical description only; not ML predictors/labels'];
        }
        $h = fopen('php://temp', 'r+'); fputcsv($h, array_keys($dictionary[0])); foreach ($dictionary as $r) fputcsv($h, $r); rewind($h); $files['data_dictionary.csv'] = stream_get_contents($h); fclose($h);
        $metadata = $data['metadata'];
        $metadata['source_code_sha256'] = [];
        foreach (['app/Services/ExperimentAnalyticsService.php','app/Services/QuestionTopicPersonalizationService.php','app/Services/DockerPhaseTwoSimulation.php','database/migrations/2026_11_19_000001_add_optional_question_personalization.php'] as $source) $metadata['source_code_sha256'][$source] = hash_file('sha256',base_path($source)); $metadata['files_sha256'] = array_map(fn ($v) => hash('sha256', $v), $files);
        $files['metadata.json'] = json_encode($metadata, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
        return $files;
    }

    private function definition(string $field): string
    {
        return match (true) {
            str_ends_with($field, '_sd') => 'Sample standard deviation, n-1; undefined for n<2',
            str_contains($field, 'percentage') => 'Percentage score or post minus pre percentage-point gain; not a risk label',
            str_contains($field, 'seconds') => 'Recorded review seconds; window allocation requires fully contained closed sessions',
            $field === 'answered' => 'answered/unanswered from new response capture; unknown for legacy records',
            $field === 'question_key' => 'Content-bound key shared by identical imported copies; legacy key cannot establish cross-copy equivalence',
            $field === 'intervention_eligible' => 'Score-eligible consented experimental assignment with recommendations enabled; resources/window may still prevent delivery',
            $field === 'score_based_eligible' => 'Valid pretest rounded to 2 decimals strictly below configured recommendation threshold',
            str_contains($field, '_id') || str_contains($field, '_key') => 'Pseudonymous linkage metadata; experiment_id is study reference',
            default => str_replace('_', ' ', $field).' (stored-record descriptive variable; matched/all_available prefixes define denominator)',
        };
    }
}
