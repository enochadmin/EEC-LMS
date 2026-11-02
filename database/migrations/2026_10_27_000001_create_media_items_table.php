<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Modules and lessons used to hold exactly one PDF and one video each
 * (pdf_file_path / video_file_path / video_path columns). Both now support any
 * number of documents and videos, so the files move into their own table.
 *
 * Existing single files are copied across here and the legacy columns are
 * cleared, which keeps a course from showing the same document twice.
 */
return new class extends Migration
{
    private const KIND_VIDEO = 'video';

    private const KIND_DOCUMENT = 'document';

    public function up(): void
    {
        if (! Schema::hasTable('media_items')) {
            Schema::create('media_items', function (Blueprint $table) {
                $table->id();
                $table->morphs('mediable');
                $table->string('kind', 20); // video | document
                $table->string('title')->nullable();
                $table->string('file_path');
                $table->string('original_name')->nullable();
                $table->string('mime_type')->nullable();
                $table->unsignedBigInteger('size_bytes')->nullable();
                $table->unsignedInteger('position')->default(0);
                $table->timestamps();

                $table->index(['mediable_type', 'mediable_id', 'kind', 'position'], 'media_items_owner_kind_position_index');
            });
        }

        $this->backfill();
    }

    public function down(): void
    {
        // Put the first file of each kind back on the legacy columns so the
        // previous code keeps working, then drop the table.
        if (Schema::hasTable('media_items')) {
            foreach (['App\Models\TrainingModule', 'App\Models\Lesson'] as $type) {
                $owners = DB::table('media_items')->where('mediable_type', $type)->distinct()->pluck('mediable_id');
                $table = $type === 'App\Models\Lesson' ? 'lessons' : 'training_modules';

                foreach ($owners as $ownerId) {
                    $video = $this->firstPath($type, $ownerId, self::KIND_VIDEO);
                    $document = $this->firstPath($type, $ownerId, self::KIND_DOCUMENT);

                    $values = [];
                    if ($document) {
                        $values['pdf_file_path'] = $document;
                    }
                    if ($video) {
                        $values[$table === 'lessons' ? 'video_path' : 'video_file_path'] = $video;
                    }

                    if ($values !== []) {
                        DB::table($table)->where('id', $ownerId)->update($values);
                    }
                }
            }

            Schema::dropIfExists('media_items');
        }
    }

    private function backfill(): void
    {
        if (! Schema::hasTable('media_items')) {
            return;
        }

        $this->migrateOwner(
            type: 'App\Models\TrainingModule',
            table: 'training_modules',
            videoColumn: 'video_file_path',
            documentColumns: ['pdf_file_path'],
        );

        $this->migrateOwner(
            type: 'App\Models\Lesson',
            table: 'lessons',
            videoColumn: 'video_path',
            documentColumns: ['pdf_file_path', 'attachment_path'],
        );
    }

    /**
     * @param  array<int, string>  $documentColumns
     */
    private function migrateOwner(string $type, string $table, ?string $videoColumn, array $documentColumns): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        $columns = array_values(array_filter(array_merge(
            $videoColumn ? [$videoColumn] : [],
            $documentColumns
        ), fn ($column) => Schema::hasColumn($table, $column)));

        if ($columns === []) {
            return;
        }

        $rows = DB::table($table)->select(array_merge(['id'], $columns))->get();

        foreach ($rows as $row) {
            $position = 0;
            $cleared = [];

            if ($videoColumn && ! empty($row->{$videoColumn})) {
                if ($this->moveFile($type, $row->id, self::KIND_VIDEO, $row->{$videoColumn}, $position)) {
                    $cleared[$videoColumn] = null;
                }
            }

            foreach ($documentColumns as $column) {
                if (empty($row->{$column})) {
                    continue;
                }

                // attachments may be external URLs — leave those where they are
                if (str_contains((string) $row->{$column}, '://')) {
                    continue;
                }

                if ($this->moveFile($type, $row->id, self::KIND_DOCUMENT, $row->{$column}, $position)) {
                    $cleared[$column] = null;
                }
            }

            if ($cleared !== []) {
                DB::table($table)->where('id', $row->id)->update($cleared);
            }
        }
    }

    private function moveFile(string $type, int $ownerId, string $kind, string $path, int &$position): bool
    {
        $exists = DB::table('media_items')
            ->where('mediable_type', $type)
            ->where('mediable_id', $ownerId)
            ->where('file_path', $path)
            ->exists();

        if ($exists) {
            return true;
        }

        $position += 10;
        $name = basename($path);

        DB::table('media_items')->insert([
            'mediable_type' => $type,
            'mediable_id' => $ownerId,
            'kind' => $kind,
            'title' => null,
            'file_path' => $path,
            'original_name' => $name,
            'mime_type' => $this->guessMime($name, $kind),
            'size_bytes' => null,
            'position' => $position,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return true;
    }

    private function firstPath(string $type, int $ownerId, string $kind): ?string
    {
        return DB::table('media_items')
            ->where('mediable_type', $type)
            ->where('mediable_id', $ownerId)
            ->where('kind', $kind)
            ->orderBy('position')
            ->orderBy('id')
            ->value('file_path');
    }

    private function guessMime(string $name, string $kind): string
    {
        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));

        return match ($extension) {
            'pdf' => 'application/pdf',
            'mp4' => 'video/mp4',
            'mov' => 'video/quicktime',
            'avi' => 'video/x-msvideo',
            'wmv' => 'video/x-ms-wmv',
            'webm' => 'video/webm',
            default => $kind === self::KIND_VIDEO ? 'video/mp4' : 'application/octet-stream',
        };
    }
};
