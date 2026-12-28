<?php

namespace App\Http\Controllers\Student;

use App\Enums\QuestionType;
use App\Http\Controllers\Controller;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Support\LessonContent;
use App\Support\QuizGrader;
use App\Support\StudentAccess;
use App\Support\StudentProgress;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class QuizController extends Controller
{
    public function show(Request $request, Quiz $quiz): Response
    {
        $user = $request->user();
        $quiz->load('lesson.unit', 'unit');
        abort_unless(StudentAccess::canViewQuiz($user, $quiz), 404);

        return Inertia::render('quiz/show', [
            'quiz' => [
                ...(new StudentProgress($user))->quizSummary($quiz),
                'time_limit' => $quiz->time_limit,
            ],
            'back' => $this->backLink($quiz),
            'questions' => $quiz->questions()->get()->map(fn (Question $q) => [
                'id' => $q->id,
                'type' => $q->type->value,
                'prompt' => $q->prompt,
                'options' => $this->publicOptions($q),
            ])->values(),
            'can_download_key' => StudentAccess::canSeeAnswerKey($user, $quiz),
            'preview' => StudentAccess::isStaff($user),
            'started_at' => now()->toIso8601String(),
        ]);
    }

    public function submit(Request $request, Quiz $quiz): RedirectResponse
    {
        $user = $request->user();
        $quiz->load('lesson.unit', 'unit');
        abort_unless(StudentAccess::canViewQuiz($user, $quiz), 404);
        abort_if(StudentAccess::isStaff($user), 403, 'Mode pratinjau: jawaban guru tidak disimpan.');

        $validated = $request->validate([
            'answers' => ['present', 'array'],
            'started_at' => ['nullable', 'date'],
        ]);

        $questions = $quiz->questions()->get();
        $answers = $validated['answers'];
        $startedAt = isset($validated['started_at']) ? Carbon::parse($validated['started_at']) : now();

        $attempt = DB::transaction(function () use ($quiz, $user, $questions, $answers, $startedAt) {
            $attempt = QuizAttempt::create([
                'quiz_id' => $quiz->id,
                'user_id' => $user->id,
                'score' => QuizGrader::score($questions, $answers),
                'started_at' => $startedAt->min(now()),
                'finished_at' => now(),
            ]);

            foreach ($questions as $question) {
                $given = $answers[$question->id] ?? null;
                $attempt->answers()->create([
                    'question_id' => $question->id,
                    'answer' => ['value' => $given],
                    'is_correct' => QuizGrader::isCorrect($question, $given),
                ]);
            }

            return $attempt;
        });

        return redirect()->route('quiz.result', [$quiz, $attempt]);
    }

    public function result(Request $request, Quiz $quiz, QuizAttempt $attempt): Response
    {
        $user = $request->user();
        abort_unless($attempt->quiz_id === $quiz->id, 404);
        abort_unless($attempt->user_id === $user->id || StudentAccess::isStaff($user), 404);
        $quiz->load('lesson.unit', 'unit');

        $given = $attempt->answers()->get()->keyBy('question_id');

        return Inertia::render('quiz/result', [
            'quiz' => [
                'id' => $quiz->id,
                'title' => $quiz->title,
                'passing_score' => $quiz->passing_score,
            ],
            'attempt' => [
                'id' => $attempt->id,
                'score' => $attempt->score,
                'passed' => $attempt->score >= $quiz->passing_score,
                'correct' => $given->where('is_correct', true)->count(),
                'total' => $given->count(),
            ],
            'back' => $this->backLink($quiz),
            'questions' => $quiz->questions()->get()->map(fn (Question $q) => [
                'id' => $q->id,
                'type' => $q->type->value,
                'prompt' => $q->prompt,
                'options' => $this->publicOptions($q),
                'given' => $given[$q->id]->answer['value'] ?? null,
                'is_correct' => (bool) ($given[$q->id]->is_correct ?? false),
                'correct_answer' => $q->answer,
                'explanation' => $q->explanation,
            ])->values(),
        ]);
    }

    /**
     * Opsi soal tanpa kunci jawaban.
     *
     * @return array<string, mixed>|null
     */
    private function publicOptions(Question $q): ?array
    {
        $o = $q->options ?? [];

        return match ($q->type) {
            QuestionType::MultipleChoice => ['choices' => $o['choices'] ?? []],
            QuestionType::Listening => [
                'choices' => $o['choices'] ?? [],
                'audio_url' => LessonContent::fileUrl($o['audio'] ?? null),
            ],
            QuestionType::Matching => ['left' => $o['left'] ?? [], 'right' => $o['right'] ?? []],
            default => null,
        };
    }

    /** @return array{label: string, href: string} */
    private function backLink(Quiz $quiz): array
    {
        return match (true) {
            $quiz->lesson !== null => ['label' => $quiz->lesson->title, 'href' => route('learn.lesson', $quiz->lesson)],
            $quiz->unit !== null => ['label' => $quiz->unit->title, 'href' => route('learn.unit', $quiz->unit)],
            default => ['label' => 'Materi', 'href' => route('learn.index')],
        };
    }
}
