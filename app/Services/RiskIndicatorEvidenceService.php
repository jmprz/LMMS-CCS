<?php

namespace App\Services;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/** Read-only display metadata, never model inputs or an inference eligibility rule. */
class RiskIndicatorEvidenceService
{
    public function summary(int $studentId, int $classId, CarbonInterface $cutoff): array
    {
        $quizzes = DB::table('quizzes')->where('subject_id', $classId)->where('created_at', '<=', $cutoff)->count();
        $taskCount = DB::table('tasks')->where('subject_id', $classId)->where('created_at', '<=', $cutoff)->where('deadline', '<=', $cutoff)->count();
        $quizCount = DB::table('quiz_attempts as qa')->join('quizzes as q', 'q.id', '=', 'qa.quiz_id')
            ->where('qa.user_id', $studentId)->where('q.subject_id', $classId)->where('q.created_at', '<=', $cutoff)
            ->where('qa.is_simulated', false)->where('qa.created_at', '<=', $cutoff)->where('qa.updated_at', '<=', $cutoff)
            ->where('qa.total_points', '>', 0)->whereNotNull('qa.score')->distinct()->count('qa.quiz_id');
        $latest = DB::table('submissions as s')->join('tasks as t', 't.id', '=', 's.task_id')
            ->where('s.user_id', $studentId)->where('t.subject_id', $classId)->where('t.created_at', '<=', $cutoff)
            ->where('t.deadline', '<=', $cutoff)->whereRaw('COALESCE(s.submitted_at,s.created_at) <= ?', [$cutoff])
            ->groupBy('s.task_id')->selectRaw('MAX(s.id) as id');
        $submissions = DB::table('submissions as s')->joinSub($latest, 'latest', fn ($q) => $q->on('s.id', '=', 'latest.id'))
            ->join('tasks as t', 't.id', '=', 's.task_id')
            ->leftJoin('submission_grades as sg', function ($q) use ($cutoff) {
                $q->on('sg.submission_id', '=', 's.id')->where('sg.created_at', '<=', $cutoff)->where('sg.updated_at', '<=', $cutoff);
            })->select('s.task_id', 't.points', 'sg.total_score', 'sg.max_score')
            ->selectRaw('CASE WHEN s.updated_at <= ? THEN s.grade ELSE NULL END as grade', [$cutoff])->get();
        $scored = $submissions->filter(function ($s) {
            if ($s->total_score !== null && (float) $s->max_score > 0) {
                return is_finite(100 * (float) $s->total_score / (float) $s->max_score);
            }
            return $s->grade !== null && (float) $s->points > 0 && is_finite(100 * (float) $s->grade / (float) $s->points);
        })->pluck('task_id')->unique()->count();
        $submitted = $submissions->pluck('task_id')->unique()->count();
        return ['quiz_opportunities' => $quizzes, 'elapsed_tasks' => $taskCount, 'scored_quizzes' => $quizCount,
            'task_submissions' => $submitted, 'scored_tasks' => $scored, 'observed_assessments' => $quizCount + $submitted];
    }
}
