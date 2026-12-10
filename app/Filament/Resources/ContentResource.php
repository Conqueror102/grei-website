<?php

namespace App\Filament\Resources;

use App\Filament\Pages\Staff;
use App\Models\ContentRevision;
use App\Support\ContentFields;
use App\Support\ContentManager;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

abstract class ContentResource extends Resource
{
    protected static ?string $recordTitleAttribute = 'title';

    public static function kind(): string
    {
        return array_search(static::getModel(), ContentManager::TYPES, true);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components(ContentFields::schema(static::kind()))->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([TextColumn::make('title')->searchable()->sortable(), TextColumn::make('slug')->searchable()->toggleable(isToggledHiddenByDefault: true), TextColumn::make('publication')->state(fn (Model $record) => $record->archived_at ? 'Archived' : ($record->is_published ? ($record->draft_data ? 'Published · draft changes' : 'Published') : 'Draft'))->badge(), IconColumn::make('featured')->boolean()->visible(static::kind() !== 'page'), TextColumn::make('updated_at')->since()->sortable()])
            ->filters([TernaryFilter::make('is_published')->label('Published'), TernaryFilter::make('archived_at')->label('Archived')->nullable()])
            ->recordActions([
                EditAction::make()->label('Edit draft')->mutateRecordDataUsing(fn (Model $record) => ContentManager::editData($record))->using(fn (Model $record, array $data) => app(ContentManager::class)->save(auth()->user(), $record, $data, (int) $data['lock_version'])),
                Action::make('preview')->url(fn (Model $record) => route('filament.admin.content.preview', ['kind' => static::kind(), 'id' => $record->id]))->openUrlInNewTab()->authorize(fn (Model $record) => auth()->user()->can('view', $record)),
                Action::make('publish')->label('Publish')->color('success')->authorize(fn (Model $record) => auth()->user()->can('publish', $record))->schema([Hidden::make('lock_version')->default(fn (Model $record) => $record->lock_version), Staff::passwordField()])->action(fn (Model $record, array $data) => app(ContentManager::class)->publish(auth()->user(), $record, (int) $data['lock_version'])),
                Action::make('duplicate')->label('Duplicate draft')->visible(static::kind() !== 'page')->authorize(fn (Model $record) => auth()->user()->can('update', $record))->requiresConfirmation()->action(fn (Model $record) => app(ContentManager::class)->duplicate(auth()->user(), $record)),
                Action::make('history')->label('Restore revision')->authorize(fn (Model $record) => auth()->user()->can('update', $record))->schema([Hidden::make('lock_version')->default(fn (Model $record) => $record->lock_version), Select::make('revision')->options(fn (Model $record) => ContentRevision::where('content_type', static::kind())->where('content_id', $record->id)->latest('id')->limit(100)->get()->mapWithKeys(fn ($r) => [$r->id => $r->created_at->format('d M Y H:i:s').' · '.$r->event.' #'.$r->id])->all())->required()->helperText('Restoring creates a draft. Publish separately to change the website.')])->action(fn (Model $record, array $data) => app(ContentManager::class)->restoreRevision(auth()->user(), $record, (int) $data['revision'], (int) $data['lock_version'])),
                Action::make('archive')->color('danger')->visible(fn (Model $record) => static::kind() !== 'page' && ! $record->archived_at)->authorize(fn (Model $record) => auth()->user()->can('publish', $record))->schema([Hidden::make('lock_version')->default(fn (Model $record) => $record->lock_version), Staff::passwordField()])->action(fn (Model $record, array $data) => app(ContentManager::class)->archive(auth()->user(), $record, (int) $data['lock_version'])),
                Action::make('restore')->label('Restore as draft')->visible(fn (Model $record) => static::kind() !== 'page' && (bool) $record->archived_at)->authorize(fn (Model $record) => auth()->user()->can('publish', $record))->requiresConfirmation()->action(fn (Model $record) => app(ContentManager::class)->archive(auth()->user(), $record, $record->lock_version, true)),
            ])->defaultSort('updated_at', 'desc')->paginated([10, 25, 50]);
    }
}
