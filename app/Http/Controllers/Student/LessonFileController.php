<?php

namespace App\Http\Controllers\Student;

use App\Enums\BlockType;
use App\Http\Controllers\Controller;
use App\Models\Lesson;
use App\Models\LessonBlock;
use App\Support\LessonContent;
use App\Support\StudentAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * File PDF materi disimpan privat; hanya bisa dibuka pengguna yang boleh melihat lesson-nya.
 */
class LessonFileController extends Controller
{
    public function pdf(Request $request, Lesson $lesson, LessonBlock $block): BinaryFileResponse
    {
        abort_unless($block->lesson_id === $lesson->id && $block->type === BlockType::Pdf, 404);

        $lesson->load('unit');
        abort_unless(StudentAccess::canViewLesson($request->user(), $lesson), 404);

        $path = LessonContent::pdfFilePath($block->content['path'] ?? null);
        abort_if($path === null, 404);

        $name = Str::slug(LessonContent::pdfTitle($block->content ?? [])) ?: 'materi';
        $disposition = $request->boolean('download') ? 'attachment' : 'inline';

        return response()->file($path, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "{$disposition}; filename=\"{$name}.pdf\"",
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
