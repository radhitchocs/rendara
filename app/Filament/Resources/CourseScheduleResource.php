<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\RoleAccess;
use App\Filament\Imports\CourseScheduleImporter;
use App\Filament\Resources\CourseScheduleResource\Pages;
use App\Models\CourseSchedule;
use App\Models\Semester;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

/** Jadwal kuliah mingguan; trigger database membentangkannya ke slot nyata (generate_series). */
class CourseScheduleResource extends Resource
{
    use RoleAccess;

    protected static ?string $model = CourseSchedule::class;

    protected static ?string $navigationIcon = 'heroicon-o-clock';

    protected static ?string $navigationGroup = 'Akademik';

    protected static ?string $modelLabel = 'Jadwal kuliah';

    protected static ?string $pluralModelLabel = 'Jadwal kuliah';

    protected static ?int $navigationSort = 3;

    /** @var array<int, string> */
    protected static array $viewRoles = ['superadmin', 'pimpinan', 'tu', 'laboran'];

    /** @var array<int, string> */
    protected static array $manageRoles = ['superadmin', 'tu'];

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make()->columns(2)->schema([
                Forms\Components\Select::make('semester_id')->label('Semester')->relationship('semester', 'name')->required()
                    ->default(fn () => Semester::active()?->id),
                Forms\Components\Select::make('room_id')->label('Ruang')
                    ->relationship('room', 'name', fn ($query) => $query->where('is_bookable', true)->orderBy('code'))->searchable()->preload()->required(),
                Forms\Components\TextInput::make('course_code')->label('Kode MK')->maxLength(20),
                Forms\Components\TextInput::make('course_name')->label('Mata kuliah')->required()->maxLength(255),
                Forms\Components\TextInput::make('class_name')->label('Kelas')->maxLength(20),
                Forms\Components\TextInput::make('lecturer')->label('Dosen pengampu')->maxLength(255),
                Forms\Components\TextInput::make('study_program')->label('Program studi')->maxLength(60),
                Forms\Components\Select::make('day_of_week')->label('Hari')->options(CourseSchedule::DAYS)->required(),
                Forms\Components\TimePicker::make('starts_at')->label('Mulai')->seconds(false)->required(),
                Forms\Components\TimePicker::make('ends_at')->label('Selesai')->seconds(false)->required()->after('starts_at'),
                Forms\Components\Toggle::make('is_verified')->label('Data sesuai jadwal resmi'),
            ]),
            Forms\Components\Placeholder::make('note')->hiddenLabel()
                ->content('Saat disimpan, database membentangkan jadwal ini ke setiap minggu semester (melewati libur/UTS/UAS). Jika bentrok dengan pemakaian lain, penyimpanan ditolak.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('day_of_week')->label('Hari')->formatStateUsing(fn ($state) => CourseSchedule::DAYS[$state] ?? $state)->sortable(),
                Tables\Columns\TextColumn::make('starts_at')->label('Jam')->formatStateUsing(fn ($state, $record) => substr($state, 0, 5).'–'.substr($record->ends_at, 0, 5)),
                Tables\Columns\TextColumn::make('room.name')->label('Ruang')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('course_name')->label('Mata kuliah')->searchable()->description(fn ($record) => trim("{$record->course_code} {$record->class_name}")),
                Tables\Columns\TextColumn::make('study_program')->label('Prodi')->toggleable(),
                Tables\Columns\TextColumn::make('lecturer')->label('Dosen')->placeholder('belum diisi')->toggleable(),
                Tables\Columns\IconColumn::make('is_verified')->label('Resmi')->boolean(),
            ])
            ->defaultSort('day_of_week')
            ->filters([
                Tables\Filters\SelectFilter::make('semester')->relationship('semester', 'name'),
                Tables\Filters\SelectFilter::make('room')->label('Ruang')->relationship('room', 'name')->searchable()->preload(),
                Tables\Filters\SelectFilter::make('day_of_week')->label('Hari')->options(CourseSchedule::DAYS),
            ])
            ->headerActions([
                Tables\Actions\ImportAction::make()->label('Import CSV')->importer(CourseScheduleImporter::class)
                    ->visible(fn () => in_array(auth()->user()?->role->value, ['superadmin', 'tu'], true)),
            ])
            ->actions([Tables\Actions\EditAction::make()])
            ->bulkActions([Tables\Actions\BulkActionGroup::make([Tables\Actions\DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCourseSchedules::route('/'),
            'create' => Pages\CreateCourseSchedule::route('/create'),
            'edit' => Pages\EditCourseSchedule::route('/{record}/edit'),
        ];
    }
}
