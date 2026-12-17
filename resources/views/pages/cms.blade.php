<x-app-layout :title="$page->meta_title ?: $page->getTranslation('title', 'en')" :description="$page->meta_description">
    @include('blocks.render', ['blocks' => $page->blocks])
</x-app-layout>
