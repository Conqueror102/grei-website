<?php

namespace App\Filament\Resources\MediaAssets\Pages;

use App\Filament\Resources\MediaAssets\MediaAssetResource;
use App\Models\MediaAsset;
use App\Support\MediaLibrary;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;

class ManageMediaAssets extends ManageRecords
{
    protected static string $resource = MediaAssetResource::class;

    protected function getHeaderActions(): array
    {
        return [Action::make('upload')->label('Upload image')->authorize(fn () => auth()->user()->can('create', MediaAsset::class))->schema([
            FileUpload::make('file')->image()->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(8192)->storeFiles(false)->imageEditor()->required(), TextInput::make('alt')->label('Describe the image')->required()->maxLength(300),
        ])->action(function (array $data): void {
            app(MediaLibrary::class)->upload(auth()->user(), $data['file'], $data['alt']);
            Notification::make()->title('Image uploaded')->success()->send();
        })];
    }
}
