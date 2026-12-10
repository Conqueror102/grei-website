<?php

namespace App\Filament\Pages;

use App\Models\AdminInvitation;
use App\Support\AdminInvitations;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;

class Invitations extends Page implements HasTable
{
    use InteractsWithTable;

    protected string $view = 'filament.pages.invitations';

    protected static ?int $navigationSort = 11;

    public static function canAccess(): bool
    {
        return auth()->user()?->hasAdminPermission('staff.manage') ?? false;
    }

    public function table(Table $table): Table
    {
        return $table->query(AdminInvitation::query())->columns([
            TextColumn::make('email')->searchable(), TextColumn::make('role')->badge(),
            TextColumn::make('state')->state(fn (AdminInvitation $record): string => $record->accepted_at ? 'Accepted' : ($record->cancelled_at ? 'Cancelled' : ($record->isPending() ? 'Pending' : 'Expired'))),
            TextColumn::make('delivery_status')->label('Delivery'), TextColumn::make('expires_at')->dateTime()->sortable(),
        ])->recordActions([
            Action::make('cancel')->label('Cancel invitation')->color('danger')->authorize(fn (): bool => static::canAccess())
                ->visible(fn (AdminInvitation $record): bool => $record->isPending())->schema([Staff::passwordField()])
                ->action(function (AdminInvitation $record): void {
                    app(AdminInvitations::class)->cancel(auth()->user(), $record);
                    Notification::make()->title('Invitation cancelled')->success()->send();
                }),
        ])->defaultSort('created_at', 'desc');
    }
}
