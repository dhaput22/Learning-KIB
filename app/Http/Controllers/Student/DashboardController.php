<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Support\StudentAccess;
use App\Support\StudentProgress;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response|HttpResponse
    {
        $user = $request->user();

        // Guru & admin bekerja di panel Filament.
        if (StudentAccess::isStaff($user)) {
            // Inertia::location = muat penuh halaman Filament (bukan pop-up di dalam halaman React).
            return Inertia::location(url('/admin'));
        }

        $progress = new StudentProgress($user);
        $units = $progress->units();
        $next = $progress->nextLesson($units);
        $summaries = $units->map(fn ($u) => $progress->unitSummary($u));

        $recent = $user->quizAttempts()
            ->whereNotNull('finished_at')
            ->with('quiz:id,title,passing_score')
            ->latest('finished_at')
            ->limit(3)
            ->get()
            ->map(fn ($a) => [
                'id' => $a->id,
                'quiz_id' => $a->quiz_id,
                'title' => $a->quiz?->title,
                'score' => $a->score,
                'passed' => $a->score >= ($a->quiz?->passing_score ?? 70),
                'finished_at' => $a->finished_at?->toIso8601String(),
            ]);

        return Inertia::render('dashboard', [
            'level' => $user->level?->only('id', 'name'),
            'next_lesson' => $next ? [
                'id' => $next->id,
                'title' => $next->title,
                'unit_title' => $next->unit->title,
            ] : null,
            'stats' => [
                'lessons_total' => $summaries->sum('lessons_total'),
                'lessons_done' => $summaries->sum('lessons_done'),
            ],
            'units' => $summaries->values(),
            'recent_quizzes' => $recent,
        ]);
    }
}
