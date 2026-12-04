<?php

namespace App\Services;

use App\Models\{LearningTopic, LabSession, ResearchExperiment, User};
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** File-only hypothetical responses. Never persists Eloquent models or calls recommendation generation. */
class RosterQuizSimulation
{
    public const ENGINE = 'roster-reference-v1';

    public function folder(string $run): string
    {
        abort_unless(preg_match('/\Aroster-[0-9]{14}-[a-f0-9]{8}\z/', $run), 404);
        $base = storage_path('app/simulation/roster-runs');
        foreach ([storage_path('app/simulation'), $base, $base.'/'.$run] as $path) {
            if (is_link($path) || (is_dir($path) && strcasecmp(str_replace('\\', '/', realpath($path)), str_replace('\\', '/', $path)) !== 0)) {
                throw new \RuntimeException('Aliased simulation storage is forbidden.');
            }
        }
        return $base.'/'.$run;
    }

    public function roster(array $spec): array
    {
        $experiment = ResearchExperiment::with('groups.labSession')->findOrFail($spec['reference']['experiment_id']);
        $groups = $experiment->groups->whereIn('id', $spec['reference']['group_ids'])->sortBy('group_type');
        if ($groups->count() !== 2 || $groups->pluck('group_type')->sort()->values()->all() !== ['control', 'experimental']) {
            throw ValidationException::withMessages(['group_ids' => 'Select one experimental and one control class assigned to this experiment.']);
        }
        $roster = [];
        foreach ($groups as $group) {
            if (!$group->labSession) throw ValidationException::withMessages(['group_ids' => 'Reference class is unavailable.']);
            $ids = DB::table('class_student as cs')->join('users as u', 'u.id', '=', 'cs.user_id')
                ->where('cs.lab_session_id', $group->lab_session_id)->where('u.role', 'student')->distinct()->orderBy('u.id')->pluck('u.id');
            if ($ids->isEmpty()) throw ValidationException::withMessages(['group_ids' => 'Each selected class needs enrolled student-role roster references.']);
            foreach ($ids as $id) $roster[] = ['user_id' => (int) $id, 'class_id' => (int) $group->lab_session_id, 'assigned_group' => $group->group_type];
        }
        return $roster;
    }

    public function bind(array $spec): array
    {
        $spec['engine'] = self::ENGINE;
        $spec['configuration']['recommendations_enabled'] = (bool) \App\Models\ResearchGroup::whereIn('id', $spec['reference']['group_ids'])->where('group_type', 'experimental')->value('recommendations_enabled');
        $spec['roster_sha256'] = hash('sha256', json_encode($this->roster($spec), JSON_THROW_ON_ERROR));
        return $spec;
    }

    public function run(array $spec): string
    {
        $roster = $this->roster($spec);
        if (!hash_equals($spec['roster_sha256'], hash('sha256', json_encode($roster, JSON_THROW_ON_ERROR)))) {
            throw ValidationException::withMessages(['group_ids' => 'Enrollment changed since preview. Preview the current roster before running.']);
        }
        $run = 'roster-'.now()->format('YmdHis').'-'.bin2hex(random_bytes(4));
        $folder = $this->folder($run);
        if (!is_dir(dirname($folder)) && !mkdir(dirname($folder), 0700, true)) throw new \RuntimeException('Private simulation storage is unavailable.');
        if (!mkdir($folder, 0700)) throw new \RuntimeException('Cannot create a new simulation run.');
        try {
            $this->save($folder.'/specification.json', $spec);
            $private = [];
            foreach ($roster as $row) {
                $pid = 'sim-'.substr(hash_hmac('sha256', $run.':'.$row['user_id'], config('app.key')), 0, 24);
                $private[] = [...$row, 'participant_id' => $pid];
            }
            $this->save($folder.'/roster.private.json', $private);
            $data = $this->build($spec, $private, $run);
            $this->save($folder.'/analytics.json', $data);
            // No ZipArchive temp files or database initialization during execution.
            foreach (app(ExperimentAnalyticsService::class)->files($data) as $name => $content) {
                if (file_put_contents($folder.'/'.$name, $content, LOCK_EX) === false) throw new \RuntimeException('Cannot save the private statistical package.');
            }
            $this->save($folder.'/state.json', ['run_id' => $run, 'engine' => self::ENGINE, 'state' => 'simulated', 'data_origin' => 'simulation',
                'question_count' => $spec['exam']['question_count'], 'purpose' => $spec['configuration']['purpose'],
                'counts' => $spec['reference']['counts'], 'created_at' => now()->toIso8601String()]);
            return $run;
        } catch (\Throwable $e) {
            $this->save($folder.'/failure.json', ['run_id' => $run, 'stage' => 'file_simulation', 'exception_class' => get_class($e)]);
            throw new \RuntimeException('Run '.$run.' failed while saving simulation-only results. Configuration is preserved privately. Check storage permissions and preview a new run.', 0, $e);
        }
    }

