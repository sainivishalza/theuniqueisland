<?php

namespace App\Actions\Islands;

use App\Models\Island;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

/**
 * Adding photos and ownership documents to an island.
 *
 * Interface: `rules()` (what an upload may look like) and `__invoke(island, photos, alt, documents)`.
 * Hidden inside: the alt text for every photo, the private disk for documents, WebP conversions (configured on the model),
 * and a ceiling on the total number of photos so an island cannot be filled with thousands of files over many requests.
 * The host wizard and the host API both use it.
 */
class AttachIslandMedia
{
    public const MAX_PHOTOS_PER_REQUEST = 30;

    public const MAX_PHOTOS_PER_ISLAND = 40;

    public const MAX_DOCUMENTS_PER_ISLAND = 15;

    /** @return array<string, mixed> */
    public static function rules(): array
    {
        return [
            'photos' => 'nullable|array|max:'.self::MAX_PHOTOS_PER_REQUEST,
            'photos.*' => 'image|mimes:jpg,jpeg,png,webp|max:10240',
            'alt' => 'required_with:photos|nullable|string|max:160',
            'documents' => 'nullable|array|max:10',
            'documents.*' => 'file|mimes:pdf,jpg,jpeg,png|max:10240',
        ];
    }

    /**
     * @param  array<int, UploadedFile>  $photos
     * @param  array<int, UploadedFile>  $documents
     * @return array{photos: int, documents: int} totals now on the island
     */
    public function __invoke(Island $island, array $photos, ?string $alt, array $documents = []): array
    {
        $this->assertRoom($island, 'photos', count($photos), self::MAX_PHOTOS_PER_ISLAND, 'photos');
        $this->assertRoom($island, 'documents', count($documents), self::MAX_DOCUMENTS_PER_ISLAND, 'documents');

        foreach ($photos as $photo) {
            // Size and a fingerprint are kept so the quality tips can point out photos that are small or uploaded twice.
            $size = @getimagesize($photo->getRealPath()) ?: [0, 0];
            $island->addMedia($photo)->withCustomProperties(['alt' => $alt, 'width' => $size[0], 'height' => $size[1], 'sha1' => sha1_file($photo->getRealPath())])->toMediaCollection('photos');
        }
        foreach ($documents as $document) {
            $island->addMedia($document)->toMediaCollection('documents');
        }

        return ['photos' => $this->count($island, 'photos'), 'documents' => $this->count($island, 'documents')];
    }

    /** Counted in the database, because the model caches its media list and would miss files added a moment ago. */
    private function count(Island $island, string $collection): int
    {
        return $island->media()->where('collection_name', $collection)->count();
    }

    private function assertRoom(Island $island, string $collection, int $adding, int $max, string $field): void
    {
        if ($adding && $this->count($island, $collection) + $adding > $max) {
            throw ValidationException::withMessages([$field => "An island can have at most {$max} {$field}."]);
        }
    }
}
