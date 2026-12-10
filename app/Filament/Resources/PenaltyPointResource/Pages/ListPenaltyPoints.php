<?php

namespace App\Filament\Resources\PenaltyPointResource\Pages;

use App\Filament\Resources\PenaltyPointResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListPenaltyPoints extends ListRecords
{
    protected static string $resource = PenaltyPointResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
