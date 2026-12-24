<?php

namespace App\Filament\Resources\Islands\Tables;

use App\Actions\Islands\ChangeIslandStatus;
use App\Actions\Islands\DuplicateIsland;
use App\Actions\Islands\IllegalStatusChange;
use App\Actions\Islands\UndoStatus;
use App\Actions\Mail\BrokerMail;
use App\Models\Host;
use App\Models\Island;
use App\Support\Catalogue;
use App\Support\Duplicates;
use App\Support\IslandTimeline;
use App\Support\ListingCheck;
use App\Support\ListingQuality;
use App\Support\PriceInsight;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use App\Filament\Resources\OwnershipChecks\OwnershipCheckResource;
use App\Models\OwnershipCheck;
use App\Models\Provider;
use App\Support\Channels\ChannelRefused;
use App\Support\Verification\OwnershipChecks;
use Filament\Actions\ActionGroup;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class IslandsTable
{
    /** Applies approve/reject to the pending listings in a selection and tells the admin how many were skipped. */
    private static function moderateMany(Collection $records, string $verb, ?string $reason = null): void
    {
        $changeStatus = app(ChangeIslandStatus::class);
        $done = $records->filter(fn (Island $i) => $changeStatus->canModerate($i))->each(fn (Island $i) => $verb === 'reject' ? $changeStatus->reject($i, (string) $reason) : $changeStatus->approve($i))->count();
        $skipped = $records->count() - $done;

        Notification::make()->title(ucfirst($verb).'d '.$done.' listing'.($done === 1 ? '' : 's').($skipped ? ", skipped {$skipped} that were not pending" : ''))
            ->color($skipped ? 'warning' : 'success')->send();
    }

    /** Publishes every chosen listing that has a broker or host and a recorded permission. The rest stay hidden. */
    public static function publishMany(Collection $records): array
    {
        $ready = $records->filter(fn (Island $i) => in_array($i->status, ['draft', 'pending', 'paused'], true) && $i->host_id && $i->asset_source && $i->permission_date);
        app(UndoStatus::class)->remember($ready);
        $ready->each(fn (Island $i) => $i->update(['status' => 'live', 'published_at' => $i->published_at ?? now()]));

        return [$ready->count(), $records->count() - $ready->count()];
    }

    /** One island: put it on the public site, or take it off again. */
    private static function visibility(string $name): Action
    {
        return Action::make($name)
            ->label(fn (Island $record) => $record->status === 'live' ? 'Hide' : 'Publish')
            ->icon(fn (Island $record) => $record->status === 'live' ? 'heroicon-o-eye-slash' : 'heroicon-o-globe-alt')
            ->color(fn (Island $record) => $record->status === 'live' ? 'gray' : 'success')
            ->visible(fn (Island $record) => in_array($record->status, ['draft', 'paused', 'live'], true) && (auth()->user()?->hasAnyRole(['super_admin', 'admin']) ?? false))
            ->requiresConfirmation()
            ->modalDescription(fn (Island $record) => $record->status === 'live' ? 'Takes this listing off the public site. You can publish it again.' : 'Puts this listing on the public site.')
            ->action(function (Island $record) {
                if ($record->status === 'live') {
                    app(UndoStatus::class)->remember([$record]);
                    $record->update(['status' => 'paused']);
                    Notification::make()->title('Hidden from the public site')->success()->send();

                    return;
                }

                [$done] = self::publishMany(new Collection([$record]));
                $done
                    ? Notification::make()->title('Published')->success()->send()
                    : Notification::make()->title('Not published')->body('This listing needs a broker or host and the date they agreed. Select it and use Assign to broker first.')->warning()->persistent()->send();
            });
    }

    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['host', 'country']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('completeness')->label('Complete')->badge()
                    ->state(fn (Island $record) => app(ListingQuality::class)->assess($record->loadMissing('media'))['score'].' %')
                    ->color(fn (string $state) => (int) $state >= 75 ? 'success' : ((int) $state >= 50 ? 'warning' : 'danger'))
                    ->tooltip(fn (Island $record) => implode(' ', app(ListingQuality::class)->assess($record)['tips']) ?: 'Nothing missing'),
                TextColumn::make('title')->state(fn (Island $r) => $r->getTranslation('title', 'en'))->searchable(query: fn ($query, $search) => $query->where('title', 'like', "%{$search}%")),
                TextColumn::make('country.name')->label('Country')->sortable(),
                TextColumn::make('listing_type')->badge(),
                TextColumn::make('status')->badge()->color(fn (string $state) => match ($state) {
                    'live' => 'success', 'pending' => 'warning', 'rejected', 'expired' => 'danger', default => 'gray',
                })->sortable()->action(self::visibility('toggleStatus'))->tooltip(fn (Island $record) => match ($record->status) {
                    'draft', 'paused' => 'Click to publish', 'live' => 'Click to hide', default => null,
                }),
                TextColumn::make('sale_price')->money(fn (Island $r) => $r->sale_currency)->sortable(),
                TextColumn::make('rent_price_night')->label('Per night')->money(fn (Island $r) => $r->rent_currency)->sortable(),
                TextColumn::make('area_ha')->label('Area (ha)')->numeric(1)->sortable(),
                TextColumn::make('host.display_name')->label('Host')->toggleable(),
                IconColumn::make('is_featured')->boolean()->label('Featured'),
                IconColumn::make('is_verified')->boolean()->label('Verified')->toggleable(),
                IconColumn::make('is_demo')->boolean()->label('Demo')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Filter::make('incomplete')->label('Missing photos, price or map point')->query(fn ($query) => $query->where(fn ($q) => $q->whereDoesntHave('media', fn ($m) => $m->where('collection_name', 'photos'))
                    ->orWhere(fn ($q) => $q->whereNull('sale_price')->whereNull('rent_price_night'))->orWhereNull('lat')->orWhereNull('lng'))),
                Filter::make('duplicates')->label('Possible duplicates')->query(fn ($query) => $query->whereIn('islands.id', Duplicates::ids())),
                Filter::make('recheck')->label('Checked over a year ago')->query(fn ($query) => $query->where('verified_at', '<', now()->subYear())),
                SelectFilter::make('host_id')->label('Broker or host')->relationship('host', 'display_name')->searchable()->preload(),
                SelectFilter::make('status')->options(['draft' => 'Draft', 'pending' => 'Pending', 'live' => 'Live', 'paused' => 'Paused', 'sold' => 'Sold', 'expired' => 'Expired', 'rejected' => 'Rejected']),
                SelectFilter::make('listing_type')->options(['sale' => 'Sale', 'rent' => 'Rent', 'both' => 'Both']),
                SelectFilter::make('country_code')->label('Country')->relationship('country', 'name'),
                TernaryFilter::make('is_featured'),
                TernaryFilter::make('is_demo')->label('Demo data'),
            ])
            ->recordActions([
                self::visibility('publishOne'),
                ActionGroup::make([
                    Action::make('firstChecks')->label('Run the agent\'s first checks')->icon('heroicon-o-magnifying-glass')
                        ->action(function (Island $record) {
                            $check = app(OwnershipChecks::class)->firstPass($record);
                            Notification::make()->title($check->status === 'passed' ? 'Nothing found' : 'Things to look at')->body(new HtmlString(nl2br(e(OwnershipCheckResource::describe($check)))))
                                ->color($check->status === 'passed' ? 'success' : 'warning')->persistent()->send();
                        }),
                    Action::make('registry')->label('Check the land registry')->icon('heroicon-o-building-library')
                        ->action(function (Island $record) {
                            try {
                                $check = app(OwnershipChecks::class)->registry($record, auth()->user());
                                Notification::make()->title(OwnershipCheck::STATUSES[$check->status])->body(new HtmlString(nl2br(e(OwnershipCheckResource::describe($check)))))->info()->persistent()->send();
                            } catch (ChannelRefused $e) {
                                Notification::make()->title('Not checked')->body($e->getMessage())->warning()->send();
                            }
                        }),
                    Action::make('lawyerConfirmed')->label('Record a lawyer\'s confirmation')->icon('heroicon-o-check-badge')
                        ->modalDescription('Only when an approved partner lawyer confirmed in writing that the seller owns this island. This can give the listing its Verified badge.')
                        ->schema([
                            Select::make('provider_id')->label('Partner law firm')->required()->options(fn (Island $record) => Provider::published()->where('kind', 'lawyer')->servesCountry((string) $record->country_code)->orderBy('name')->pluck('name', 'id')),
                            DatePicker::make('confirmed_on')->label('Confirmed on')->required()->maxDate(now()),
                            Textarea::make('note')->label('What they confirmed')->rows(3)->maxLength(1000),
                        ])
                        ->action(function (Island $record, array $data) {
                            app(OwnershipChecks::class)->lawyer($record, Provider::findOrFail($data['provider_id']), $data['confirmed_on'], auth()->user(), $data['note'] ?? null);
                            Notification::make()->title($record->fresh()->is_verified ? 'Recorded. The listing is now Verified.' : 'Recorded. Tick the other checks for the Verified badge.')->success()->send();
                        }),
                ])->label('Ownership')->icon('heroicon-o-shield-check')->button()->color('gray')->visible(fn () => auth()->user()?->hasAnyRole(['super_admin', 'admin']) ?? false),
                Action::make('checkListing')->label('Check listing')->icon('heroicon-o-clipboard-document-check')->color('gray')
                    ->action(function (Island $record) {
                        $problems = ListingCheck::problems($record);
                        $insight = PriceInsight::for($record);
                        Notification::make()->title($problems ? count($problems).' thing(s) to fix' : 'Nothing missing')
                            ->body(new HtmlString(nl2br(e(implode("\n", array_merge($problems, $insight ? [$insight] : []))))))->color($problems ? 'warning' : 'success')->persistent()->send();
                    }),
                Action::make('post')->label('Post text')->icon('heroicon-o-megaphone')->color('gray')->modalSubmitAction(false)->modalHeading('Ready-made post: copy and paste')
                    ->modalContent(function (Island $record) {
                        $price = $record->sale_price ? $record->sale_currency.' '.number_format((float) $record->sale_price) : 'Price on request';
                        $text = $record->getTranslation('title', 'en')."\n".($record->region ?: $record->country?->name).($record->area_ha ? ' | '.rtrim(rtrim((string) $record->area_ha, '0'), '.').' ha' : '')." | {$price}\n".route('islands.show', $record->slug)."\n#privateisland #islandforsale #".Str::of((string) $record->country?->name)->replaceMatches('/[^A-Za-z]/', '')->lower();

                        return new HtmlString('<textarea readonly rows="6" class="w-full rounded-lg border p-3 text-sm" onclick="this.select()">'.e($text).'</textarea>');
                    }),
                Action::make('brochure')->label('Email brochure')->icon('heroicon-o-envelope')->color('gray')
                    ->visible(fn () => auth()->user()?->hasAnyRole(['super_admin', 'admin']) ?? false)
                    ->schema([
                        TextInput::make('to')->label('Buyer email')->email()->required()->maxLength(160),
                        Textarea::make('note')->label('Message')->rows(4)->required()->default('Hello, here is the brochure of the island we spoke about.')->maxLength(2000),
                    ])
                    ->action(function (Island $record, array $data) {
                        $title = $record->getTranslation('title', 'en');
                        $path = 'mail-attachments/out/brochure-'.$record->id.'-'.Str::random(12).'.pdf';
                        Storage::disk('local')->put($path, Catalogue::render($title, [$record->loadMissing('media')]));
                        try {
                            app(BrokerMail::class)->send($data['to'], 'Brochure: '.$title, $data['note']."\n\n".route('islands.show', $record->slug)."\n\nThe Unique Island", [['path' => $path, 'name' => Str::slug($title).'.pdf']]);
                            Notification::make()->title('Brochure sent')->success()->send();
                        } catch (\Throwable $e) {
                            report($e);
                            Notification::make()->title('Not sent')->body('The mail server refused it.')->danger()->send();
                        }
                    }),
                Action::make('timeline')->icon('heroicon-o-clock')->color('gray')->modalSubmitAction(false)
                    ->visible(fn () => auth()->user()?->hasAnyRole(['super_admin', 'admin']) ?? false)
                    ->modalContent(fn (Island $record) => view('filament.island-timeline', ['events' => IslandTimeline::for($record)])),
                Action::make('story')->label('Preview story')->icon('heroicon-o-film')->color('gray')
                    ->url(fn (Island $record) => route('islands.story', $record->slug), shouldOpenInNewTab: true)
                    ->visible(fn () => auth()->user()?->hasAnyRole(['super_admin', 'admin']) ?? false),
                Action::make('privateLink')->label('Private link')->icon('heroicon-o-link')->visible(fn ($record) => $record->is_private)
                    ->modalHeading('Private link, valid for 30 days')->modalContent(fn ($record) => new HtmlString('<p class="break-all text-sm">'.e(URL::temporarySignedRoute('islands.private', now()->addDays(30), ['island' => $record])).'</p>'))
                    ->modalSubmitAction(false),
                Action::make('approve')->icon('heroicon-o-check-circle')->color('success')
                    ->visible(fn (Island $r) => app(ChangeIslandStatus::class)->canModerate($r))
                    ->action(fn (Island $r) => app(ChangeIslandStatus::class)->approve($r)),
                Action::make('reject')->icon('heroicon-o-x-circle')->color('danger')
                    ->visible(fn (Island $r) => app(ChangeIslandStatus::class)->canModerate($r))
                    ->modalDescription('The host receives this reason by email and sees it on their dashboard.')
                    ->schema([Textarea::make('reason')->required()->minLength(5)->maxLength(1000)->rows(4)])
                    ->action(fn (Island $r, array $data) => app(ChangeIslandStatus::class)->reject($r, $data['reason'])),
                Action::make('feature')->icon('heroicon-o-star')->color('warning')
                    ->label(fn (Island $r) => $r->is_featured ? 'Unfeature' : 'Feature')
                    ->action(fn (Island $r) => $r->update(['is_featured' => ! $r->is_featured])),
                Action::make('change_status')->label('Change status')->icon('heroicon-o-arrows-right-left')
                    ->visible(fn (Island $r) => app(ChangeIslandStatus::class)->hostActionsFor($r) !== [])
                    ->schema(fn (Island $r) => [Select::make('action')->options(app(ChangeIslandStatus::class)->hostActionsFor($r))->required()])
                    ->action(function (Island $r, array $data) {
                        try {
                            app(ChangeIslandStatus::class)->host($r, $data['action']);
                        } catch (IllegalStatusChange $e) {
                            Notification::make()->title($e->getMessage())->danger()->send();
                        }
                    }),
                Action::make('duplicate')->icon('heroicon-o-document-duplicate')
                    ->modalDescription('Creates a draft copy without photos, documents, reviews or enquiries.')->requiresConfirmation()
                    ->action(function (Island $r) {
                        $copy = app(DuplicateIsland::class)($r);
                        Notification::make()->title('Draft copy created')->body($copy->getTranslation('title', 'en'))->success()->send();
                    }),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('approve')->icon('heroicon-o-check-circle')->requiresConfirmation()
                        ->modalDescription('Only listings that are pending review are approved; others are skipped.')
                        ->action(fn (Collection $records) => self::moderateMany($records, 'approve')),
                    BulkAction::make('assignBroker')->label('Assign to broker')->icon('heroicon-o-user-plus')
                        ->modalDescription('Do this when the broker or owner has agreed. Their answer is recorded on each listing.')
                        ->schema([
                            Select::make('host_id')->label('Broker or host')->required()->searchable()->options(fn () => Host::orderByDesc('is_broker')->orderBy('display_name')->pluck('display_name', 'id')),
                            DatePicker::make('permission_date')->label('They agreed on')->required()->maxDate(now()),
                        ])
                        ->action(fn (Collection $records, array $data) => $records->each(fn (Island $i) => $i->update(['host_id' => $data['host_id'], 'permission_date' => $data['permission_date'], 'asset_source' => 'broker_feed']))),
                    BulkAction::make('hide')->label('Hide')->icon('heroicon-o-eye-slash')->requiresConfirmation()
                        ->modalDescription('Takes the chosen live listings off the public site. You can undo it from the button above the list.')
                        ->action(function (Collection $records) {
                            $live = $records->where('status', 'live');
                            app(UndoStatus::class)->remember($live);
                            $live->each(fn (Island $i) => $i->update(['status' => 'paused']));
                            Notification::make()->title('Hidden '.$live->count())->success()->send();
                        }),
                    BulkAction::make('publish')->label('Publish')->icon('heroicon-o-globe-alt')->color('success')->requiresConfirmation()
                        ->modalDescription('Puts the chosen listings on the public site. Listings without a broker and an agreement date are skipped.')
                        ->action(function (Collection $records) {
                            [$done, $skipped] = self::publishMany($records);
                            Notification::make()->title("Published {$done}".($skipped ? ", skipped {$skipped} without a broker or agreement date" : ''))->color($skipped ? 'warning' : 'success')->send();
                        }),
                    BulkAction::make('reject')->icon('heroicon-o-x-circle')
                        ->modalDescription('Only listings that are pending review are rejected; others are skipped. The same reason is sent to every host.')
                        ->schema([Textarea::make('reason')->required()->minLength(5)->maxLength(1000)->rows(4)])
                        ->action(fn (Collection $records, array $data) => self::moderateMany($records, 'reject', $data['reason'])),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
