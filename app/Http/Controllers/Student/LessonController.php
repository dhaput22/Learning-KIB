<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Quiz;
use App\Support\LessonContent;
use App\Support\StudentAccess;
use App\Support\StudentProgress;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LessonController extends Controller
{
    public function show(Request $request, Lesson $lesson): Response
    {
        $user = $request->user();
        $lesson->load('unit.level');
        abort_unless(StudentAccess::canViewLesson($user, $lesson), 404);

        $isStaff = StudentAccess::isStaff($user);
        $progress = new StudentProgress($user);

        $blocks = $lesson->blocks()->get()
            ->map(fn ($block) => LessonContent::present(
                $block,
                fn (Quiz $quiz) => StudentAccess::canViewQuiz($user, $quiz) ? $progress->quizSummary($quiz) : null,
            ))
            ->filter()
            ->values();

        $siblings = $lesson->unit->lessons()
            ->when(! $isStaff, fn ($q) => $q->published())
            ->get(['id', 'title', 'order']);
        $index = $siblings->search(fn ($l) => $l->id === $lesson->id);

        return Inertia::render('learn/lesson', [
            'lesson' => [
                'id' => $lesson->id,
                'title' => $lesson->title,
                'summary' => $lesson->summary,
                'done' => $progress->isDone($lesson),
                'position' => $index === false ? null : $index + 1,
                'total' => $siblings->count(),
            ],
            'unit' => ['id' => $lesson->unit->id, 'title' => $lesson->unit->title],
            'blocks' => $blocks,
            'prev' => $index ? $siblings[$index - 1]->only('id', 'title') : null,
            'next' => $index !== false && $index + 1 < $siblings->count() ? $siblings[$index + 1]->only('id', 'title') : null,
            'preview' => $isStaff,
        ]);
    }

    /** Tandai lesson selesai (dipanggil otomatis saat siswa sampai di akhir lesson). */
    public function complete(Request $request, Lesson $lesson): RedirectResponse
    {
        $user = $request->user();
        $lesson->load('unit');
        abort_unless(StudentAccess::canViewLesson($user, $lesson), 404);

        if (! StudentAccess::isStaff($user)) {
            LessonProgress::firstOrCreate(
                ['user_id' => $user->id, 'lesson_id' => $lesson->id],
                ['completed_at' => now()],
            );
        }

        return back();
    }
}
