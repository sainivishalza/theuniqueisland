<?php

namespace App\Filament\Resources\Hosts\Pages;

use App\Filament\Resources\Hosts\HostResource;
use App\Models\Host;
use App\Models\MailMessage;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Str;

class ListHosts extends ListRecords
{
    protected static string $resource = HostResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('addBroker')->label('Add broker')->icon('heroicon-o-user-plus')
                ->visible(fn () => auth()->user()?->hasAnyRole(['super_admin', 'admin']) ?? false)
                ->schema([
                    TextInput::make('name')->label('Contact name')->required()->maxLength(120),
                    TextInput::make('email')->email()->required()->maxLength(160)->unique('users', 'email'),
                    TextInput::make('company')->maxLength(160),
                ])
                ->action(function (array $data) {
                    $user = User::create(['name' => $data['name'], 'email' => Str::lower($data['email']), 'password' => Str::password(32)]);
                    Host::create(['user_id' => $user->id, 'display_name' => $data['company'] ?: $data['name'], 'company' => $data['company'], 'status' => 'approved', 'is_broker' => true]);
                    // Mail they sent before being added now belongs to them.
                    MailMessage::whereNull('host_id')->where('email', Str::lower($data['email']))->update(['host_id' => Host::where('user_id', $user->id)->value('id')]);
                    Notification::make()->title('Broker added')->success()->send();
                }),
            CreateAction::make(),
        ];
    }
}
