<?php

namespace App\Filament\Resources\Hosts\Pages;

use App\Actions\Mail\ImportBrokers;
use App\Exports\Lists;
use App\Filament\Resources\Hosts\HostResource;
use App\Models\Conversation;
use App\Models\Host;
use App\Models\MailMessage;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class ListHosts extends ListRecords
{
    protected static string $resource = HostResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')->label('Export to Excel')->icon('heroicon-o-arrow-down-tray')->color('gray')
                ->visible(fn () => auth()->user()?->hasAnyRole(['super_admin', 'admin']) ?? false)
                ->action(fn () => Excel::download(Lists::brokers(), 'brokers-'.now()->format('Ymd').'.xlsx')),
            Action::make('importBrokers')->label('Import brokers')->icon('heroicon-o-arrow-up-tray')->color('gray')
                ->visible(fn () => auth()->user()?->hasAnyRole(['super_admin', 'admin']) ?? false)
                ->schema([FileUpload::make('file')->label('CSV file with the columns: name, email, company, language')->disk('local')->directory('imports')->acceptedFileTypes(['text/csv', 'text/plain', 'application/vnd.ms-excel'])->maxSize(1024)->required()])
                ->action(function (array $data) {
                    [$added, $skipped] = app(ImportBrokers::class)(Storage::disk('local')->path($data['file']));
                    Storage::disk('local')->delete($data['file']);
                    Notification::make()->title("{$added} broker(s) added")->body($skipped ? "{$skipped} row(s) skipped: no valid email, or already on file." : null)->success()->send();
                }),
            Action::make('addBroker')->label('Add broker')->icon('heroicon-o-user-plus')
                ->visible(fn () => auth()->user()?->hasAnyRole(['super_admin', 'admin']) ?? false)
                ->schema([
                    TextInput::make('name')->label('Contact name')->required()->maxLength(120),
                    TextInput::make('email')->email()->required()->maxLength(160)->unique('users', 'email'),
                    TextInput::make('company')->maxLength(160),
                    TextInput::make('website')->url()->maxLength(255),
                ])
                ->action(function (array $data) {
                    $user = User::create(['name' => $data['name'], 'email' => Str::lower($data['email']), 'password' => Str::password(32)]);
                    Host::create(['user_id' => $user->id, 'display_name' => $data['company'] ?: $data['name'], 'company' => $data['company'], 'website' => $data['website'] ?? null, 'status' => 'approved', 'is_broker' => true]);
                    // Mail they sent before being added now belongs to them.
                    MailMessage::whereNull('host_id')->where('email', Str::lower($data['email']))->update(['host_id' => Host::where('user_id', $user->id)->value('id')]);
                    Conversation::syncEmail(Str::lower($data['email']));
                    Notification::make()->title('Broker added')->success()->send();
                }),
            CreateAction::make(),
        ];
    }
}
