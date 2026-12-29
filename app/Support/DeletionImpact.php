<?php

namespace App\Support;

use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Level;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/** Kalimat peringatan di dialog hapus: data lain apa saja yang ikut hilang. */
class DeletionImpact
{
    /** @param  Model|Collection<int, covariant Model>  $records  satu jenis: Level, Unit, Lesson, Quiz, atau User (siswa) */
    public static function describe(Model|Collection $records): string
    {
        $records = $records instanceof Model ? new Collection([$records]) : $records;
        $ids = $records->modelKeys();

        $sentences = match ($records->first() === null ? null : $records->first()::class) {
            Level::class => self::levels($ids),
            Unit::class => self::units($ids),
            Lesson::class => self::lessons($ids),
            Quiz::class => self::quizzes($ids),
            User::class => self::students($ids),
            default => [],
        };

        return implode(' ', [...$sentences, 'Tindakan ini tidak bisa dibatalkan.']);
    }

    /**
     * @param  array<int, int>  $ids
     * @return list<string>
     */
    private static function levels(array $ids): array
    {
        $unitIds = Unit::whereIn('level_id', $ids)->pluck('id')->all();
        $students = User::whereIn('level_id', $ids)->count();

        return [
            ...self::units($unitIds, count($unitIds)),
            ...($students > 0 ? ["{$students} siswa menjadi tanpa level."] : []),
        ];
    }

    /**
     * @param  array<int, int>  $ids
     * @return list<string>
     */
    private static function units(array $ids, int $deletedUnits = 0): array
    {
        $lessonIds = Lesson::whereIn('unit_id', $ids)->pluck('id')->all();

        return [
            self::deleted([
                'unit' => $deletedUnits,
                'lesson' => count($lessonIds),
                ...self::progress($lessonIds),
            ]),
            ...self::hiddenQuizzes($lessonIds, $ids),
        ];
    }

    /**
     * @param  array<int, int>  $ids
     * @return list<string>
     */
    private static function lessons(array $ids): array
    {
        return [
            self::deleted(self::progress($ids)),
            ...self::hiddenQuizzes($ids, []),
        ];
    }

    /**
     * @param  array<int, int>  $ids
     * @return list<string>
     */
    private static function quizzes(array $ids): array
    {
        return [self::deleted([
            'soal' => Question::whereIn('quiz_id', $ids)->count(),
            'percobaan siswa beserta nilainya' => QuizAttempt::whereIn('quiz_id', $ids)->count(),
        ])];
    }

    /**
     * @param  array<int, int>  $ids
     * @return list<string>
     */
    private static function students(array $ids): array
    {
        return [self::deleted([
            'progres :n lesson' => LessonProgress::whereIn('user_id', $ids)->count(),
            'percobaan kuis beserta nilainya' => QuizAttempt::whereIn('user_id', $ids)->count(),
        ])];
    }

    /**
     * @param  array<int, int>  $lessonIds
     * @return array<string, int>
     */
    private static function progress(array $lessonIds): array
    {
        return ['progres belajar :n siswa' => LessonProgress::whereIn('lesson_id', $lessonIds)->distinct()->count('user_id')];
    }

    /**
     * Kuis tidak ikut terhapus, tapi tanpa lesson dan unit siswa tidak bisa membukanya lagi.
     *
     * @param  array<int, int>  $lessonIds
     * @param  array<int, int>  $unitIds
     * @return list<string>
     */
    private static function hiddenQuizzes(array $lessonIds, array $unitIds): array
    {
        $count = Quiz::query()
            ->where(fn (Builder $q) => $q->whereIn('lesson_id', $lessonIds)->orWhereIn('unit_id', $unitIds))
            ->where(fn (Builder $q) => $q->whereNull('lesson_id')->orWhereIn('lesson_id', $lessonIds))
            ->where(fn (Builder $q) => $q->whereNull('unit_id')->orWhereIn('unit_id', $unitIds))
            ->count();

        return $count > 0
            ? ["{$count} kuis tidak lagi tampil untuk siswa sampai dipasang ke lesson atau unit lain."]
            : [];
    }

    /** @param  array<string, int>  $counts  nama data => jumlah; :n menandai letak angka, tanpa :n angka di depan */
    private static function deleted(array $counts): string
    {
        $parts = [];

        foreach (array_filter($counts) as $name => $count) {
            $parts[] = str_contains($name, ':n') ? str_replace(':n', (string) $count, $name) : "{$count} {$name}";
        }

        return $parts === []
            ? 'Tidak ada data lain yang ikut terhapus.'
            : 'Ikut terhapus permanen: '.implode(', ', $parts).'.';
    }
}
