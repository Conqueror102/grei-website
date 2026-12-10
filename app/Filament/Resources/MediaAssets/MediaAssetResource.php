<?php

namespace App\Filament\Resources\MediaAssets;

use App\Filament\Resources\MediaAssets\Pages\ManageMediaAssets;
use App\Models\MediaAsset;
use App\Support\MediaLibrary;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;

class MediaAssetResource extends Resource
{
    protected static ?string $model = MediaAsset::class;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([TextInput::make('name')->maxLength(180)->required(), TextInput::make('alt')->label('Alternative text')->required()->maxLength(300)]);
    }

    public static function table(Table $table): Table
    {
        return $table->modifyQueryUsing(fn (Builder $query) => $query->withoutGlobalScopes([SoftDeletingScope::class]))->columns([
            ImageColumn::make('preview')->state(fn (MediaAsset $r) => URL::temporarySignedRoute('filament.admin.media.preview', now()->addMinutes(5), ['uuid' => $r->uuid]))->label('Image'), TextColumn::make('name')->searchable(), TextColumn::make('alt')->searchable()->wrap(), TextColumn::make('dimensions')->state(fn (MediaAsset $r) => $r->width.' × '.$r->height), TextColumn::make('bytes')->formatStateUsing(fn ($s) => number_format($s / 1024).' KB'), TextColumn::make('deleted_at')->label('Trashed')->dateTime(),
        ])->filters([TrashedFilter::make()])->recordActions([
            EditAction::make()->using(function (MediaAsset $record, array $data): MediaAsset {
                Gate::authorize('update', $record);
                $record->update(validator($data, ['name' => ['required', 'string', 'max:180'], 'alt' => ['required', 'string', 'max:300']])->validate());

                return $record;
            }),
            Action::make('trash')->color('danger')->visible(fn (MediaAsset $r) => ! $r->trashed())->authorize(fn (MediaAsset $r) => auth()->user()->can('delete', $r))->requiresConfirmation()->action(fn (MediaAsset $record) => app(MediaLibrary::class)->trash(auth()->user(), $record)),
            Action::make('restore')->visible(fn (MediaAsset $r) => $r->trashed())->authorize(fn (MediaAsset $r) => auth()->user()->can('restore', $r))->action(fn (MediaAsset $record) => app(MediaLibrary::class)->restore(auth()->user(), $record)),
        ])->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => ManageMediaAssets::route('/')];
    }
}