    public function build(array $spec, array $roster, string $run): array
    {
        $cfg = $spec['configuration']; $exam = $spec['exam'];
        $rows = $long = $items = $topics = $exposures = [];
        $warnings = ['SIMULATION — NOT RESEARCH DATA. Roster membership is not research consent. No genuine scores or recommendations were read or changed.'];
        $classes = LabSession::whereIn('id', array_column($roster, 'class_id'))->get()->keyBy('id');
        $catalog = LearningTopic::with('creator')->whereIn('name', array_values($exam['topics']))->get();
        $matches = [];
        foreach ($classes as $class) foreach (array_unique($exam['topics']) as $name) {
            $valid=$catalog->filter(fn($t)=>$t->name===$name&&app(LocalSimulationPortal::class)->topicCompatible($t,$class));
            if(array_key_exists('topic_references',$cfg))$valid=$valid->where('id',$cfg['topic_references'][$name][$class->id]??-1);
            $topic=$valid->count()===1?$valid->first():null;
            $matches[$class->id][$name] = [];
            if (!$topic) continue;
            $matcher = app(LearningRecommendationService::class);
            foreach (['material' => $matcher->matchingMaterialIds($class, $topic->id), 'library' => $matcher->matchingLibraryResourceIds($class, $topic->id)] as $kind => $ids) {
                $table = $kind === 'material' ? 'materials' : 'learning_resources';
                foreach (DB::table($table)->whereIn('id', $ids)->get(['id','title']) as $resource) {
                    $matches[$class->id][$name][] = ['key' => substr(hash('sha256', $run.':'.$kind.':'.$resource->id), 0, 20), 'title' => $resource->title];
                }
            }
        }
        $indices = ['experimental' => 0, 'control' => 0];
        foreach ($roster as $ref) {
            $g = $ref['assigned_group']; $index = $indices[$g]++; $pid = $ref['participant_id'];
            $profile = $cfg['profiles'][$index % count($cfg['profiles'])];
            $row = ['participant_id' => $pid, 'class_id' => 'class-'.$g, 'assigned_group' => $g, 'consent_status' => 'not_asserted_simulation', 'data_origin' => 'simulation'];
            $phaseTopics = []; $preTime = $postTime = null;
            foreach (['pretest', 'posttest'] as $phase) {
                $enabled = $cfg['purpose'] === 'both' || $cfg['purpose'] === $phase;
                $plan = $enabled ? $profile[$phase === 'pretest' ? 'pre' : 'post'] : null;
                $score = 0; $maximum = $exam['total_points']; $time = null; $phaseTopics[$phase] = [];
                if ($plan !== null) {
                    $time = \Illuminate\Support\Carbon::parse($cfg[$phase.'_opens_at'])->addMinutes(1)->addSeconds($index % 30)->toIso8601String();
                    $byTopic = [];
                    foreach ($exam['questions'] as $q) $byTopic[$exam['topics'][$q['number']] ?? 'composite'][] = $q;
                    foreach (array_values(array_keys($byTopic)) as $ti => $name) {
                        $earned = 0; $possible = 0;
                        // Stable seed-based item order, identical scenario policy across groups.
                        $questions = $byTopic[$name];
                        usort($questions, fn ($a, $b) => strcmp(hash('sha256', $cfg['seed'].':'.$index.':'.$phase.':'.$a['number']), hash('sha256', $cfg['seed'].':'.$index.':'.$phase.':'.$b['number'])));
                        foreach ($questions as $i => $q) {
                            $correct = $i < $plan[$ti];
                            $unanswered = !$correct && $profile['unanswered'] > 0 && $i >= count($questions) - max(1, (int) ceil($profile['unanswered'] / count($byTopic)));
                            $wrong = array_values(array_diff(array_keys($q['options']), $q['answers']));
                            $response = $unanswered ? [] : ($correct ? $q['answers'] : ($wrong ? [$wrong[0]] : []));
                            $points = $this->score($q, $response); $earned += $points; $possible += $q['points'];
                            $items[] = ['participant_id' => $pid, 'class_id' => $row['class_id'], 'assigned_group' => $g, 'phase' => $phase, 'question_key' => 'item-'.$q['number'], 'original_number' => $q['number'],
                                'topic' => $name === 'composite' ? null : $name, 'answered' => $response ? 'answered' : 'unanswered', 'correct' => (int) ($points === (float) $q['points']),
                                'points_earned' => $points, 'maximum_points' => $q['points'], 'data_origin' => 'simulation', 'selected_choices' => implode('|', $response)];
                        }
                        $score += $earned;
                        if ($name !== 'composite') {
                            $t = ['participant_id' => $pid, 'assigned_group' => $g, 'phase' => $phase, 'topic' => $name, 'score' => $earned, 'maximum' => $possible,
                                'percentage' => 100 * $earned / $possible, 'weak' => (int) (100 * $earned / $possible < $cfg['topic_threshold']), 'policy_version' => QuestionTopicPersonalizationService::VERSION];
                            $topics[] = $t; $phaseTopics[$phase][] = $t;
                        }
                    }
                    $long[] = ['participant_id' => $pid, 'class_id' => $row['class_id'], 'assigned_group' => $g, 'phase' => $phase,
                        'score' => $score, 'maximum' => $maximum, 'percentage' => 100 * $score / $maximum, 'completed_at' => $time, 'data_origin' => 'simulation'];
                }
                $row[$phase.'_score'] = $plan === null ? null : $score;
                $row[$phase.'_maximum'] = $plan === null ? null : $maximum;
                $row[$phase.'_percentage'] = $plan === null ? null : 100 * $score / $maximum;
                $row[$phase.'_completed_at'] = $time;
                $row[$phase.'_status'] = !$enabled ? 'not_in_scenario' : ($plan === null ? 'simulated_missing' : 'completed');
            }
            $row['matched_pair'] = $row['chronology_verified'] = (int) ($row['pretest_score'] !== null && $row['posttest_score'] !== null);
            $row['raw_score_gain'] = $row['matched_pair'] ? $row['posttest_score'] - $row['pretest_score'] : null;
            $row['percentage_point_gain'] = $row['matched_pair'] ? $row['posttest_percentage'] - $row['pretest_percentage'] : null;
            $row['score_based_eligible'] = $row['pretest_percentage'] === null ? null : (int) (round($row['pretest_percentage'], 2) < $cfg['recommendation_threshold']);
            $row['intervention_eligible'] = (int) ($g === 'experimental' && $cfg['recommendations_enabled'] && $row['score_based_eligible']);
            $row += ['recommendations_generated' => 0, 'roadmap_displayed' => 0, 'engagement_session_count' => 0, 'resources_accessed' => 0,
                'unclosed_engagement_sessions' => 0, 'unmeasured_engagement_sessions' => 0, 'recorded_review_seconds' => 0,
                'before_posttest_open_seconds' => 0, 'before_individual_posttest_completion_seconds' => 0, 'after_individual_posttest_completion_seconds' => 0, 'unallocated_engagement_sessions' => 0];
            if ($row['intervention_eligible']) foreach ($phaseTopics['pretest'] as $t) if ($t['weak']) foreach ($matches[$ref['class_id']][$t['topic']] ?? [] as $resource) {
                $engaged = $cfg['engagement_scenarios'] && ($profile['engagement'] === 'full' || ($profile['engagement'] === 'partial' && $row['recommendations_generated'] % 2 === 0));
                $open = $engaged ? \Illuminate\Support\Carbon::parse($row['pretest_completed_at'])->addSeconds(60)->toIso8601String() : null;
                $close = $engaged ? \Illuminate\Support\Carbon::parse($open)->addSeconds(60)->toIso8601String() : null;
                $exposures[] = ['participant_id' => $pid, 'class_id' => $row['class_id'], 'assigned_group' => $g, 'recommendation_key' => $resource['key'], 'topic' => $t['topic'], 'resource_title' => $resource['title'],
                    'generated_at' => $row['pretest_completed_at'], 'displayed_at' => $open, 'opened_at' => $open, 'closed_at' => $close, 'recorded_seconds' => $engaged ? 60 : null,
                    'before_posttest_open' => $engaged ? 1 : null, 'before_individual_posttest_completion' => $engaged && $row['posttest_score'] !== null ? 1 : null, 'after_individual_posttest_completion' => null];
                $row['recommendations_generated']++;
                if ($engaged) { $row['roadmap_displayed'] = 1; $row['resources_accessed']++; $row['engagement_session_count']++; $row['recorded_review_seconds'] += 60; $row['before_posttest_open_seconds'] += 60; if ($row['posttest_score'] !== null) $row['before_individual_posttest_completion_seconds'] += 60; }
            }
            $rows[] = $row;
        }
        if (!count(array_filter($matches, fn ($set) => count(array_filter($set))))) $warnings[] = 'No matching approved resources are available. Weak topics remain visible; no recommendations are invented.';
        $summary = [];
        foreach (['experimental', 'control'] as $g) {
            $set = collect($rows)->where('assigned_group', $g); $paired = $set->where('matched_pair', 1);
            $s = ['assigned_group' => $g, 'assigned' => $set->count(), 'consented' => 0, 'matched' => $paired->count(),
                'pretest_completed' => $set->whereNotNull('pretest_score')->count(), 'posttest_completed' => $set->whereNotNull('posttest_score')->count(),
                'missing_pretest' => $set->whereNull('pretest_score')->count(), 'missing_posttest' => $set->whereNull('posttest_score')->count(),
                'score_eligible' => $set->sum('score_based_eligible'), 'intervention_eligible' => $set->sum('intervention_eligible'),
                'recommended_participants' => $set->where('recommendations_generated', '>', 0)->count(), 'engaged_participants' => $set->where('resources_accessed', '>', 0)->count(),
                'improved' => $paired->where('percentage_point_gain', '>', 0)->count(), 'unchanged' => $paired->where('percentage_point_gain', 0)->count(), 'decreased' => $paired->where('percentage_point_gain', '<', 0)->count()];
            foreach (['pretest', 'posttest'] as $phase) foreach (['matched' => $paired, 'all_available' => $set] as $scope => $values) foreach (ExperimentAnalyticsService::stats($values->pluck($phase.'_percentage')->all()) as $key => $v) $s[$scope.'_'.$phase.'_'.$key] = $v;
            foreach (ExperimentAnalyticsService::stats($paired->pluck('percentage_point_gain')->all()) as $key => $v) $s['matched_gain_'.$key] = $v;
            $summary[] = $s;
        }
        return ['participant_scores' => $rows, 'assessment_scores_long' => $long, 'item_responses' => $items, 'topic_scores' => $topics, 'recommendation_engagement' => $exposures,
            'group_summary' => $summary, 'participation_status' => array_map(fn ($r) => array_intersect_key($r, array_flip(['participant_id','class_id','assigned_group','consent_status','pretest_status','posttest_status','matched_pair','data_origin'])), $rows),
            'metadata' => ['schema' => 'experiment-statistics-v1', 'engine' => self::ENGINE, 'data_origin' => 'simulation', 'generated_at' => now()->toIso8601String(),
                'timezone' => config('app.timezone'), 'run_id' => $run, 'seed' => $cfg['seed'], 'exam_sha256' => $exam['content_sha256'], 'roster_sha256' => $spec['roster_sha256'],
                'recommendation_threshold' => $cfg['recommendation_threshold'], 'topic_threshold' => $cfg['topic_threshold'], 'warnings' => $warnings,
                'statistics' => 'Descriptive only; sample SD (n-1). No consent inferred. Synthetic responses on roster references; no real performance conclusions.',
                'simulation_schedule' => array_intersect_key($cfg, array_flip(SimulationSchedule::FIELDS)),
                'simulation_code_sha256' => collect(['app/Services/RosterQuizSimulation.php','app/Services/QuizAnswerScorer.php','app/Services/SimulationExamSpecification.php','app/Services/LearningRecommendationService.php'])->mapWithKeys(fn($file)=>[$file=>hash_file('sha256',base_path($file))])->all()]];
    }

