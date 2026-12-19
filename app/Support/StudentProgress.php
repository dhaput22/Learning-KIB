<?php

namespace App\Support;

use App\Models\Lesson;
use App\Models\Quiz;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/** Hitung progres belajar seorang siswa. */
class StudentProgress
{
    /** @var array<int, true>|null */
    private ?array $completed = null;

    public function __construct(private readonly User $user) {}

    /** @return array<int, true> lesson_id => true */
    public function completedIds(): array
    {
        return $this->completed ??= array_fill_keys(
            $this->user->lessonProgress()->whereNotNull('completed_at')->pluck('lesson_id')->all(),
            true,
        );
    }

    public function isDone(Lesson $lesson): bool
    {
        return isset($this->completedIds()[$lesson->id]);
    }

    /**
     * Unit di level siswa beserta lesson terbit (urut).
     *
     * @return Collection<int, Unit>
     */
    public function units(): Collection
    {
        if ($this->user->level_id === null) {
            return new Collection;
        }

        return Unit::query()
            ->where('level_id', $this->user->level_id)
            ->orderBy('order')
            ->with(['lessons' => fn ($q) => $q->published()->select('id', 'unit_id', 'title', 'summary', 'order')])
            ->get();
    }

    /** @return array{id: int, title: string, description: ?string, lessons_total: int, lessons_done: int} */
    public function unitSummary(Unit $unit): array
    {
        return [
            'id' => $unit->id,
            'title' => $unit->title,
            'description' => $unit->description,
            'lessons_total' => $unit->lessons->count(),
            'lessons_done' => $unit->lessons->filter(fn (Lesson $l) => $this->isDone($l))->count(),
        ];
    }

    /**
     * Lesson terbit pertama yang belum selesai (untuk tombol "Lanjutkan belajar").
     *
     * @param  Collection<int, Unit>|null  $units
     */
    public function nextLesson(?Collection $units = null): ?Lesson
    {
        foreach ($units ?? $this->units() as $unit) {
            foreach ($unit->lessons as $lesson) {
                if (! $this->isDone($lesson)) {
                    return $lesson->setRelation('unit', $unit);
                }
            }
        }

        return null;
    }

    /** @return array{id: int, title: string, questions_count: int, best_score: ?int, passed: bool, passing_score: int} */
    public function quizSummary(Quiz $quiz): array
    {
        $best = $this->user->quizAttempts()
            ->where('quiz_id', $quiz->id)
            ->whereNotNull('finished_at')
            ->max('score');

        return [
            'id' => $quiz->id,
            'title' => $quiz->title,
            'questions_count' => $quiz->questions_count ?? $quiz->questions()->count(),
            'best_score' => $best === null ? null : (int) $best,
            'passed' => $best !== null && $best >= $quiz->passing_score,
            'passing_score' => $quiz->passing_score,
        ];
    }
}
