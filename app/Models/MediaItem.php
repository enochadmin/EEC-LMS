<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * One file belonging to a module or a lesson. A course intro can now hold any
 * number of videos and documents, and the video player walks through them in
 * `position` order.
 */
class MediaItem extends Model
{
    public const KIND_VIDEO = 'video';

    public const KIND_DOCUMENT = 'document';

    public const VIDEO_EXTENSIONS = ['mp4', 'webm'];

    public const DOCUMENT_EXTENSIONS = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'txt', 'zip'];

    protected $fillable = [
        'kind',
        'title',
        'file_path',
        'original_name',
        'mime_type',
        'size_bytes',
        'position',
    ];

    protected $casts = [
        'size_bytes' => 'integer',
        'position' => 'integer',
    ];

    public function mediable(): MorphTo
    {
        return $this->morphTo();
    }

    public function scopeVideos($query)
    {
        return $query->where('kind', self::KIND_VIDEO);
    }

    public function scopeDocuments($query)
    {
        return $query->where('kind', self::KIND_DOCUMENT);
    }

    public function isVideo(): bool
    {
        return $this->kind === self::KIND_VIDEO;
    }

    public function isDocument(): bool
    {
        return $this->kind === self::KIND_DOCUMENT;
    }

    public function isPdf(): bool
    {
        return $this->extension() === 'pdf';
    }

    public function extension(): string
    {
        return strtolower(pathinfo($this->original_name ?: $this->file_path, PATHINFO_EXTENSION));
    }

    public function url(): ?string
    {
        if (! $this->file_path) {
            return null;
        }

        // Keep the URL same-origin so local ports and reverse-proxy hosts are preserved.
        $diskUrl = Storage::disk('public')->url($this->file_path);
        $path = parse_url($diskUrl, PHP_URL_PATH) ?: $diskUrl;

        return '/' . ltrim($path, '/');
    }

    /**
     * Human title: what the instructor typed, else the filename without its
     * extension, with dashes/underscores turned into spaces.
     */
    public function displayTitle(): string
    {
        if (filled($this->title)) {
            return $this->title;
        }

        $name = $this->original_name ?: basename($this->file_path);
        $name = pathinfo($name, PATHINFO_FILENAME);

        // Files uploaded by older versions of the app were stored under a
        // hashed name, which makes a poor title. Fall back to a neutral label
        // the instructor can rename in the edit form.
        if ($name === '' || preg_match('/^[A-Za-z0-9]{20,}$/', $name)) {
            return $this->isVideo() ? __('Untitled video') : __('Untitled document');
        }

        return Str::headline(str_replace(['-', '_'], ' ', $name));
    }

    /**
     * Plain byte formatting — the intl extension is not guaranteed to be
     * installed on the servers this runs on, so Number::fileSize is avoided.
     */
    public function humanSize(): ?string
    {
        $bytes = (int) $this->size_bytes;

        if ($bytes <= 0) {
            return null;
        }

        if ($bytes >= 1024 * 1024 * 1024) {
            return number_format($bytes / (1024 * 1024 * 1024), 1) . ' GB';
        }

        if ($bytes >= 1024 * 1024) {
            return number_format($bytes / (1024 * 1024), 1) . ' MB';
        }

        if ($bytes >= 1024) {
            return number_format($bytes / 1024) . ' KB';
        }

        return $bytes . ' B';
    }
}