    /** Same all-or-nothing normalized option-text comparison as QuizController; no model writes. */
    public function score(array $question, array $response): float
    {
        $texts = fn ($letters) => array_map(fn ($l) => $question['options'][$l], $letters);
        return app(QuizAnswerScorer::class)->correct($texts($question['answers']), $texts($response)) ? (float) $question['points'] : 0.0;
    }

    public function history(): array
    {
        $out = [];
        foreach (glob(storage_path('app/simulation/roster-runs/roster-*/state.json')) ?: [] as $file) {
            $row = json_decode(file_get_contents($file), true, 512, JSON_THROW_ON_ERROR); $out[] = $row;
        }
        usort($out, fn ($a, $b) => strcmp($b['run_id'], $a['run_id'])); return $out;
    }

    public function identities(string $run): array
    {
        $refs = json_decode(file_get_contents($this->folder($run).'/roster.private.json'), true, 512, JSON_THROW_ON_ERROR);
        $users = User::whereIn('id', array_column($refs, 'user_id'))->get(['id','first_name','middle_name','last_name','name'])->keyBy('id');
        $classes = LabSession::whereIn('id', array_column($refs, 'class_id'))->get()->keyBy('id');
        $result = [];
        foreach ($refs as $ref) {
            $user=$users->get($ref['user_id']);
            $name=$user?trim(implode(' ',array_filter([$user->first_name,$user->middle_name,$user->last_name]))):'';
            $result[$ref['assigned_group'].':'.$ref['participant_id']] = ['name' => $name ?: ($user?->name ?: 'Unavailable roster reference'), 'class' => $classes->get($ref['class_id'])?->class_code ?? 'Unavailable class'];
        }
        return $result;
    }

    public function clean(string $run): void
    {
        $folder = $this->folder($run); $file = $folder.'/state.json'; abort_unless(is_file($file), 404);
        $state = json_decode(file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
        // Keep pseudonymous statistical evidence and state; remove only the identifying linkage.
        if (is_file($folder.'/roster.private.json')) unlink($folder.'/roster.private.json');
        $state['state'] = 'cleaned'; $this->save($file, $state);
    }

    private function save(string $file, array $data): void
    {
        if (file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR), LOCK_EX) === false) throw new \RuntimeException('Private simulation file could not be written.');
        @chmod($file, 0600);
    }
}
