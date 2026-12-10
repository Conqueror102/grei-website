<?php

namespace App\Filament\Pages;

use App\AdminRole;
use App\Models\User;
use App\Support\AdminAccess;
use App\Support\AdminInvitations;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;

class Staff extends Page implements HasTable
{
    use InteractsWithTable;

    protected string $view = 'filament.pages.staff';

    protected static ?int $navigationSort = 10;

    public static function canAccess(): bool
    {
        return auth()->user()?->hasAdminPermission('staff.manage') ?? false;
    }

    public function table(Table $table): Table
    {
        return $table->query(User::query()->whereNotNull('admin_role'))->columns([
            TextColumn::make('name')->searchable()->sortable(),
            TextColumn::make('email')->searchable(),
            TextColumn::make('admin_role')->label('Role')->formatStateUsing(fn (string $state): string => AdminRole::tryFrom($state)?->label() ?? 'No access'),
            IconColumn::make('is_active')->label('Active')->boolean(),
            IconColumn::make('mfa_enabled')->label('Two-factor')->state(fn (User $record): bool => filled($record->getAppAuthenticationSecret()))->boolean(),
        ])->recordActions([
            Action::make('access')->label('Edit access')->authorize(fn (): bool => static::canAccess())
                ->fillForm(fn (User $record): array => ['role' => $record->admin_role, 'active' => $record->is_active])
                ->schema([Select::make('role')->options(AdminRole::options())->required(), Toggle::make('active')->required(), static::passwordField()])
                ->action(function (User $record, array $data): void {
                    app(AdminAccess::class)->update(auth()->user(), $record, AdminRole::from($data['role']), (bool) $data['active']);
                    Notification::make()->title('Staff access updated')->success()->send();
                }),
            Action::make('revokeSessions')->label('Sign out all devices')->authorize(fn (): bool => static::canAccess())
                ->schema([static::passwordField()])->action(function (User $record): void {
                    app(AdminAccess::class)->revokeSessions(auth()->user(), $record);
                    Notification::make()->title('Sessions revoked')->success()->send();
                }),
        ])->defaultSort('name');
    }

    protected function getHeaderActions(): array
    {
        return [Action::make('invite')->label('Invite staff')->authorize(fn (): bool => static::canAccess())
            ->schema([TextInput::make('email')->email()->required()->maxLength(255), Select::make('role')->options(AdminRole::options())->required(), static::passwordField()])
            ->action(function (array $data): void {
                app(AdminInvitations::class)->issue($data['email'], AdminRole::from($data['role']), auth()->user());
                Notification::make()->title('Invitation sent')->success()->send();
            })];
    }

    public static function passwordField(): TextInput
    {
        return TextInput::make('current_password')->label('Confirm your password')->password()->required()->rule('bail')->string()->currentPassword('web')->dehydrated(false);
    }
}
