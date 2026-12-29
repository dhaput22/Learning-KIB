<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Kuis menempel ke lesson ATAU unit, jadi keduanya boleh kosong.
 *
 * @property-read Lesson|null $lesson
 * @property-read Unit|null $unit
 */
#[Fillable(['lesson_id', 'unit_id', 'title', 'time_limit', 'passing_score', 'is_published'])]
class Quiz extends Model
{
    protected function casts(): array
    {
        return ['is_published' => 'boolean'];
    }

    /** Siswa hanya bisa membuka kuis yang terpasang di lesson atau unit. */
    public function hasPlacement(): bool
    {
        return $this->lesson_id !== null || $this->unit_id !== null;
    }

    /** @return BelongsTo<Lesson, $this> */
    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    /** @return BelongsTo<Unit, $this> */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    /** @return HasMany<Question, $this> */
    public function questions(): HasMany
    {
        return $this->hasMany(Question::class)->orderBy('order');
    }

    /** @return HasMany<QuizAttempt, $this> */
    public function attempts(): HasMany
    {
        return $this->hasMany(QuizAttempt::class);
    }
}
