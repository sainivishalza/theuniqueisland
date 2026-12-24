<?php

namespace App\Filament\Pages;

use App\Settings\MetaSettings;
use App\Support\Channels\Meta;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;

/**
 * Connects the Facebook Page and Instagram business account with Meta's own "Connect with Facebook" sign-in.
 * No Meta password is ever asked for or stored. Secrets and tokens are never sent back to the browser.
 */
class ManageMeta extends SettingsPage
{
    protected static string $settings = MetaSettings::class;

    protected static string|\UnitEnum|null $navigationGroup = 'System';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGlobeAlt;

    protected static ?string $navigationLabel = 'Facebook and Instagram';

    protected static ?string $title = 'Facebook and Instagram';

    private const SECRETS = ['app_secret', 'verify_token'];

    /** Tokens come only from Meta's sign-in, never from this form. */
    private const FROM_META = ['user_token', 'user_token_expires_at', 'page_id', 'page_name', 'page_token', 'ig_user_id', 'ig_username'];

    /** @var array<string, bool> */
    public array $saved = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->hasAnyRole(['super_admin', 'admin']) ?? false;
    }

    public function mount(): void
    {
        parent::mount();
        if ($status = session('meta_status')) {
            Notification::make()->title($status)->info()->send();
        }
    }

    protected function getHeaderActions(): array
    {
        $meta = app(Meta::class);
        $s = $meta->settings();

        return [
            Action::make('connect')->label($s->user_token ? 'Connect again' : 'Connect with Facebook')->icon('heroicon-o-link')
                ->url(route('admin.meta.connect'))->visible(filled($s->app_id) && filled($s->app_secret)),
            Action::make('choosePage')->label('Choose Page')->icon('heroicon-o-flag')->visible(filled($s->user_token))
                ->schema([Select::make('page_id')->label('Facebook Page')->required()->options(fn () => collect(rescue(fn () => $meta->pages(), [], false))
                    ->map(fn (array $p) => $p['name'].($p['ig_username'] ? ' (Instagram @'.$p['ig_username'].')' : ' (no Instagram business account linked)')))])
                ->action(function (array $data) use ($meta) {
                    $problem = $meta->selectPage($data['page_id']);
                    $problem === null
                        ? Notification::make()->title('Using '.$meta->settings()->page_name)->success()->send()
                        : Notification::make()->title('Using '.$meta->settings()->page_name.', but new messages will not arrive yet')->body($problem.' Press "Connect again", allow everything, then choose the Page again.')->warning()->persistent()->send();
                }),
            Action::make('import')->label('Import old chats')->icon('heroicon-o-inbox-arrow-down')->color('gray')->visible($s->pageConnected())
                ->requiresConfirmation()->modalDescription('Copies your existing Messenger and Instagram chats into the Inbox (up to the latest 20 messages of each). Nothing is sent to anyone.')
                ->action(function () use ($meta) {
                    set_time_limit(300);
                    $r = $meta->importHistory();
                    Notification::make()->title($r['messages'].' message(s) from '.$r['conversations'].' chat(s) imported')
                        ->body(implode("\n", $r['problems']) ?: null)->{$r['problems'] ? 'warning' : 'success'}()->persistent()->send();
                }),
            Action::make('insights')->label('Last 7 days')->icon('heroicon-o-chart-bar')->visible($s->pageConnected())
                ->action(function () use ($meta) {
                    $numbers = rescue(fn () => $meta->insights(), null, false);
                    $numbers === null
                        ? Notification::make()->title('Meta did not answer. Try again later.')->warning()->send()
                        : Notification::make()->title('Last 7 days')->body(collect($numbers)->map(fn ($v, $k) => $k.': '.number_format($v))->implode("\n") ?: 'No numbers yet.')->success()->send();
                }),
            Action::make('refresh')->label('Renew sign-in')->icon('heroicon-o-arrow-path')->color('gray')->visible(filled($s->user_token))
                ->action(fn () => ($problem = $meta->refresh())
                    ? Notification::make()->title('Not renewed')->body($problem)->danger()->send()
                    : Notification::make()->title('Renewed')->success()->send()),
            Action::make('disconnect')->label('Disconnect')->icon('heroicon-o-x-circle')->color('danger')->requiresConfirmation()->visible(filled($s->user_token))
                ->action(fn () => $meta->disconnect()),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        foreach (self::SECRETS as $key) {
            $this->saved[$key] = filled($data[$key] ?? null);
            $data[$key] = null;
        }

        return array_diff_key($data, array_flip(self::FROM_META));
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $current = app(MetaSettings::class);
        foreach (self::SECRETS as $key) {
            $data[$key] = filled($data[$key] ?? null) ? trim((string) $data[$key]) : $current->{$key};
        }
        foreach (self::FROM_META as $key) {
            $data[$key] = $current->{$key};
        }

        return $data;
    }

    public function form(Schema $schema): Schema
    {
        $s = app(MetaSettings::class);
        $hint = fn (string $key) => ($this->saved[$key] ?? false) ? 'Saved. Leave empty to keep it.' : 'Not saved yet.';
        $expires = $s->user_token_expires_at ? Carbon::parse($s->user_token_expires_at)->toFormattedDateString() : null;
        $status = $s->pageConnected()
            ? 'Connected to the Page "'.$s->page_name.'"'.($s->ig_username ? ' and Instagram @'.$s->ig_username : ', with no Instagram business account linked').'.'.($expires ? ' The sign-in is renewed by itself each day; it would end on '.$expires.' otherwise.' : '')
            : ($s->user_token ? 'Signed in with Facebook. Choose your Page.' : 'Not connected.');

        return $schema->components([
            Section::make('Status')->schema([Text::make($status)]),
            Section::make('Your Meta app')->description('From developers.facebook.com, your app, App settings, Basic. Then press Connect with Facebook above and allow the permissions it asks for.')->schema([
                Toggle::make('enabled')->label('Facebook and Instagram on')->helperText('Off: nothing is received, replied or posted.'),
                TextInput::make('app_id')->label('App ID')->maxLength(40)->regex('/^\d+$/'),
                TextInput::make('app_secret')->label('App secret')->password()->revealable(false)->maxLength(200)->helperText(fn () => $hint('app_secret')),
                TextInput::make('graph_version')->label('Graph API version')->required()->regex('/^v\d+\.\d+$/')->maxLength(10),
            ])->columns(2),
            Section::make('Webhook')->description('In your Meta app, Webhooks: for "Page" and "Instagram", callback URL '.route('webhooks.meta').' with the verify token below. Subscribe to messages, feed and comments. OAuth redirect URI: '.route('admin.meta.callback'))->schema([
                TextInput::make('verify_token')->label('Verify token (any long random text)')->password()->revealable(false)->minLength(16)->maxLength(200)->helperText(fn () => $hint('verify_token')),
            ]),
        ]);
    }
}
