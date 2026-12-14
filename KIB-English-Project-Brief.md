# KIB English Learning Platform — Project Brief

> Rangkuman diskusi perencanaan (Desember 2026). Dokumen ini dipakai sebagai konteks awal saat pengembangan di Claude Code. Bisa disalin menjadi `CLAUDE.md` di root project.

---

## 1. Latar Belakang

- **Client:** KIB (tempat les bahasa Inggris), diwakili guru pengajar.
- **Developer:** Dafa (Laravel/PHP, sedang belajar React.js).
- **Kebutuhan:** Website/aplikasi media belajar bahasa Inggris yang menyimpan **semua materi pembelajaran guru**, tidak hanya terpaku pada buku. Guru bisa menyusun materi dari buku, catatan sendiri, video, audio, gambar, dan latihan soal dalam satu tempat.
- **Akan dipakai sungguhan** oleh siswa KIB, sehingga harus mudah dipakai, ringan, ramah di HP, dan fiturnya tidak membebani aplikasi.

---

## 2. Keputusan Teknis (Final)

| Bagian            | Pilihan                                                                                              |
| ----------------- | ---------------------------------------------------------------------------------------------------- |
| Backend           | **Laravel** (versi terbaru)                                                                          |
| Panel admin/guru  | **Filament** (versi terbaru, Tailwind v4) dengan custom theme KIB + animasi ringan                   |
| Halaman siswa     | **Inertia.js + React** (starter kit React resmi Laravel, TypeScript)                                 |
| Komponen UI siswa | **shadcn/ui** + Tailwind CSS                                                                         |
| Ikon              | lucide-react                                                                                         |
| Animasi siswa     | **Motion** (dulu Framer Motion), @formkit/auto-animate, canvas-confetti / lottie-react (lazy import) |
| Database          | MySQL                                                                                                |
| Cache & queue     | Redis (boleh database driver di awal)                                                                |
| Role & permission | spatie/laravel-permission (atau kolom `role` sederhana)                                              |
| Media/file        | spatie/laravel-medialibrary                                                                          |
| Video             | YouTube unlisted atau Bunny Stream (**tidak** disimpan di server sendiri)                            |
| Versi HP          | **PWA** (vite-plugin-pwa)                                                                            |
| Hosting           | VPS kecil (RAM ±2 GB), Nginx, PHP-FPM, OPcache                                                       |

### Alasan pemilihan

- Filament mempercepat pembuatan CRUD admin (tabel, form, filter, upload) sehingga waktu bisa difokuskan ke halaman siswa.
- React di sisi siswa membuat kuis, flashcard, dan audio berjalan langsung di browser, sehingga feedback instan walau sinyal lemah. Sekaligus menjadi sarana belajar React dan nilai portofolio, serta membuka jalan ke React Native jika nanti dibutuhkan aplikasi Play Store.
- Inertia menghubungkan Laravel dan React tanpa perlu membuat REST API terpisah. Auth, session, dan validasi tetap ditangani Laravel.

### Alternatif yang sudah dipertimbangkan (tidak dipilih)

- **Livewire + Alpine (TALL):** paling cepat selesai, tapi interaksi kompleks lebih repot dan banyak request ke server. Tetap jadi cadangan jika timeline sangat mepet.
- **Vue + Inertia:** lebih mudah dipelajari, tapi Dafa sedang belajar React.
- **Svelte:** tidak ada starter kit resmi Laravel, komunitas kecil.
- **Full custom tanpa Filament:** pengerjaan 2–3x lebih lama.

---

## 3. Arsitektur

```
Laravel (satu project)
├── /admin/*   → Filament (role: admin, guru)
└── /*         → Inertia + React (role: siswa)
```

- Siswa **tidak boleh** masuk `/admin`. Implementasikan `FilamentUser::canAccessPanel()` di model `User`:

```php
public function canAccessPanel(Panel $panel): bool
{
    return in_array($this->role, ['admin', 'guru']);
}
```

- Contoh alur Inertia:

```php
// app/Http/Controllers/LessonController.php
public function show(Lesson $lesson)
{
    return Inertia::render('Lessons/Show', [
        'lesson' => $lesson->load('blocks'),
        'progress' => auth()->user()->progressFor($lesson),
    ]);
}
```

```tsx
// resources/js/pages/Lessons/Show.tsx
export default function Show({ lesson, progress }) {
    return <h1>{lesson.title}</h1>;
}
```

- Aset Vite dipisah: entry React untuk siswa, dan `theme.css` Filament untuk admin.

### Setup awal

```bash
laravel new kib-english              # pilih starter kit React
cd kib-english
composer require filament/filament
php artisan filament:install --panels
php artisan make:filament-theme      # lalu daftarkan theme.css di vite.config.js
```

---

## 4. Struktur Materi

Kunci supaya tidak terpaku pada buku:

