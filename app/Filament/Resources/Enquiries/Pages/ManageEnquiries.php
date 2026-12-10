<?php

namespace App\Filament\Resources\Enquiries\Pages;

use App\Filament\Pages\Staff;
use App\Filament\Resources\Enquiries\EnquiryResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Support\Facades\URL;

class ManageEnquiries extends ManageRecords
{
    protected static string $resource = EnquiryResource::class;

    protected function getHeaderActions(): array
    {
        return [Action::make('export')->label('Export enquiries')->authorize(fn () => auth()->user()?->hasAdminPermission('enquiries.export'))->schema([Staff::passwordField()])->action(function (): void {
            session()->put('enquiry_export_confirmed_at', now()->timestamp);
            $this->redirect(URL::temporarySignedRoute('filament.admin.enquiries.export', now()->addMinutes(5)));
        })];
    }
}
