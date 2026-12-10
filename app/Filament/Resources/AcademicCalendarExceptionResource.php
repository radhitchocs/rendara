<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\RoleAccess;
use App\Filament\Resources\AcademicCalendarExceptionResource\Pages;
use App\Models\AcademicCalendarException;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class AcademicCalendarExceptionResource extends Resource
{
    protected static ?string $model = AcademicCalendarException::class;

    use RoleAccess;

    protected static ?string $navigationIcon = 'heroicon-o-calendar-days';

    protected static ?string $navigationGroup = 'Akademik';

    protected static ?string $modelLabel = 'Kalender akademik';

    protected static ?string $pluralModelLabel = 'Kalender akademik';

    protected static ?int $navigationSort = 2;

    /** @var array<int, string> */
    protected static array $viewRoles = ['superadmin', 'pimpinan', 'tu', 'laboran'];

    /** @var array<int, string> */
    protected static array $manageRoles = ['superadmin', 'tu'];

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('semester_id')
                    ->relationship('semester', 'name'),
                Forms\Components\TextInput::make('name')
                    ->required()
                    ->maxLength(255),
                Forms\Components\Select::make('kind')
                    ->options(['libur' => 'Libur', 'uts' => 'UTS', 'uas' => 'UAS', 'lainnya' => 'Lainnya'])
                    ->required(),
                Forms\Components\DatePicker::make('starts_on')
                    ->required(),
                Forms\Components\DatePicker::make('ends_on')
                    ->required(),
                Forms\Components\Toggle::make('blocks_courses')
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('semester.name')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('name')
                    ->searchable(),
                Tables\Columns\TextColumn::make('kind')
                    ->searchable(),
                Tables\Columns\TextColumn::make('starts_on')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('ends_on')
                    ->date()
                    ->sortable(),
                Tables\Columns\IconColumn::make('blocks_courses')
                    ->boolean(),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAcademicCalendarExceptions::route('/'),
            'create' => Pages\CreateAcademicCalendarException::route('/create'),
            'edit' => Pages\EditAcademicCalendarException::route('/{record}/edit'),
        ];
    }
}
