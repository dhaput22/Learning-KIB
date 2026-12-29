<?php

namespace App\Http\Controllers\Student;

use App\Enums\QuestionType;
use App\Http\Controllers\Controller;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use App\Support\LessonContent;
use App\Support\QuizGrader;
use App\Support\StudentAccess;
use App\Support\StudentProgress;
use Carbon\CarbonInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class QuizController extends Controller
{
    /** Toleransi supaya kiriman otomatis saat waktu habis tetap diterima di jaringan lambat. */
    private const GRACE_SECONDS = 30;

    public function show(Request $request, Quiz $quiz): Response
    {
        $user = $request->user();
        $quiz->load('lesson.unit', 'unit');
        abort_unless(StudentAccess::canViewQuiz($user, $quiz), 404);

        $startedAt = $this->start($user, $quiz);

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
            'started_at' => $startedAt->toIso8601String(),
            // Sisa waktu dihitung server, jadi jam HP yang meleset tidak berpengaruh.
            'time_left' => $quiz->time_limit ? $this->secondsLeft($quiz, $startedAt) : null,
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
        ]);

        $startedAt = $this->startedAt($user, $quiz);

        if ($quiz->time_limit && $startedAt === null) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'Waktu kuis sudah habis, jadi jawaban tidak disimpan. Buka kuis lagi untuk mencoba ulang.',
            ]);

            return redirect()->to($this->backLink($quiz)['href']);
        }

        $questions = $quiz->questions()->get();
        $answers = $validated['answers'];

        $attempt = DB::transaction(function () use ($quiz, $user, $questions, $answers, $startedAt) {
            $attempt = QuizAttempt::create([
                'quiz_id' => $quiz->id,
                'user_id' => $user->id,
                'score' => QuizGrader::score($questions, $answers),
                'started_at' => $startedAt ?? now(),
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

        Cache::forget($this->startKey($user, $quiz));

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
     * Catat waktu mulai di server. Memuat ulang halaman tidak mengulang hitungan waktu.
     * Catatan ini hilang sendiri setelah batas waktu lewat, sehingga kiriman terlambat ditolak.
     */
    private function start(User $user, Quiz $quiz): CarbonInterface
    {
        $running = $quiz->time_limit ? $this->startedAt($user, $quiz) : null;

        if ($running !== null && $this->secondsLeft($quiz, $running) > 0) {
            return $running;
        }

        $now = now();
        $ttl = $quiz->time_limit ? $quiz->time_limit * 60 + self::GRACE_SECONDS : 86400;
        Cache::put($this->startKey($user, $quiz), $now->getTimestamp(), $ttl);

        return $now;
    }

    private function startedAt(User $user, Quiz $quiz): ?CarbonInterface
    {
        $timestamp = Cache::get($this->startKey($user, $quiz));

        return $timestamp === null ? null : Date::createFromTimestamp((int) $timestamp, config('app.timezone'));
    }

    private function secondsLeft(Quiz $quiz, CarbonInterface $startedAt): int
    {
        return max(0, $startedAt->getTimestamp() + $quiz->time_limit * 60 - now()->getTimestamp());
    }

    private function startKey(User $user, Quiz $quiz): string
    {
        return "quiz-start:{$user->id}:{$quiz->id}";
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
