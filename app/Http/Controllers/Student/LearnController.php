<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Lesson;
use App\Models\Unit;
use App\Support\StudentAccess;
use App\Support\StudentProgress;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LearnController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $progress = new StudentProgress($user);

        return Inertia::render('learn/index', [
            'level' => $user->level?->only('id', 'name', 'description'),
            'units' => $progress->units()->map(fn ($u) => $progress->unitSummary($u))->values(),
        ]);
    }

    public function unit(Request $request, Unit $unit): Response
    {
        $user = $request->user();
        abort_unless(StudentAccess::canViewUnit($user, $unit), 404);

        $progress = new StudentProgress($user);
        $isStaff = StudentAccess::isStaff($user);

        $lessons = $unit->lessons()
            ->when(! $isStaff, fn ($q) => $q->published())
            ->get(['id', 'unit_id', 'title', 'summary', 'order', 'is_published']);

        $quizzes = $unit->quizzes()
            ->when(! $isStaff, fn ($q) => $q->where('is_published', true))
            ->withCount('questions')
            ->get();

        return Inertia::render('learn/unit', [
            'unit' => [
                'id' => $unit->id,
                'title' => $unit->title,
                'description' => $unit->description,
                'level' => $unit->level?->name,
            ],
            'lessons' => $lessons->map(fn (Lesson $l) => [
                'id' => $l->id,
                'title' => $l->title,
                'summary' => $l->summary,
                'done' => $progress->isDone($l),
                'is_published' => $l->is_published,
            ])->values(),
            'quizzes' => $quizzes->map(fn ($q) => $progress->quizSummary($q))->values(),
        ]);
    }
}
