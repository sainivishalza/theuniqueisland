<?php

namespace App\Filament\Resources\ApiKeys\Tables;

use App\Models\ApiKey;
use App\Models\Enquiry;
use App\Notifications\PartnerSiteApproved;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use Illuminate\Support\HtmlString;

class ApiKeysTable
{
    public static function configure(Table $table): Table
    {
        return $table->defaultSort('created_at', 'desc')->columns([
            TextColumn::make('name')->searchable()->description(fn (ApiKey $r) => $r->website),
            TextColumn::make('status')->badge()->formatStateUsing(fn (string $state) => ApiKey::STATUSES[$state] ?? $state)
                ->color(fn (string $state) => ['pending' => 'warning', 'active' => 'success'][$state] ?? 'gray'),
            TextColumn::make('widget_views')->label('Widget views')->numeric()->sortable(),
            TextColumn::make('enquiries')->label('Enquiries sent')->state(fn (ApiKey $r) => $r->partner_code ? Enquiry::where('ref', $r->ref())->count() : 0),
            TextColumn::make('customers')->label('Buyers sent')->state(fn (ApiKey $r) => $r->partner_code ? Enquiry::where('ref', $r->ref())->distinct()->count('email') : 0)->visibleFrom('lg'),
            TextColumn::make('key_prefix')->label('Key')->formatStateUsing(fn ($state) => $state.'…'),
            TextColumn::make('rate_limit_per_minute')->label('Per minute'),
            IconColumn::make('is_active')->boolean(),
            TextColumn::make('last_used_at')->since()->placeholder('never'),
        ])->filters([
            SelectFilter::make('status')->options(ApiKey::STATUSES),
        ])->recordActions([
            Action::make('approve')->label('Approve and email the code')->icon('heroicon-o-check')->color('success')->requiresConfirmation()
                ->modalDescription(fn (ApiKey $r) => 'Turns on the islands widget for '.$r->website.' and emails '.$r->contact_email.' the one line to paste. No secret key is sent.')
                ->visible(fn (ApiKey $r) => $r->status !== 'active' && filled($r->contact_email))
                ->action(function (ApiKey $r) {
                    $r->update(['status' => 'active', 'is_active' => true]);
                    NotificationFacade::route('mail', $r->contact_email)->notify(new PartnerSiteApproved($r));
                    Notification::make()->title('Approved, and the code is on its way')->success()->send();
                }),
            Action::make('decline')->label('Decline')->icon('heroicon-o-x-mark')->color('gray')->requiresConfirmation()
                ->visible(fn (ApiKey $r) => $r->status === 'pending')
                ->action(fn (ApiKey $r) => $r->update(['status' => 'declined', 'is_active' => false])),
            Action::make('code')->label('Embed code')->icon('heroicon-o-code-bracket')->color('gray')
                ->visible(fn (ApiKey $r) => $r->status === 'active' && filled($r->partner_code))
                ->modalContent(fn (ApiKey $r) => new HtmlString('<p class="text-sm">Paste this on the partner\'s page:</p><pre class="mt-2 whitespace-pre-line break-all text-xs">'.e(PartnerSiteApproved::embedCode($r)).'</pre>'))
                ->modalSubmitAction(false),
            Action::make('rotate')->icon('heroicon-o-arrow-path')->requiresConfirmation()
                ->modalDescription('The old key stops working immediately. The new key is shown once.')
                ->action(function (ApiKey $r) {
                    [$plain, $cols] = ApiKey::generate();
                    $r->update($cols);
                    Notification::make()->title('New key (copy it now, it is shown once)')->body($plain)->success()->persistent()->send();
                }),
            EditAction::make(),
        ])->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }
}
