<?php

namespace App\Models;

use App\Models\Concerns\HasOrder;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['level_id', 'title', 'description', 'order'])]
class Unit extends Model
{
    use HasOrder;

    protected string $orderScope = 'level_id';

    protected static function booted(): void
    {
        // Lewat model, bukan cascade database, supaya berkas tiap lesson ikut dibersihkan.
        static::deleting(function (Unit $unit): void {
            $unit->lessons()->get()->each->delete();
        });
    }

    /** @return BelongsTo<Level, $this> */
    public function level(): BelongsTo
    {
        return $this->belongsTo(Level::class);
    }

    /** @return HasMany<Lesson, $this> */
    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class)->orderBy('order');
    }

    /** @return HasMany<Quiz, $this> */
    public function quizzes(): HasMany
    {
        return $this->hasMany(Quiz::class);
    }
}
