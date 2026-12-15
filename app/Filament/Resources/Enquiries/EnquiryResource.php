<?php

namespace App\Filament\Resources\Enquiries;

use App\Filament\Resources\Enquiries\Pages\ManageEnquiries;
use App\Models\Enquiry;
use App\Models\User;
use App\Support\EnquiryManager;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class EnquiryResource extends Resource
{
    protected static ?string $model = Enquiry::class;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getEloquentQuery(): Builder
    {
        $user = auth()->user();

        return parent::getEloquentQuery()->when(! $user?->hasAdminPermission('enquiries.view'), fn (Builder $q) => $q->where('assigned_to', $user?->id ?? 0));
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            View::make('filament.enquiry-details')->columnSpanFull(),
            Hidden::make('lock_version'), Select::make('status')->options(EnquiryManager::STATES)->required(), Select::make('assigned_to')->options(fn () => User::where('is_active', true)->whereIn('admin_role', ['owner', 'enquiries'])->pluck('name', 'id'))->visible(fn () => auth()->user()?->hasAdminPermission('enquiries.view'))->searchable(), DateTimePicker::make('follow_up_at'), Textarea::make('note')->label('Add private team note')->maxLength(5000)->helperText('Visible only to the owner and the staff member assigned to this enquiry.')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([TextColumn::make('name')->searchable(), TextColumn::make('email')->searchable(), TextColumn::make('topic')->searchable()->limit(40), TextColumn::make('type')->badge(), TextColumn::make('status')->badge(), TextColumn::make('assignee.name')->label('Assigned to'), TextColumn::make('follow_up_at')->dateTime()->sortable(), TextColumn::make('notification_status')->label('Notification')->badge(), TextColumn::make('created_at')->dateTime()->sortable()])->filters([SelectFilter::make('status')->options(EnquiryManager::STATES), SelectFilter::make('type')->options(['general' => 'General', 'property' => 'Property', 'interior' => 'Interiors', 'stay_owner' => 'Stays property owners']), SelectFilter::make('notification_status')->options(['pending' => 'Pending', 'failed' => 'Failed', 'unconfigured' => 'Unconfigured', 'sent' => 'Sent'])])->recordActions([
            EditAction::make()->label('Manage enquiry')->mutateRecordDataUsing(fn (Enquiry $record) => ['status' => $record->status, 'assigned_to' => $record->assigned_to, 'follow_up_at' => $record->follow_up_at, 'lock_version' => $record->lock_version])->using(function (Enquiry $record, array $data): Enquiry {
                app(EnquiryManager::class)->save(auth()->user(), $record, $data, (int) $data['lock_version']);

                return $record;
            }),
            Action::make('retryNotification')->label('Retry team notification')->visible(fn (Enquiry $r) => $r->notification_status !== 'sent')->authorize(fn (Enquiry $record) => auth()->user()->can('retry', $record))->requiresConfirmation()->action(fn (Enquiry $record) => app(EnquiryManager::class)->retry(auth()->user(), $record)),
        ])->defaultSort('created_at', 'desc')->paginated([10, 25, 50]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageEnquiries::route('/')];
    }
}
