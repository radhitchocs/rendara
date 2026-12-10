<?php

namespace App\Filament\Resources\AcademicCalendarExceptionResource\Pages;

use App\Filament\Resources\AcademicCalendarExceptionResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListAcademicCalendarExceptions extends ListRecords
{
    protected static string $resource = AcademicCalendarExceptionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
