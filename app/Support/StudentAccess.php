<?php

namespace App\Support;

use App\Models\Lesson;
use App\Models\Quiz;
use App\Models\Unit;
use App\Models\User;

/**
 * Aturan siapa boleh melihat materi di halaman siswa.
 * Siswa: hanya level-nya sendiri & yang sudah diterbitkan. Guru/admin: semua (mode pratinjau).
 */
class StudentAccess
{
    public static function isStaff(User $user): bool
    {
        return $user->isAdmin() || $user->isGuru();
    }

    public static function canViewUnit(User $user, Unit $unit): bool
    {
        return self::isStaff($user)
            || ($user->level_id !== null && $unit->level_id === $user->level_id);
    }

    public static function canViewLesson(User $user, Lesson $lesson): bool
    {
        return self::isStaff($user)
            || ($lesson->is_published && self::canViewUnit($user, $lesson->unit));
    }

    /** Siswa baru boleh melihat kunci setelah mengerjakan kuisnya minimal sekali. */
    public static function canSeeAnswerKey(User $user, Quiz $quiz): bool
    {
        return self::isStaff($user)
            || $quiz->attempts()->where('user_id', $user->id)->whereNotNull('finished_at')->exists();
    }

    public static function canViewQuiz(User $user, Quiz $quiz): bool
    {
        if (self::isStaff($user)) {
            return true;
        }

        if (! $quiz->is_published) {
            return false;
        }

        return match (true) {
            $quiz->lesson !== null => self::canViewLesson($user, $quiz->lesson),
            $quiz->unit !== null => self::canViewUnit($user, $quiz->unit),
            default => false,
        };
    }
}
