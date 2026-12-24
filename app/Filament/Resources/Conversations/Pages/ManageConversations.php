<?php

namespace App\Filament\Resources\Conversations\Pages;

use App\Filament\Resources\Conversations\ConversationResource;
use App\Filament\Resources\SocialPosts\SocialPostResource;
use App\Models\Conversation;
use App\Models\SocialPost;
use Filament\Actions\Action;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\Tabs\Tab;

class ManageConversations extends ManageRecords
{
    protected static string $resource = ConversationResource::class;

    /** The Facebook and Instagram post drafts and their schedule, one click from the inbox. */
    protected function getHeaderActions(): array
    {
        $waiting = SocialPost::whereIn('status', ['draft', 'scheduled'])->count();

        return [
            // New messages without reloading the whole page: pressing it re-reads the list and the unread counts.
            Action::make('refresh')->label('Refresh')->icon('heroicon-o-arrow-path')->color('gray')
                ->action(fn () => $this->flushCachedTableRecords()),
            Action::make('posts')->label('Social posts and schedule'.($waiting ? ' ('.$waiting.')' : ''))->icon('heroicon-o-megaphone')->color('gray')
                ->url(SocialPostResource::getUrl()),
            SocialPostResource::draftAction(),
        ];
    }

    /** All, then one tab per channel, each with its own icon and count of unread messages. */
    public function getTabs(): array
    {
        $unread = Conversation::selectRaw('channel, sum(unread) as n')->groupBy('channel')->pluck('n', 'channel');
        $tabs = ['all' => Tab::make('All')->icon('heroicon-o-inbox-stack')->badge((int) $unread->sum() ?: null)];
        foreach (Conversation::CHANNELS as $channel => $label) {
            $tabs[$channel] = Tab::make($label)->icon(Conversation::ICONS[$channel])->badge((int) ($unread[$channel] ?? 0) ?: null)
                ->modifyQueryUsing(fn ($query) => $query->where('channel', $channel));
        }

        return $tabs;
    }
}
