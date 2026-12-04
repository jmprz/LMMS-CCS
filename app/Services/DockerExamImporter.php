<?php

namespace App\Services;

use App\Models\Quiz;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** Strict structural parsing. Source wording/choices/answer key are never corrected. */
class DockerExamImporter
{
    public const TOPIC_RANGES = [
        '1-10' => 'Docker Fundamentals', '11-20' => 'Docker Images and Containers',
        '21-30' => 'Docker Commands', '31-40' => 'Docker Storage and Networking',
        '41-50' => 'Dockerfile and Docker Compose',
    ];

    public function parse(string $path, int $points = 1, ?int $expectedCount = 50): array
    {
        if ($points < 1 || $points > 100 || ! is_file($path) || filesize($path) > 1048576) {
            throw new InvalidArgumentException('Readable TXT up to 1 MiB and integer points 1–100 required.');
        }
        $raw = file_get_contents($path);
        if (! mb_check_encoding($raw, 'UTF-8')) throw new InvalidArgumentException('Examination must be valid UTF-8.');
        $text = str_replace(["\r\n", "\r"], "\n", preg_replace('/\A\xEF\xBB\xBF/', '', $raw));
        $questions = []; $key = []; $current = null; $option = null; $keyMode = false;
        foreach (explode("\n", $text) as $line) {
            if (trim($line) === '') continue;
            if (str_starts_with(ltrim($line), '|')) {
                $keyMode = true;
                $cells = array_map(fn ($v) => trim(trim($v), " *`\t"), explode('|', trim(trim($line), '|')));
                foreach ($cells as $i => $cell) {
                    if (! ctype_digit($cell)) continue;
                    $number = (int) $cell; $answer = $cells[$i + 1] ?? '';
                    if ($number < 1 || $number > ($expectedCount ?? 200) || ! preg_match('/\A[A-D]\z/', $answer) || isset($key[$number])) {
                        throw new InvalidArgumentException('Invalid or duplicate question-answer mapping in answer key.');
                    }
                    $key[$number] = $answer;
                }
                continue;
            }
            if (preg_match('/^\s*(?:[#*\s]|\p{So})*Answer\s+Key\b/iu', $line)) { $keyMode = true; continue; }
            if ($keyMode) throw new InvalidArgumentException('Unrecognized content in answer-key section.');
            if (preg_match('/^\s*(\d+)[.)]\s+(.*)$/u', $line, $match)) {
                $number = (int) $match[1];
                if ($number !== count($questions) + 1 || $number > ($expectedCount ?? 200)) throw new InvalidArgumentException('Questions must be numbered consecutively 1–50.');
                $current = $number; $option = null;
                $questions[$number] = ['number' => $number, 'text' => $match[2], 'options' => [], 'points' => $points];
            } elseif (preg_match('/^\s*([A-D])[.)]\s+(.*)$/u', $line, $match)) {
                if ($current === null || isset($questions[$current]['options'][$match[1]])) throw new InvalidArgumentException('Duplicate or misplaced answer choice.');
                $option = $match[1]; $questions[$current]['options'][$option] = $match[2];
            } elseif ($current !== null) {
                if ($option === null) $questions[$current]['text'] .= "\n".$line;
                else $questions[$current]['options'][$option] .= "\n".$line;
            } else {
                throw new InvalidArgumentException('Unrecognized text before first question.');
            }
        }
        if (count($questions) < 1 || count($questions) > 200 || count($key) !== count($questions) || ($expectedCount !== null && count($questions) !== $expectedCount)) throw new InvalidArgumentException('Question count and complete answer-key mappings must match the requested examination size.');
        foreach ($questions as $number => &$question) {
            if (array_keys($question['options']) !== ['A', 'B', 'C', 'D'] || trim($question['text']) === '') throw new InvalidArgumentException('Every question needs nonempty text and ordered A–D choices.');
            $normalized = [];
            foreach ($question['options'] as $body) {
                if (trim($body) === '' || mb_strlen($body) > 255) throw new InvalidArgumentException('Choice is empty or exceeds existing option_text schema; no truncation allowed.');
                $normalized[] = mb_strtolower(trim($body));
            }
            if (count(array_unique($normalized)) !== 4) throw new InvalidArgumentException('Ambiguous equivalent choice text cannot be scored reliably.');
            $question['answer'] = $key[$number];
        }
        unset($question);
        return ['source_sha256' => hash('sha256', $raw), 'content_sha256' => hash('sha256', json_encode($questions, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)),
            'questions' => array_values($questions), 'question_count' => count($questions), 'choice_count' => 4 * count($questions), 'correct_count' => count($questions),
            'points_per_question' => $points, 'total_points' => count($questions) * $points, 'question_topic_metadata' => self::TOPIC_RANGES];
    }

    public function import(array $exam, array $attributes, array $topicMap = []): Quiz
    {
        app(SimulationDatabaseGuard::class)->check();
        return DB::transaction(function () use ($exam, $attributes, $topicMap) {
            $quiz = Quiz::create($attributes);
            if ($topicMap && array_keys($topicMap) !== range(1, count($exam['questions']))) throw new InvalidArgumentException('Question topic ranges must cover every item exactly once.');
            foreach (array_unique($topicMap) as $topicId) app(QuestionTopicPersonalizationService::class)->assertTopic((int) $topicId, $quiz->labSession);
            foreach ($exam['questions'] as $row) {
                $question = $quiz->questions()->create(['question_text' => $row['text'], 'type' => $row['type'] ?? 'multiple', 'points' => $row['points'],
                    ...(\Illuminate\Support\Facades\Schema::hasColumn('questions', 'research_item_key') ? [
                        'research_item_key' => hash('sha256', $exam['content_sha256'].':'.$row['number']),
                        'original_number' => $row['number'], 'learning_topic_id' => $topicMap[$row['number']] ?? null] : [])]);
                foreach ($row['options'] as $letter => $body) {
                    $question->options()->create(['option_text' => $body, 'is_correct' => in_array($letter, $row['answers'] ?? [$row['answer']], true)]);
                }
            }
            $this->verify($quiz, $exam);
            return $quiz;
        });
    }

    public function verify(Quiz $quiz, array $exam): void
    {
        $rows = $quiz->questions()->orderBy('id')->with(['options' => fn ($q) => $q->orderBy('id')])->get();
        if ($rows->count() !== count($exam['questions'])) throw new InvalidArgumentException('Imported question count mismatch.');
        foreach ($rows as $index => $question) {
            $source = $exam['questions'][$index];
            if ($question->question_text !== $source['text'] || (int) $question->points !== $source['points'] || $question->options->count() !== count($source['options'])) throw new InvalidArgumentException('Imported content mismatch.');
            foreach ($question->options->values() as $i => $choice) {
                $letter = array_keys($source['options'])[$i];
                if ($choice->option_text !== $source['options'][$letter] || (bool) $choice->is_correct !== in_array($letter, $source['answers'] ?? [$source['answer']], true)) throw new InvalidArgumentException('Imported choice or answer-key mismatch.');
            }
        }
    }
}