```
Level / Kelas
└── Unit
    └── Lesson
        └── Blok konten (urutan bebas, bisa drag & drop)
            ├── Teks (rich text)
            ├── Gambar
            ├── Video (embed YouTube / Bunny)
            ├── Audio
            ├── File PDF
            └── Latihan / kuis
```

Di Filament, editor blok dibuat dengan field **Builder**.

### Draft skema database (boleh disesuaikan)

| Tabel                                   | Kolom utama                                                                                                                                   |
| --------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------- |
| `users`                                 | name, email, password, role (`admin`/`guru`/`siswa`), level_id (nullable)                                                                     |
| `levels`                                | name, slug, description, order                                                                                                                |
| `units`                                 | level_id, title, description, order                                                                                                           |
| `lessons`                               | unit_id, title, summary, order, is_published                                                                                                  |
| `lesson_blocks`                         | lesson_id, type, content (json), order                                                                                                        |
| `classrooms`                            | name, level_id, guru_id                                                                                                                       |
| `classroom_user`                        | classroom_id, user_id                                                                                                                         |
| `quizzes`                               | lesson_id (nullable), unit_id (nullable), title, time_limit, passing_score                                                                    |
| `questions`                             | quiz_id, type (`multiple_choice`/`fill_blank`/`true_false`/`matching`/`listening`), prompt, options (json), answer (json), explanation, order |
| `quiz_attempts`                         | quiz_id, user_id, score, started_at, finished_at                                                                                              |
| `attempt_answers`                       | quiz_attempt_id, question_id, answer (json), is_correct                                                                                       |
| `lesson_progress`                       | user_id, lesson_id, completed_at                                                                                                              |
| `media`                                 | (spatie/laravel-medialibrary)                                                                                                                 |
| **Tahap 2:** `vocabularies`             | unit_id, word, meaning, example, audio                                                                                                        |
| **Tahap 2:** `submissions`              | user_id, lesson_id, type (`speaking`/`writing`), content/file, score, feedback, graded_by                                                     |
| **Tahap 2:** `announcements`            | title, body, classroom_id (nullable), published_at                                                                                            |
| **Tahap 2:** `settings` / feature flags | key, value                                                                                                                                    |

---

## 5. Fitur

### MVP (versi pertama)

**Panel guru (Filament)**

- CRUD level, unit, lesson dengan editor blok (Builder)
- Upload audio, PDF, gambar; embed video
- Bank soal & kuis: pilihan ganda, isian, benar/salah, menjodohkan
- Kelola siswa & kelas (siswa hanya melihat materi level-nya)
- Rekap nilai kuis per siswa
- Preview lesson seperti tampilan siswa
- Urutan lesson/blok dengan drag & drop

**Halaman siswa (React)**

- Login & dashboard dengan tombol besar **"Lanjutkan belajar"**
- Daftar level → unit → lesson
- Membaca/menonton/mendengar materi, progres tersimpan otomatis
- Mengerjakan kuis, nilai & pembahasan langsung muncul
- Progres per unit

### Tahap 2 (nilai tambah)

- Vocabulary/flashcard per unit (dengan audio pengucapan)
- Listening practice (audio + soal)
- Speaking: rekam suara di browser (MediaRecorder API), guru menilai & memberi komentar
- Writing task dengan feedback guru
- Pengumuman & jadwal kelas
- Rapor/sertifikat PDF per level (lewat queue)
- Gamifikasi ringan: streak, poin
- Feature toggle dari panel admin untuk menyalakan/mematikan fitur tambahan

---

## 6. Tema & Tampilan

### Design system (tentukan sebelum coding)

- Warna utama & sekunder KIB (**menunggu logo dan warna asli dari client**; placeholder sementara `#1D4ED8`)
- Font: Plus Jakarta Sans (atau Poppins)
- Gaya kartu, tombol, radius, bayangan dipakai sama di admin dan siswa supaya terasa satu aplikasi

### Filament: konfigurasi panel

```php
use Filament\Support\Colors\Color;

return $panel
    ->default()->id('admin')->path('admin')
    ->login()
    ->brandName('KIB English')
    ->brandLogo(asset('images/kib-logo.svg'))
    ->brandLogoHeight('2.5rem')
    ->favicon(asset('images/favicon.png'))
    ->colors([
        'primary' => Color::hex('#1D4ED8'), // ganti dengan warna KIB
    ])
    ->font('Plus Jakarta Sans')
    ->sidebarCollapsibleOnDesktop()
    ->spa()
    ->viteTheme('resources/css/filament/admin/theme.css');
```

### Filament: animasi ringan (tambahkan di bawah baris bawaan `theme.css`)

