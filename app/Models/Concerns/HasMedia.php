<?php

namespace App\Models\Concerns;

use App\Models\MediaItem;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Collection;

/**
 * Shared behaviour for anything that can own several uploaded videos and
 * documents (training modules and lessons).
 */
trait HasMedia
{
    public function media(): MorphMany
    {
        return $this->morphMany(MediaItem::class, 'mediable')
            ->orderBy('position')
            ->orderBy('id');
    }

    /**
     * Videos in playback order — the first one is what a learner sees first.
     */
    public function videos(): Collection
    {
        return $this->media->where('kind', MediaItem::KIND_VIDEO)->values();
    }

    /**
     * Handouts and PDFs in display order.
     */
    public function documents(): Collection
    {
        return $this->media->where('kind', MediaItem::KIND_DOCUMENT)->values();
    }

    public function hasVideos(): bool
    {
        return $this->videos()->isNotEmpty();
    }

    public function hasDocuments(): bool
    {
        return $this->documents()->isNotEmpty();
    }
}
