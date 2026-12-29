<?php

namespace App\Models;

use App\Models\Concerns\HasOrder;
use App\Support\LessonFiles;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['unit_id', 'title', 'summary', 'order', 'is_published'])]
class Lesson extends Model
{
    use HasOrder;

    protected string $orderScope = 'unit_id';

    protected function casts(): array
    {
        return ['is_published' => 'boolean'];
    }

    protected static function booted(): void
    {
        // Blok ikut terhapus oleh database, jadi isinya dibaca dulu supaya berkasnya bisa dibersihkan.
        static::deleting(function (Lesson $lesson): void {
            $lesson->load('blocks');
        });

        static::deleted(function (Lesson $lesson): void {
            LessonFiles::deleteUnused($lesson->blocks);
        });
    }

    /** @param Builder<Lesson> $query */
    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true);
    }

    /** @return BelongsTo<Unit, $this> */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    /** @return HasMany<LessonBlock, $this> */
    public function blocks(): HasMany
    {
        return $this->hasMany(LessonBlock::class)->orderBy('order');
    }

    /**
     * Blok dalam format field Builder Filament: [['type' => ..., 'data' => [...]], ...].
     *
     * @return list<array{type: string, data: array<string, mixed>}>
     */
    public function blocksForBuilder(): array
    {
        return array_values($this->blocks()->get()
            ->map(fn (LessonBlock $block) => [
                'type' => $block->type->value,
                'data' => $block->content ?? [],
            ])
            ->all());
    }

    /**
     * Simpan ulang semua blok sesuai urutan dari Builder. Blok yang berkas atau isinya tidak berubah
     * tetap memakai id lama, supaya link PDF yang sudah dibagikan tidak mati setiap lesson disimpan.
     *
     * @param  array<array-key, array{type: string, data?: array<string, mixed>}>  $items
     */
    public function syncBlocks(array $items): void
    {
        $this->getConnection()->transaction(function () use ($items) {
            $old = $this->blocks()->get();

            foreach (array_values($items) as $i => $item) {
                $content = $item['data'] ?? [];

                $key = $old->search(fn (LessonBlock $block) => $block->type->value === $item['type']
                    && (isset($content['path'])
                        ? ($block->content['path'] ?? null) === $content['path']
                        : $block->content == $content));

                $block = $key === false ? $this->blocks()->make() : $old->pull($key);
                $block->fill(['type' => $item['type'], 'content' => $content, 'order' => $i + 1])->save();
            }

            $this->blocks()->whereKey($old->modelKeys())->delete();
        });

        $this->unsetRelation('blocks');
    }

    /** @return HasMany<Quiz, $this> */
    public function quizzes(): HasMany
    {
        return $this->hasMany(Quiz::class);
    }

    /** @return HasMany<LessonProgress, $this> */
    public function progress(): HasMany
    {
        return $this->hasMany(LessonProgress::class);
    }
}
