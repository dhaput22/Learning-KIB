<?php

namespace App\Http\Controllers\Student;

use App\Enums\BlockType;
use App\Http\Controllers\Controller;
use App\Models\Lesson;
use App\Support\LessonContent;
use App\Support\StudentAccess;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Bank kosakata: semua blok Kosakata dari lesson yang boleh dilihat pengguna. */
class VocabularyController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $isStaff = StudentAccess::isStaff($user);

        $groups = Lesson::query()
            ->select('lessons.*')
            ->join('units', 'units.id', '=', 'lessons.unit_id')
            ->when(! $isStaff, fn ($q) => $q->published()->where('units.level_id', $user->level_id))
            ->whereHas('blocks', fn ($q) => $q->where('type', BlockType::Vocabulary))
            ->with(['blocks' => fn ($q) => $q->where('type', BlockType::Vocabulary)])
            ->orderBy('units.level_id')->orderBy('units.order')->orderBy('lessons.order')
            ->get()
            ->map(fn (Lesson $lesson) => [
                'lesson' => ['id' => $lesson->id, 'title' => $lesson->title],
                'items' => $lesson->blocks
                    ->flatMap(fn ($block) => LessonContent::vocabularyItems($block->content ?? []))
                    ->values(),
            ])
            ->filter(fn (array $group) => $group['items']->isNotEmpty())
            ->values();

        return Inertia::render('vocabulary', ['groups' => $groups]);
    }
}
