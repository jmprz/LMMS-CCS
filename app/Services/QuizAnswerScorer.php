<?php

namespace App\Services;

/** The existing quiz option-text comparison, without persistence or side effects. */
class QuizAnswerScorer
{
    public function correct(array $correctTexts, mixed $answer): bool
    {
        $expected = array_map(fn ($text) => strtolower(trim($text)), $correctTexts);
        $answers = is_array($answer) ? $answer : [$answer];
        $actual = array_map(fn ($text) => strtolower(trim($text)), array_filter($answers));
        if (!$actual) return false;
        sort($actual); sort($expected);
        return $actual === $expected;
    }
}
