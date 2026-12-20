<?php

namespace App\Filament\Resources\Hosts\Tables;

use App\Actions\Account\Impersonate;
use App\Actions\Hosts\ReviewHostApplication;
use App\Actions\Mail\BrokerMail;
use App\Actions\Plans\ActivatePlan;
use App\Filament\Resources\Islands\IslandResource;
use App\Models\Host;
use App\Models\Plan;
use App\Settings\SiteSettings;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Password;

class HostsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('islands_count')->label('Islands')->counts('islands')->sortable()
                    ->url(fn ($record) => IslandResource::getUrl('index', ['filters' => ['host_id' => ['value' => $record->id]]])),
                TextColumn::make('permission_status')->label('Permission')->badge()->sortable()
                    ->formatStateUsing(fn (string $state) => Host::PERMISSION[$state] ?? $state)
                    ->color(fn (string $state) => match ($state) {
                        'agreed' => 'success', 'refused' => 'danger', 'replied' => 'info', 'sent' => 'warning', default => 'gray',
                    })
                    ->description(fn (Host $r) => $r->email_bounced_at ? 'Email bounced: check the address' : ($r->contacted_at ? 'Last email '.$r->contacted_at->format('j M') : null)),
                TextColumn::make('agreement_accepted_at')->label('Agreement')->date()->placeholder('Not signed'),
                TextColumn::make('availability_confirmed_at')->label('Confirmed')->date()->placeholder('Never')->toggleable(),
                TextColumn::make('user.name')
                    ->searchable(),
                TextColumn::make('display_name')
                    ->searchable(),
                TextColumn::make('company')
                    ->searchable(),
                TextColumn::make('licence_no')
                    ->searchable(),
                TextColumn::make('verified_at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('status')->badge()->color(fn (string $state) => match ($state) {
                    'approved' => 'success', 'pending' => 'warning', default => 'danger',
                })->searchable(),
                TextColumn::make('currentPlan.name')->label('Plan')->placeholder('Free')
                    ->searchable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('permission_status')->label('Permission')->options(Host::PERMISSION),
            ])
            ->recordActions([
                Action::make('approve')->icon('heroicon-o-check-circle')->color('success')
                    ->visible(fn (Host $r) => $r->status !== 'approved')->requiresConfirmation()
                    ->action(fn (Host $r) => app(ReviewHostApplication::class)->approve($r)),
                Action::make('reject')->icon('heroicon-o-x-circle')->color('danger')
                    ->visible(fn (Host $r) => $r->status === 'pending')->requiresConfirmation()
                    ->action(fn (Host $r) => app(ReviewHostApplication::class)->reject($r)),
                Action::make('set_plan')->label('Set plan')->icon('heroicon-o-rectangle-stack')
                    ->schema([Select::make('plan_id')->label('Plan')->options(fn () => Plan::orderBy('sort')->pluck('name', 'id'))->required(), DatePicker::make('ends_on')->label('Ends on (empty: the plan\'s own length)')])
                    ->action(fn (Host $r, array $data) => app(ActivatePlan::class)($r, Plan::findOrFail($data['plan_id']), ! empty($data['ends_on']) ? Carbon::parse($data['ends_on'])->endOfDay() : null)),
                Action::make('document')->label('ID document')->icon('heroicon-o-document')
                    ->visible(fn (Host $r) => $r->getFirstMedia('id_document') !== null)
                    ->action(fn (Host $r) => response()->download($r->getFirstMedia('id_document')->getPath(), $r->getFirstMedia('id_document')->file_name)),
                Action::make('commission')->icon('heroicon-o-receipt-percent')
                    ->fillForm(fn (Host $r) => ['commission_percent' => $r->commission_percent, 'rent_commission_percent' => $r->rent_commission_percent])
                    ->schema([
                        TextInput::make('commission_percent')->label('Sale commission %')->numeric()->minValue(0)->maxValue(50)->required(),
                        TextInput::make('rent_commission_percent')->label('Rental commission %')->numeric()->minValue(0)->maxValue(50)->required(),
                    ])
                    ->modalDescription('The broker then sees the agreement on their private page and can accept it. An agreement already accepted is cleared if you change the figures.')
                    ->action(function (Host $r, array $data) {
                        $r->fill($data);
                        if ($r->isDirty(['commission_percent', 'rent_commission_percent'])) {
                            $r->fill(['agreement_accepted_at' => null, 'agreement_accepted_name' => null, 'agreement_signed_on' => null]);
                        }
                        $r->save();
                    }),
                Action::make('language')->icon('heroicon-o-language')
                    ->fillForm(fn (Host $r) => ['language' => $r->language])
                    ->schema([Select::make('language')->options(['en' => 'English', 'es' => 'Spanish', 'fr' => 'French', 'fil' => 'Filipino', 'zh' => 'Chinese', 'ar' => 'Arabic'])->required()])
                    ->action(fn (Host $r, array $data) => $r->update($data)),
                Action::make('login')->label('Send sign-in link')->icon('heroicon-o-key')->requiresConfirmation()
                    ->modalDescription('Emails this broker a link to set their password. They then see views, enquiries and listings in the host area.')
                    ->action(function (Host $r) {
                        $r->user->assignRole('host');
                        $status = Password::sendResetLink(['email' => $r->user->email]);
                        Notification::make()->title($status === Password::RESET_LINK_SENT ? 'Sign-in link sent' : 'Not sent: try again in a minute')->{$status === Password::RESET_LINK_SENT ? 'success' : 'warning'}()->send();
                    })->visible(fn (Host $r) => $r->user !== null && $r->status === 'approved'),
                Action::make('viewAs')->label('View as broker')->icon('heroicon-o-eye')->requiresConfirmation()
                    ->modalDescription('Opens their host area as they see it. You cannot change anything while viewing.')
                    ->visible(fn (Host $r) => $r->status === 'approved' && $r->user && ! $r->user->hasAnyRole(['super_admin', 'admin']) && (auth()->user()?->hasAnyRole(['super_admin', 'admin']) ?? false))
                    ->action(function (Host $r) {
                        $r->user->assignRole('host');
                        app(Impersonate::class)->start(auth()->user(), $r->user);

                        return redirect()->route('host.dashboard');
                    }),
                Action::make('brokerPage')->label('Their page')->icon('heroicon-o-link')->url(fn (Host $r) => app(BrokerMail::class)->link($r))->openUrlInNewTab(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('email')->label('Email with a template')->icon('heroicon-o-paper-airplane')
                        ->schema([Select::make('template')->options(fn () => collect(app(SiteSettings::class)->mail_templates)->pluck('name')->all())->required()])
                        ->modalDescription('Sends one email to each selected broker, 30 at most. Brokers who refused are skipped, and nothing is sent while the template has a [blank].')
                        ->action(function (Collection $records, array $data) {
                            $mail = app(BrokerMail::class);
                            $template = array_values(app(SiteSettings::class)->mail_templates)[(int) $data['template']];
                            $sent = $failed = 0;
                            foreach ($records->loadMissing('user')->where('permission_status', '!=', 'refused')->take(30) as $host) {
                                try {
                                    $mail->sendTemplate($host, $template, (string) auth()->user()?->name) ? $sent++ : $failed++;
                                } catch (\Throwable $e) {
                                    report($e);
                                    $failed++;
                                }
                            }
                            Notification::make()->title("{$sent} sent")->body($failed ? "{$failed} not sent: check the address and fill any [blank] in the template." : null)->{$failed ? 'warning' : 'success'}()->send();
                        })->deselectRecordsAfterCompletion(),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
