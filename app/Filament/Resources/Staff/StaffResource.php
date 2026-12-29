<?php

namespace App\Filament\Resources\Staff;

use App\Enums\Role;
use App\Filament\Resources\Staff\Pages\CreateStaff;
use App\Filament\Resources\Staff\Pages\EditStaff;
use App\Filament\Resources\Staff\Pages\ListStaff;
use App\Filament\Resources\Students\Schemas\StudentForm;
use App\Models\User;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/** Akun guru & admin. Hanya admin yang boleh mengelola. */
class StaffResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $slug = 'staff';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static string|UnitEnum|null $navigationGroup = 'Siswa & Kelas';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Guru & Admin';

    protected static ?string $modelLabel = 'Guru/Admin';

    protected static ?string $pluralModelLabel = 'Guru & Admin';

    protected static ?string $recordTitleAttribute = 'name';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    /** Akun sendiri tidak boleh dihapus, jadi selalu tersisa minimal satu admin. */
    public static function getDeleteAuthorizationResponse(Model $record): Response
    {
        return static::canAccess() && ! $record->is(auth()->user())
            ? Response::allow()
            : Response::deny();
    }

    /** @return Builder<User> */
    public static function getEloquentQuery(): Builder
    {
        return User::query()->whereIn('role', [Role::Guru, Role::Admin]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('name')
                        ->label('Nama lengkap')
                        ->required()
                        ->maxLength(255),
                    TextInput::make('email')
                        ->email()
                        ->required()
                        ->maxLength(255)
                        ->unique('users', 'email', ignoreRecord: true),
                    Select::make('role')
                        ->label('Peran')
                        ->options([
                            Role::Guru->value => Role::Guru->label(),
                            Role::Admin->value => Role::Admin->label(),
                        ])
                        ->default(Role::Guru->value)
                        ->selectablePlaceholder(false)
                        ->disabled(fn (?User $record) => $record?->is(auth()->user()))
                        ->helperText(fn (?User $record) => $record?->is(auth()->user())
                            ? 'Kamu tidak bisa mengubah peran akunmu sendiri.'
                            : 'Admin bisa mengelola akun guru & admin lain.')
                        ->required(),
                    StudentForm::passwordField(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount('teachingClassrooms'))
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')
                    ->label('Nama')
                    ->weight('semibold')
                    ->description(fn ($record) => $record->email)
                    ->searchable(['name', 'email']),
                TextColumn::make('role')
                    ->label('Peran')
                    ->badge()
                    ->formatStateUsing(fn (Role $state) => $state->label())
                    ->color(fn (Role $state) => $state === Role::Admin ? 'warning' : 'info'),
                TextColumn::make('teaching_classrooms_count')
                    ->label('Kelas diajar')
                    ->badge()
                    ->color('gray'),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStaff::route('/'),
            'create' => CreateStaff::route('/create'),
            'edit' => EditStaff::route('/{record}/edit'),
        ];
    }
}
