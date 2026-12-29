<?php

namespace App\Models;

use App\Models\Concerns\HasOrder;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Str;

#[Fillable(['name', 'slug', 'description', 'order'])]
class Level extends Model
{
    use HasOrder;

    /**
     * Slug dibuat otomatis dari nama saat level dibuat, dan tidak berubah kalau nama diganti.
     * Seeder memakai slug sebagai penanda tetap supaya level tidak dibuat dua kali.
     */
    protected static function booted(): void
    {
        static::creating(function (Level $level): void {
            if (blank($level->slug)) {
                $level->slug = static::uniqueSlug((string) $level->name);
            }
        });

        // Lewat model, bukan cascade database, supaya berkas tiap lesson ikut dibersihkan.
        static::deleting(function (Level $level): void {
            $level->units()->get()->each->delete();
        });
    }

    public static function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'level';
        $slug = $base;

        for ($i = 2; static::where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }

    /** @return HasMany<Unit, $this> */
    public function units(): HasMany
    {
        return $this->hasMany(Unit::class)->orderBy('order');
    }

    /** @return HasManyThrough<Lesson, Unit, $this> */
    public function lessons(): HasManyThrough
    {
        return $this->hasManyThrough(Lesson::class, Unit::class);
    }

    /** @return HasMany<User, $this> */
    public function students(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
