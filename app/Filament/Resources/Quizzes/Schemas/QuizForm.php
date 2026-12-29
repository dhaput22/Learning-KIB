<?php

namespace App\Filament\Resources\Quizzes\Schemas;

use App\Enums\QuestionType;
use App\Models\Lesson;
use App\Models\Unit;
use App\Support\QuestionData;
use Closure;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class QuizForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Section::make('Soal')
                    ->description('Tambah soal, ubah urutan dengan drag & drop. Kunci jawaban tidak pernah dikirim ke siswa sebelum menjawab.')
                    ->columnSpan(['lg' => 2])
                    ->schema([
                        TextInput::make('title')
                            ->label('Judul kuis')
                            ->required()
                            ->maxLength(150),
                        self::questionsRepeater(),
                    ]),

                Section::make('Pengaturan')
                    ->columnSpan(['lg' => 1])
                    ->schema([
                        Select::make('lesson_id')
                            ->label('Lesson (opsional)')
                            ->relationship('lesson', 'title', fn ($query) => $query->with('unit')->orderBy('unit_id')->orderBy('order'))
                            ->getOptionLabelFromRecordUsing(fn (Lesson $record) => "{$record->unit?->title} — {$record->title}")
                            ->searchable()
                            ->preload(),
                        Select::make('unit_id')
                            ->label('Unit (opsional)')
                            ->relationship('unit', 'title', fn ($query) => $query->with('level')->orderBy('level_id')->orderBy('order'))
                            ->getOptionLabelFromRecordUsing(fn (Unit $record) => "{$record->level?->name} — {$record->title}")
                            ->helperText('Isi unit untuk kuis ujian akhir unit.')
                            ->searchable()
                            ->preload(),
                        Grid::make(['default' => 1, 'sm' => 2, 'lg' => 1, 'xl' => 2])->schema([
                            TextInput::make('passing_score')
                                ->label('Nilai lulus')
                                ->numeric()
                                ->minValue(0)
                                ->maxValue(100)
                                ->default(70)
                                ->suffix('%')
                                ->required(),
                            TextInput::make('time_limit')
                                ->label('Batas waktu')
                                ->numeric()
                                ->minValue(1)
                                ->suffix('menit')
                                ->placeholder('Tanpa batas'),
                        ]),
                        Toggle::make('is_published')
                            ->label('Terbitkan untuk siswa')
                            ->rule(fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                                if ($value && blank($get('lesson_id')) && blank($get('unit_id'))) {
                                    $fail('Pilih lesson atau unit dulu. Tanpa itu siswa tidak bisa membuka kuis ini.');
                                }
                            }),
                    ]),
            ]);
    }

    private static function questionsRepeater(): Repeater
    {
        return Repeater::make('questions')
            ->label('Daftar soal')
            ->relationship(
                'questions',
                modifyRecordsUsing: fn ($records) => $records->each->makeVisible('answer'),
            )
            ->orderColumn('order')
            ->mutateRelationshipDataBeforeFillUsing(fn (array $data) => QuestionData::toForm($data))
            ->mutateRelationshipDataBeforeCreateUsing(fn (array $data) => QuestionData::toStorage($data))
            ->mutateRelationshipDataBeforeSaveUsing(fn (array $data) => QuestionData::toStorage($data))
            ->addActionLabel('Tambah soal')
            ->itemLabel(fn (array $state) => self::itemLabel($state))
            ->collapsible()
            ->cloneable()
            ->reorderableWithDragAndDrop()
            ->minItems(1)
            ->defaultItems(0)
            ->schema([
                Select::make('type')
                    ->label('Tipe soal')
                    ->options(QuestionType::options())
                    ->default(QuestionType::MultipleChoice->value)
                    ->selectablePlaceholder(false)
                    ->live()
                    ->required(),

                Textarea::make('prompt')
                    ->label('Pertanyaan')
                    ->rows(2)
                    ->helperText(fn (Get $get) => self::is($get, QuestionType::FillBlank)
                        ? 'Tulis ___ (tiga garis bawah) di tempat yang harus diisi siswa.'
                        : null)
                    ->required(),

                FileUpload::make('audio')
                    ->label('Audio listening')
                    ->disk('public')
                    ->directory('quizzes/audio')
                    ->acceptedFileTypes(['audio/mpeg', 'audio/mp3', 'audio/ogg', 'audio/opus', 'audio/wav', 'audio/x-wav', 'audio/mp4', 'audio/x-m4a'])
                    ->maxSize(20480)
                    ->visible(fn (Get $get) => self::is($get, QuestionType::Listening))
                    ->required(),

                Repeater::make('choices')
                    ->label('Pilihan jawaban')
                    ->helperText('Tandai tepat satu jawaban yang benar.')
                    ->visible(fn (Get $get) => self::is($get, QuestionType::MultipleChoice, QuestionType::Listening))
                    ->schema([
                        TextInput::make('text')
                            ->hiddenLabel()
                            ->placeholder('Teks pilihan')
                            ->required()
                            ->columnSpan(3),
                        Toggle::make('is_correct')
                            ->label('Benar')
                            ->inline(false)
                            ->columnSpan(1),
                    ])
                    ->columns(4)
                    ->defaultItems(4)
                    ->minItems(2)
                    ->maxItems(6)
                    ->addActionLabel('Tambah pilihan')
                    ->reorderable()
                    ->rule(fn () => function (string $attribute, mixed $value, Closure $fail) {
                        $correct = collect(is_array($value) ? $value : [])->filter(fn ($c) => (bool) ($c['is_correct'] ?? false))->count();
                        if ($correct !== 1) {
                            $fail('Tandai tepat satu pilihan sebagai jawaban benar.');
                        }
                    }),

                ToggleButtons::make('tf_answer')
                    ->label('Jawaban benar')
                    ->boolean('Benar (True)', 'Salah (False)')
                    ->inline()
                    ->visible(fn (Get $get) => self::is($get, QuestionType::TrueFalse))
                    ->required(),

                TagsInput::make('accepted')
                    ->label('Jawaban yang diterima')
                    ->placeholder('Ketik lalu Enter')
                    ->helperText('Boleh lebih dari satu. Huruf besar/kecil & tanda baca di akhir diabaikan.')
                    ->visible(fn (Get $get) => self::is($get, QuestionType::FillBlank))
                    ->required(),

                Repeater::make('pairs')
                    ->label('Pasangan')
                    ->helperText('Siswa akan menjodohkan kolom kiri dengan kolom kanan (diacak).')
                    ->visible(fn (Get $get) => self::is($get, QuestionType::Matching))
                    ->schema([
                        TextInput::make('left')->hiddenLabel()->placeholder('Kiri, mis. apple')->required(),
                        TextInput::make('right')->hiddenLabel()->placeholder('Kanan, mis. apel')->required(),
                    ])
                    ->columns(2)
                    ->defaultItems(3)
                    ->minItems(2)
                    ->maxItems(10)
                    ->addActionLabel('Tambah pasangan'),

                Textarea::make('explanation')
                    ->label('Pembahasan (opsional)')
                    ->helperText('Ditampilkan ke siswa setelah menjawab.')
                    ->rows(2),
            ]);
    }

    private static function is(Get $get, QuestionType ...$types): bool
    {
        $type = $get('type');
        $value = $type instanceof QuestionType ? $type->value : $type;

        return in_array($value, array_map(fn (QuestionType $t) => $t->value, $types), true);
    }

    /** @param  array<string, mixed>  $state */
    private static function itemLabel(array $state): string
    {
        $type = QuestionType::tryFrom((string) (($state['type'] ?? null) instanceof QuestionType ? $state['type']->value : ($state['type'] ?? '')));
        $prompt = Str::limit(trim((string) ($state['prompt'] ?? '')), 60);

        return trim(($type ? "[{$type->label()}] " : '').$prompt) ?: 'Soal baru';
    }
}