```css
@keyframes kib-fade-up {
    from {
        opacity: 0;
        transform: translateY(12px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}
.fi-section,
.fi-ta,
.fi-wi-stats-overview-stat {
    animation: kib-fade-up 0.45s ease-out both;
}
.fi-wi-stats-overview-stat:nth-child(2) {
    animation-delay: 0.08s;
}
.fi-wi-stats-overview-stat:nth-child(3) {
    animation-delay: 0.16s;
}
.fi-wi-stats-overview-stat:nth-child(4) {
    animation-delay: 0.24s;
}

.fi-wi-stats-overview-stat {
    transition:
        transform 0.2s,
        box-shadow 0.2s;
}
.fi-wi-stats-overview-stat:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 24px -8px rgb(0 0 0 / 0.15);
}

.fi-sidebar-item a {
    transition: transform 0.15s ease;
}
.fi-sidebar-item a:hover {
    transform: translateX(4px);
}

.fi-btn {
    transition: transform 0.15s ease;
}
.fi-btn:active {
    transform: scale(0.97);
}

.fi-simple-layout {
    background: linear-gradient(135deg, #eff6ff 0%, #ffffff 60%);
}

@media (prefers-reduced-motion: reduce) {
    *,
    *::before,
    *::after {
        animation: none !important;
        transition: none !important;
    }
}
```

> Nama class Filament bisa sedikit berbeda antarversi. Cek lewat Inspect Element jika ada animasi yang tidak jalan.

### Opsi kustomisasi Filament lain

- Custom page dengan Blade view sendiri untuk halaman yang sering dibuka guru (dashboard, lesson builder + preview, penilaian speaking/writing)
- Render hooks untuk menyisipkan elemen di header/sidebar/footer
- Halaman login custom sesuai identitas KIB

---

## 7. Pedoman Performa (wajib)

- Video **tidak** di server sendiri (YouTube unlisted / Bunny Stream)
- Audio dikompres ke MP3/Opus 64–96 kbps; gambar WebP + `loading="lazy"`
- Code splitting per halaman (sudah bawaan Inertia starter kit)
- Library berat (confetti, Lottie) dimuat dengan dynamic `import()` hanya saat dibutuhkan
- Eager loading (`with()`) untuk hindari N+1; pagination untuk daftar panjang
- Cache untuk data yang jarang berubah (daftar level/unit/lesson)
- Pekerjaan berat lewat queue (PDF rapor, email, proses rekaman)
- Animasi hanya `transform` & `opacity`, durasi 150–300 ms, secukupnya
- PWA dengan cache aset statis
- Produksi: OPcache aktif, `php artisan optimize`, queue worker (Supervisor)
- Target **Lighthouse mobile ≥ 90**
- Development: Laravel Debugbar / Telescope untuk memantau query lambat

## 8. Pedoman UX

**Siswa**

- Mobile-first, navigasi bawah seperti aplikasi
- Maksimal 2–3 ketukan dari dashboard ke materi
- Feedback jawaban instan (benar/salah + pembahasan)
- Progres tersimpan otomatis (tanpa tombol simpan)
- Font minimal 16 px, tombol cukup besar untuk jari

**Guru**

- Form sesingkat mungkin; field jarang dipakai disembunyikan di bagian "lanjutan"
- Preview materi sesuai tampilan siswa
- Drag & drop untuk urutan dan upload

---

## 9. Rencana Pengerjaan

1. Kumpulkan jawaban client (lihat bagian 10) + logo & warna KIB
2. Tentukan design system (warna, font, komponen)
3. Setup project: Laravel + React starter kit + Filament + custom theme
4. Migrasi & model sesuai skema
5. Panel guru: level, unit, lesson (Builder), media, kuis & soal, siswa & kelas
6. Halaman siswa: dashboard, daftar materi, halaman lesson, kuis, progres
7. PWA + optimasi performa
8. Uji coba dengan guru + 5–10 siswa selama 1–2 minggu
9. Perbaikan, lalu rilis ke semua siswa
10. Tahap 2: fitur tambahan sesuai kebutuhan nyata

> Karena masih belajar React, kerjakan halaman siswa bertahap (daftar materi → isi lesson → kuis), baru kemudian flashcard, speaking, dan animasi. Jangan menjanjikan semua fitur di awal ke client.

---

## 10. Pertanyaan untuk Client (belum terjawab)

1. Website khusus siswa KIB (pakai login), atau sebagian materi dibuka untuk umum sebagai promosi?
2. Perkiraan jumlah siswa? Hanya satu guru yang mengisi materi atau beberapa?
3. Materi apa saja yang sudah ada dan formatnya (PDF, Word, video, audio)?
4. Siswa daftar sendiri secara online atau akun dibuatkan admin? Perlu fitur pembayaran?
5. Siapa yang menanggung hosting & domain? Berapa budget dan deadline?
6. Logo dan warna resmi KIB?

**Catatan hak cipta:** jika materi berasal dari buku terbitan, sebaiknya isi buku tidak di-upload utuh. Lebih aman guru menulis ulang ringkasan dan latihannya sendiri.
