<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Level;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Data awal untuk development. Semua akun memakai password: "password".
     */
    public function run(): void
    {
        $levels = collect([
            ['name' => 'Beginner', 'slug' => 'beginner', 'description' => 'Untuk pemula: kosakata dasar, perkenalan diri, dan kalimat sederhana sehari-hari.'],
            ['name' => 'Elementary', 'slug' => 'elementary', 'description' => 'Memperkuat tata bahasa dasar dan mulai bercerita tentang kegiatan sehari-hari.'],
            ['name' => 'Intermediate', 'slug' => 'intermediate', 'description' => 'Percakapan lebih lancar, membaca teks pendek, dan memahami audio yang lebih panjang.'],
        ])->map(fn (array $data, int $i) => Level::create([...$data, 'order' => $i + 1]));

        User::factory()->create([
            'name' => 'Admin KIB',
            'email' => 'admin@kib.test',
        ])->forceFill(['role' => Role::Admin])->save();

        User::factory()->create([
            'name' => 'Guru KIB',
            'email' => 'guru@kib.test',
        ])->forceFill(['role' => Role::Guru])->save();

        User::factory()->create([
            'name' => 'Siswa KIB',
            'email' => 'siswa@kib.test',
            'level_id' => $levels->first()->id,
        ]);

        $this->call(DemoContentSeeder::class);
    }
}
