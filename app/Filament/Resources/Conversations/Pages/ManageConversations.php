<?php

namespace App\Filament\Resources\Conversations\Pages;

use App\Filament\Resources\Conversations\ConversationResource;
use App\Models\Conversation;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\Tabs\Tab;

class ManageConversations extends ManageRecords
{
    protected static string $resource = ConversationResource::class;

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
