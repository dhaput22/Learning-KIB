<?php

namespace App\Models;

use App\Enums\BlockType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property array<string, mixed>|null $content isi blok, bentuknya tergantung $type
 */
#[Fillable(['lesson_id', 'type', 'content', 'order'])]
class LessonBlock extends Model
{
    protected function casts(): array
    {
        return [
            'type' => BlockType::class,
            'content' => 'array',
        ];
    }

    /** @return BelongsTo<Lesson, $this> */
    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }
}
