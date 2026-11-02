<?php

namespace App\Services;

use App\Models\MediaItem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Stores and removes the files attached to a module or a lesson.
 *
 * Uploads are appended, never replaced: an instructor can add a second PDF to
 * an existing course without losing the first one.
 */
class MediaService
{
    /**
     * @param  array<int, UploadedFile|null>  $files
     * @return array<int, MediaItem>
     */
    public function storeFiles(Model $owner, array $files, string $kind, string $directory): array
    {
        $created = [];
        $position = (int) $owner->media()->max('position');

        foreach ($files as $file) {
            if (! $file instanceof UploadedFile || ! $file->isValid()) {
                continue;
            }

            $position += 10;
            $originalName = $file->getClientOriginalName() ?: 'file.' . $file->getClientOriginalExtension();

            $created[] = $owner->media()->create([
                'kind' => $kind,
                'title' => null,
                'file_path' => $file->store($directory, 'public'),
                'original_name' => $originalName,
                'mime_type' => $file->getClientMimeType(),
                'size_bytes' => $file->getSize(),
                'position' => $position,
            ]);
        }

        return $created;
    }

    /**
     * Remove files selected in an edit form. Only items that really belong to
     * the given owner are touched.
     *
     * @param  array<int, mixed>  $ids
     */
    public function removeByIds(Model $owner, array $ids): int
    {
        $ids = collect($ids)->filter(fn ($id) => is_numeric($id))->map(fn ($id) => (int) $id)->unique();

        if ($ids->isEmpty()) {
            return 0;
        }

        $items = $owner->media()->whereIn('id', $ids)->get();

        foreach ($items as $item) {
            $this->deleteItem($item);
        }

        return $items->count();
    }

    /**
     * Rename stored files from the edit form (media_titles[<id>] => label).
     *
     * @param  array<int|string, mixed>  $titles
     */
    public function updateTitles(Model $owner, array $titles): void
    {
        $ids = collect($titles)->keys()->filter(fn ($id) => is_numeric($id))->map(fn ($id) => (int) $id);

        if ($ids->isEmpty()) {
            return;
        }

        $items = $owner->media()->whereIn('id', $ids)->get()->keyBy('id');

        foreach ($items as $id => $item) {
            $title = trim((string) ($titles[$id] ?? ''));
            $item->title = $title === '' ? null : Str::limit($title, 255, '');
            $item->save();
        }
    }

    public function deleteItem(MediaItem $item): void
    {
        $this->deleteFile($item->file_path);
        $item->delete();
    }

    /**
     * Used when a module or lesson is deleted.
     */
    public function deleteAll(Model $owner): void
    {
        foreach ($owner->media()->get() as $item) {
            $this->deleteItem($item);
        }
    }

    public function deleteFile(?string $path): void
    {
        if ($path && ! Str::contains($path, '://') && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
