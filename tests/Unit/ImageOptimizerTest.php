<?php

namespace Tests\Unit;

use App\Support\ImageOptimizer;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImageOptimizerTest extends TestCase
{
    public function test_large_jpeg_is_resized_and_stored_as_webp(): void
    {
        Storage::fake('public');
        $file = UploadedFile::fake()->image('photo.jpg', 3000, 2000);

        $path = ImageOptimizer::storeAsWebp($file, 'lessons/images');

        $this->assertStringEndsWith('.webp', $path);
        Storage::disk('public')->assertExists($path);
        [$width, $height, $type] = getimagesizefromstring(Storage::disk('public')->get($path));
        $this->assertSame(ImageOptimizer::MAX_WIDTH, $width);
        $this->assertEqualsWithDelta(1067, $height, 1);
        $this->assertSame(IMAGETYPE_WEBP, $type);
    }

    public function test_gif_is_kept_as_is(): void
    {
        Storage::fake('public');
        $file = UploadedFile::fake()->image('anim.gif', 100, 100);

        $path = ImageOptimizer::storeAsWebp($file, 'lessons/images');

        $this->assertStringEndsWith('.gif', $path);
    }
}
