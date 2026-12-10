<?php

namespace App\Filament\Pages;

use App\Models\SiteSetting;
use App\Support\SiteSettings;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;

class BusinessSettings extends Page
{
    protected string $view = 'filament.pages.business-settings';

    public static function canAccess(): bool
    {
        return auth()->user()?->hasAdminPermission('settings.manage') ?? false;
    }

    protected function getHeaderActions(): array
    {
        $fields = [];
        foreach (SiteSettings::KEYS as $key) {
            $fields[] = TextInput::make(str_replace('.', '_', $key))->label(ucwords(str_replace(['.', '_'], ' ', $key)))->maxLength(500)->helperText(str_starts_with($key, 'currency.') ? 'Display only: this does not convert stored prices.' : null);
        }

        return [Action::make('editSettings')->label('Edit business details')->authorize(fn () => static::canAccess())->fillForm(function (): array {
            $data = app(SiteSettings::class)->data();
            $form = ['lock_version' => SiteSetting::findOrFail(1)->lock_version];
            foreach (SiteSettings::KEYS as $key) {
                $form[str_replace('.', '_', $key)] = $data[$key] ?? config('grei.'.$key);
            }

            return $form;
        })->schema([Hidden::make('lock_version'), Section::make('Contact details, links and display currency')->schema($fields)->columns(2), Staff::passwordField()])->action(function (array $data): void {
            $settings = [];
            foreach (SiteSettings::KEYS as $key) {
                $settings[$key] = $data[str_replace('.', '_', $key)] ?? '';
            }app(SiteSettings::class)->save(auth()->user(), $settings, (int) $data['lock_version']);
            Notification::make()->title('Business details updated')->success()->send();
        })];
    }

    public function details(): array
    {
        app(SiteSettings::class)->apply();
        $rows = [];
        foreach (SiteSettings::KEYS as $key) {
            $rows[ucwords(str_replace(['.', '_'], ' ', $key))] = config('grei.'.$key) ?: 'Not supplied';
        }

        return $rows;
    }
}
