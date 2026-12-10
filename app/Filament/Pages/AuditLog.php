<?php

namespace App\Filament\Pages;

use App\Models\AdminAuditEvent;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;

class AuditLog extends Page implements HasTable
{
    use InteractsWithTable;

    protected string $view = 'filament.pages.audit-log';

    protected static ?int $navigationSort = 12;

    public static function canAccess(): bool
    {
        return auth()->user()?->hasAdminPermission('audit.view') ?? false;
    }

    public function table(Table $table): Table
    {
        return $table->query(AdminAuditEvent::query()->with(['actor', 'target']))->columns([
            TextColumn::make('created_at')->dateTime()->sortable(), TextColumn::make('event')->searchable(),
            TextColumn::make('actor.name')->label('Staff member')->placeholder('System'),
            TextColumn::make('target.name')->label('Account'), TextColumn::make('ip_address')->label('IP address'),
        ])->defaultSort('id', 'desc');
    }
}
