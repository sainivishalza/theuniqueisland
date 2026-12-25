<?php

namespace App\Filament\Resources\SocialPosts;

use App\Actions\Social\DraftSocialPost;
use App\Filament\Resources\SocialPosts\Pages\ManageSocialPosts;
use App\Models\Island;
use App\Models\SocialPost;
use App\Support\Channels\Meta;
use App\Support\SocialPublisher;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;

/**
 * Facebook and Instagram posts: drafts written from listings, the schedule by day, and what was published.
 * A post goes out only when a person presses Publish now, or Schedule and the time comes.
 */
class SocialPostResource extends Resource
{
    protected static string|\UnitEnum|null $navigationGroup = 'Sales';

    protected static ?string $model = SocialPost::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static ?string $navigationLabel = 'Social posts';

    protected static ?string $modelLabel = 'social post';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) SocialPost::where('status', 'draft')->count() ?: null;
    }

    public static function draftAction(): Action
    {
        return Action::make('draftFromListing')->label('Write a post from a listing')->icon('heroicon-o-sparkles')
            ->schema([
                Select::make('island_id')->label('Listing')->required()->searchable()
                    ->getSearchResultsUsing(fn (string $search) => Island::where('status', 'live')->where('is_private', false)->where(fn ($q) => $q->where('title->en', 'like', '%'.$search.'%')->orWhere('slug', 'like', '%'.$search.'%'))->limit(20)->get()->mapWithKeys(fn (Island $i) => [$i->id => $i->getTranslation('title', 'en')]))
                    ->options(fn () => Island::where('status', 'live')->where('is_private', false)->latest('published_at')->limit(30)->get()->mapWithKeys(fn (Island $i) => [$i->id => $i->getTranslation('title', 'en')])),
                Select::make('channels')->label('Post on')->multiple()->required()->options(SocialPost::CHANNELS)->default(['facebook', 'instagram']),
                Select::make('language')->required()->options(DraftSocialPost::LANGUAGES)->default('en'),
            ])
            ->action(function (array $data) {
                $island = Island::findOrFail($data['island_id']);
                $made = [];
                $problems = [];
                foreach ($data['channels'] as $channel) {
                    try {
                        app(DraftSocialPost::class)($island, $channel, $data['language']);
                        $made[] = SocialPost::CHANNELS[$channel];
                    } catch (\Throwable $e) {
                        $problems[] = SocialPost::CHANNELS[$channel].': '.$e->getMessage();
                    }
                }
                Notification::make()->title($made ? 'Draft written for '.implode(' and ', $made).'. Check it before publishing.' : 'No draft written')
                    ->body(implode("\n", $problems) ?: null)->color($made ? 'success' : 'danger')->send();
            });
    }

    public static function table(Table $table): Table
    {
        $editable = fn (SocialPost $r) => in_array($r->status, ['draft', 'scheduled', 'failed'], true);

        return $table->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with('island'))
            ->groups([Group::make('scheduled_at')->label('Day')->date()->collapsible()])
            ->columns([
                TextColumn::make('channel')->badge()->formatStateUsing(fn (string $state) => SocialPost::CHANNELS[$state] ?? $state)
                    ->color(fn (string $state) => $state === 'instagram' ? 'warning' : 'info'),
                ImageColumn::make('image_url')->label('')->height(48),
                TextColumn::make('caption')->limit(90)->wrap()->searchable(),
                TextColumn::make('status')->badge()->formatStateUsing(fn (string $state) => SocialPost::STATUSES[$state] ?? $state)
                    ->color(fn (string $state) => ['draft' => 'warning', 'scheduled' => 'info', 'published' => 'success', 'failed' => 'danger'][$state] ?? 'gray')
                    ->description(fn (SocialPost $r) => $r->status === 'failed' ? $r->error : null),
                TextColumn::make('scheduled_at')->label('Goes out')->dateTime('j M Y H:i')->sortable()->placeholder('Not scheduled'),
                TextColumn::make('published_at')->label('Published')->dateTime('j M Y H:i')->sortable()->placeholder('-'),
            ])
            ->recordActions([
                Action::make('edit')->label('Edit')->icon('heroicon-o-pencil')->visible($editable)
                    ->fillForm(fn (SocialPost $r) => ['caption' => $r->caption])
                    ->schema([Textarea::make('caption')->required()->rows(10)->maxLength(2200)])
                    ->action(fn (SocialPost $r, array $data) => $r->update(['caption' => $data['caption']])),
                Action::make('publish')->label('Publish now')->icon('heroicon-o-paper-airplane')->color('success')->visible($editable)
                    ->requiresConfirmation()->modalDescription(fn (SocialPost $r) => 'This posts it on '.SocialPost::CHANNELS[$r->channel].' for everyone to see.')
                    ->disabled(fn (SocialPost $r) => ! app(Meta::class)->connectedFor($r->channel))
                    ->tooltip(fn (SocialPost $r) => app(Meta::class)->connectedFor($r->channel) ? null : SocialPost::CHANNELS[$r->channel].' is not connected yet.')
                    ->action(function (SocialPost $r) {
                        try {
                            $r->update(['approved_by' => auth()->id()]);
                            app(SocialPublisher::class)->publish($r);
                            Notification::make()->title('Published on '.SocialPost::CHANNELS[$r->channel])->success()->send();
                        } catch (\Throwable $e) {
                            $r->update(['status' => 'failed', 'error' => mb_substr($e->getMessage(), 0, 290)]);
                            Notification::make()->title('Not published')->body($e->getMessage())->danger()->send();
                        }
                    }),
                Action::make('schedule')->label('Schedule')->icon('heroicon-o-calendar')->visible($editable)
                    ->fillForm(fn (SocialPost $r) => ['scheduled_at' => $r->scheduled_at ?? now()->addDay()->setTime(10, 0)])
                    ->schema([DateTimePicker::make('scheduled_at')->label('Post at')->required()->seconds(false)->minDate(now())])
                    ->action(fn (SocialPost $r, array $data) => $r->update(['status' => 'scheduled', 'scheduled_at' => $data['scheduled_at'], 'approved_by' => auth()->id(), 'error' => null])),
                Action::make('discard')->label('Discard')->icon('heroicon-o-trash')->color('gray')->visible($editable)
                    ->action(fn (SocialPost $r) => $r->update(['status' => 'discarded', 'scheduled_at' => null])),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageSocialPosts::route('/')];
    }
}
