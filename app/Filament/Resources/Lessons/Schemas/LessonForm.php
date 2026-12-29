<?php

namespace App\Filament\Resources\Lessons\Schemas;

use App\Enums\BlockType;
use App\Models\Quiz;
use App\Models\Unit;
use App\Support\ImageOptimizer;
use App\Support\LessonContent;
use Closure;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class LessonForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Section::make('Isi lesson')
                    ->description('Susun materi dengan menambah blok. Urutan bisa diubah dengan drag & drop.')
                    ->columnSpan(['lg' => 2])
                    ->schema([
                        TextInput::make('title')
                            ->label('Judul lesson')
                            ->required()
                            ->maxLength(150),
                        Textarea::make('summary')
                            ->label('Ringkasan singkat')
                            ->rows(2)
                            ->helperText('Tampil di daftar lesson siswa.'),
                        self::blocksBuilder(),
                    ]),

                Section::make('Pengaturan')
                    ->columnSpan(['lg' => 1])
                    ->schema([
                        Select::make('unit_id')
                            ->label('Unit')
                            ->relationship('unit', 'title', fn ($query) => $query->with('level')->orderBy('level_id')->orderBy('order'))
                            ->getOptionLabelFromRecordUsing(fn (Unit $record) => "{$record->level?->name} — {$record->title}")
                            ->default(fn () => request()->integer('unit') ?: null)
                            ->searchable()
                            ->preload()
                            ->required(),
                        Toggle::make('is_published')
                            ->label('Terbitkan untuk siswa')
                            ->helperText('Jika mati, lesson hanya terlihat oleh guru.'),
                    ]),
            ]);
    }

    private static function blocksBuilder(): Builder
    {
        return Builder::make('content_blocks')
            ->label('Blok konten')
            ->addActionLabel('Tambah blok')
            ->blockNumbers(false)
            ->collapsible()
            ->cloneable()
            ->reorderableWithDragAndDrop()
            ->blocks([
                Block::make(BlockType::Text->value)
                    ->label('Teks')
                    ->icon(Heroicon::OutlinedDocumentText)
                    ->schema([
                        RichEditor::make('body')
                            ->hiddenLabel()
                            ->required()
                            ->toolbarButtons([
                                ['bold', 'italic', 'underline', 'highlight'],
                                ['h2', 'h3', 'bulletList', 'orderedList', 'blockquote'],
                                ['link', 'table'],
                                ['undo', 'redo'],
                            ]),
                    ]),

                Block::make(BlockType::Image->value)
                    ->label('Gambar')
                    ->icon(Heroicon::OutlinedPhoto)
                    ->schema([
                        FileUpload::make('path')
                            ->label('Gambar')
                            ->image()
                            ->imageEditor()
                            ->disk('public')
                            ->directory('lessons/images')
                            ->maxSize(8192)
                            ->helperText('JPG/PNG/WebP, maks 8 MB. Otomatis diperkecil & diubah ke WebP supaya ringan di HP.')
                            ->automaticallyResizeImagesToWidth('1600')
                            ->automaticallyResizeImagesMode('contain')
                            ->automaticallyUpscaleImagesWhenResizing(false)
                            ->saveUploadedFileUsing(fn (TemporaryUploadedFile $file) => ImageOptimizer::storeAsWebp($file, 'lessons/images'))
                            ->required(),
                        TextInput::make('caption')
                            ->label('Keterangan (opsional)'),
                    ]),

                Block::make(BlockType::Video->value)
                    ->label('Video')
                    ->icon(Heroicon::OutlinedPlayCircle)
                    ->schema([
                        TextInput::make('url')
                            ->label('Link video')
                            ->url()
                            ->placeholder('https://www.youtube.com/watch?v=...')
                            ->helperText('YouTube (unlisted) atau Bunny Stream. Video tidak diunggah ke server.')
                            ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                                if (LessonContent::embedUrl((string) $value) === null) {
                                    $fail('Gunakan link satu video dari YouTube atau Bunny Stream, bukan playlist atau channel.');
                                }
                            })
                            ->required(),
                        TextInput::make('caption')
                            ->label('Keterangan (opsional)'),
                    ]),

                Block::make(BlockType::Audio->value)
                    ->label('Audio')
                    ->icon(Heroicon::OutlinedSpeakerWave)
                    ->schema([
                        FileUpload::make('path')
                            ->label('File audio')
                            ->disk('public')
                            ->directory('lessons/audio')
                            ->acceptedFileTypes(['audio/mpeg', 'audio/mp3', 'audio/ogg', 'audio/opus', 'audio/wav', 'audio/x-wav', 'audio/mp4', 'audio/x-m4a'])
                            ->maxSize(20480)
                            ->helperText('MP3/OGG/M4A, maks 20 MB. Disarankan dikompres 64–96 kbps.')
                            ->required(),
                        TextInput::make('title')
                            ->label('Judul (opsional)'),
                        Textarea::make('transcript')
                            ->label('Transkrip (opsional)')
                            ->rows(3),
                    ]),

                Block::make(BlockType::Vocabulary->value)
                    ->label('Kosakata & pelafalan')
                    ->icon(Heroicon::OutlinedLanguage)
                    ->schema([
                        TextInput::make('title')
                            ->label('Judul (opsional)')
                            ->placeholder('Kosakata')
                            ->maxLength(100),
                        Repeater::make('items')
                            ->label('Kata atau kalimat')
                            ->helperText('Siswa bisa mendengarkan pelafalan setiap kata dan contoh kalimatnya.')
                            ->addActionLabel('Tambah kata')
                            ->itemLabel(fn (array $state): ?string => $state['text'] ?? null)
                            ->collapsible()
                            ->cloneable()
                            ->minItems(1)
                            ->columns(2)
                            ->schema([
                                TextInput::make('text')
                                    ->label('Bahasa Inggris')
                                    ->required()
                                    ->maxLength(200),
                                TextInput::make('meaning')
                                    ->label('Arti')
                                    ->required()
                                    ->maxLength(200),
                                TextInput::make('phonetic')
                                    ->label('Cara baca (opsional)')
                                    ->placeholder('/həˈləʊ/')
                                    ->maxLength(200),
                                FileUpload::make('audio')
                                    ->label('Rekaman suara (opsional)')
                                    ->disk('public')
                                    ->directory('lessons/vocabulary')
                                    ->acceptedFileTypes(['audio/mpeg', 'audio/mp3', 'audio/ogg', 'audio/opus', 'audio/wav', 'audio/x-wav', 'audio/mp4', 'audio/x-m4a'])
                                    ->maxSize(5120)
                                    ->helperText('Kosongkan untuk memakai suara otomatis.'),
                                TextInput::make('example')
                                    ->label('Contoh kalimat (opsional)')
                                    ->maxLength(300),
                                TextInput::make('example_meaning')
                                    ->label('Arti contoh kalimat (opsional)')
                                    ->maxLength(300),
                            ]),
                    ]),

                Block::make(BlockType::Pdf->value)
                    ->label('File PDF')
                    ->icon(Heroicon::OutlinedDocumentArrowDown)
                    ->schema([
                        FileUpload::make('path')
                            ->label('File PDF')
                            ->disk('local') // privat: hanya bisa dibuka lewat route learn.pdf (wajib login)
                            ->visibility('private')
                            ->directory('lessons/pdf')
                            ->acceptedFileTypes(['application/pdf'])
                            ->maxSize(20480)
                            ->storeFileNamesIn('original_name') // nama file acak, nama asli disimpan terpisah
                            ->required(),
                        Hidden::make('original_name'),
                        TextInput::make('title')
                            ->label('Judul file')
                            ->helperText('Ditampilkan langsung di halaman lesson. Siswa juga bisa mengunduhnya.'),
                    ]),

                Block::make(BlockType::Quiz->value)
                    ->label('Kuis')
                    ->icon(Heroicon::OutlinedQuestionMarkCircle)
                    ->schema([
                        Select::make('quiz_id')
                            ->label('Pilih kuis')
                            ->options(fn () => Quiz::query()->orderBy('title')->pluck('title', 'id'))
                            ->searchable()
                            ->helperText('Kuis dibuat di menu Kuis.')
                            ->required(),
                    ]),
            ]);
    }
}
