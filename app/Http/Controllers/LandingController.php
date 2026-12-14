<?php

namespace App\Http\Controllers;

use App\Models\Level;
use Inertia\Inertia;
use Inertia\Response;

class LandingController extends Controller
{
    public function __invoke(): Response
    {
        $levels = Level::query()
            ->orderBy('order')
            ->withCount([
                'units' => fn ($q) => $q->whereHas('lessons', fn ($l) => $l->where('is_published', true)),
                'lessons' => fn ($q) => $q->where('lessons.is_published', true),
            ])
            ->get(['id', 'name', 'description'])
            ->map(fn (Level $level) => [
                'id' => $level->id,
                'name' => $level->name,
                'description' => $level->description,
                'units' => $level->units_count,
                'lessons' => $level->lessons_count,
            ]);

        return Inertia::render('welcome', [
            'levels' => $levels,
        ]);
    }
}
