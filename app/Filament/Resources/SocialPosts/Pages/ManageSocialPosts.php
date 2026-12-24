<?php

namespace App\Filament\Resources\SocialPosts\Pages;

use App\Filament\Resources\SocialPosts\SocialPostResource;
use App\Models\SocialPost;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\Tabs\Tab;

class ManageSocialPosts extends ManageRecords
{
    protected static string $resource = SocialPostResource::class;

    protected function getHeaderActions(): array
    {
        return [SocialPostResource::draftAction()];
    }

    public function getTabs(): array
    {
        $tab = fn (string $label, array $statuses, string $sort) => Tab::make($label)
            ->badge(SocialPost::whereIn('status', $statuses)->count() ?: null)
            ->modifyQueryUsing(fn ($query) => $query->whereIn('status', $statuses)->reorder($sort, $sort === 'scheduled_at' ? 'asc' : 'desc'));

        return [
            'drafts' => $tab('Drafts', ['draft'], 'created_at'),
            'schedule' => $tab('Schedule', ['scheduled'], 'scheduled_at'),
            'published' => $tab('Published', ['published'], 'published_at'),
            'failed' => $tab('Failed', ['failed'], 'updated_at'),
        ];
    }
}
