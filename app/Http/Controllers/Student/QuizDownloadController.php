<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Question;
use App\Models\Quiz;
use App\Support\QuestionText;
use App\Support\StudentAccess;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/** Unduhan kuis (PDF): lembar soal, atau soal + kunci jawaban + pembahasan. */
class QuizDownloadController extends Controller
{
    public function __invoke(Request $request, Quiz $quiz, string $kind): Response
    {
        $user = $request->user();
        $quiz->load('lesson.unit', 'unit');
        abort_unless(StudentAccess::canViewQuiz($user, $quiz), 404);

        $withKey = $kind === 'kunci';
        abort_if(
            $withKey && ! StudentAccess::canSeeAnswerKey($user, $quiz),
            403,
            'Kunci jawaban bisa diunduh setelah kamu mengerjakan kuis ini.',
        );

        $questions = $quiz->questions()->get()->map(fn (Question $q) => [
            'type' => $q->type,
            'prompt' => $q->prompt,
            'options' => $q->options ?? [],
            // Kunci hanya dikirim ke template kalau memang boleh ditampilkan.
            'answer' => $withKey ? QuestionText::correctAnswer($q) : null,
            'explanation' => $withKey ? $q->explanation : null,
        ]);

        return Pdf::loadView('pdf.quiz', [
            'quiz' => $quiz,
            'questions' => $questions,
            'withKey' => $withKey,
        ])
            ->setPaper('a4')
            ->setOption('isFontSubsettingEnabled', true) // tanpa ini PDF memuat font utuh (±900 KB)
            ->download((Str::slug($quiz->title) ?: 'kuis').($withKey ? '-kunci-pembahasan' : '-soal').'.pdf');
    }
}
