<?php

namespace App\Models;

use App\Jobs\ScanHostedFile;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One download source for an item: a link to another site (most items) or a file we host. */
class ItemLink extends Model
{
    use HasFactory;

    public const TYPE_EXTERNAL = 'external';

    public const TYPE_HOSTED = 'hosted';

    /** A folder in the server's download library (config downloads.library_root), zipped on the fly. */
    public const TYPE_FOLDER = 'folder';

    /** Consecutive failed checks before a link is flagged broken. */
    public const BROKEN_AFTER_FAILURES = 3;

    protected $guarded = ['id', 'click_count', 'scan_status', 'scan_result', 'scanned_at'];

    protected static function booted(): void
    {
        // A new or replaced hosted file waits for its virus scan before anyone can download it.
        static::saving(function (ItemLink $link) {
            if ($link->type === self::TYPE_HOSTED && $link->file_path && $link->isDirty(['file_path', 'type'])) {
                $link->scan_status = 'pending';
                $link->scan_result = null;
                $link->scanned_at = null;
            } elseif ($link->type !== self::TYPE_HOSTED) {
                $link->scan_status = null;
            }
        });

        static::saved(function (ItemLink $link) {
            if ($link->scan_status === 'pending' && ($link->wasRecentlyCreated || $link->wasChanged(['file_path', 'type', 'scan_status']))) {
                ScanHostedFile::dispatch($link->id)->afterCommit();
            }
        });
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_broken' => 'boolean',
            'last_checked_at' => 'datetime',
            'scanned_at' => 'datetime',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function isExternal(): bool
    {
        return $this->type === self::TYPE_EXTERNAL;
    }

    /** Hosted uploads can be downloaded once the scan passed (or no scanner is installed). Library folders are added by staff and not scanned per download. */
    public function isSafeToServe(): bool
    {
        return $this->type !== self::TYPE_HOSTED || in_array($this->scan_status, ['clean', 'unscanned'], true);
    }

    public function isFolder(): bool
    {
        return $this->type === self::TYPE_FOLDER;
    }

    /**
     * The option's name as visitors see it: "Complete pack" for a whole-folder link with a generic
     * label, "STL files only" for a single-format link, otherwise the admin's own label ("Part 1").
     */
    public function optionName(): string
    {
        $formats = $this->formatList();
        if ($formats) {
            // The admin's "Lychee files" label beats the raw extensions ("LYS + LYT").
            if (preg_match('/^(.+) files$/i', trim((string) $this->label), $m)) {
                return $m[1].' files only';
            }

            return implode(' + ', array_map('strtoupper', $formats)).' files only';
        }
        if (in_array(strtolower(trim((string) $this->label)), ['', 'download', 'all files', 'all formats'], true)) {
            return 'Complete pack';
        }

        return $this->label;
    }

    /** Lower-case extensions this link includes; empty = every file in the folder. */
    public function formatList(): array
    {
        return array_values(array_filter(array_map(
            fn ($f) => strtolower(ltrim(trim($f), '.')),
            explode(',', (string) $this->formats)
        )));
    }

    /** Sub-folders/files (relative to the link's folder) left out of the download. */
    public function excludeList(): array
    {
        return array_values(array_filter(array_map(
            fn ($p) => trim(str_replace('\\', '/', trim($p)), '/'),
            preg_split('/\R/', (string) $this->exclude_paths) ?: []
        )));
    }

    /**
     * Absolute path of the folder (or single file) this link serves, or null when it is missing
     * or would point outside the library root.
     */
    public function libraryPath(): ?string
    {
        $root = realpath((string) config('downloads.library_root'));
        if (! $root || ! $this->file_path) {
            return null;
        }
        $path = realpath($root.DIRECTORY_SEPARATOR.ltrim($this->file_path, '/\\'));

        return $path && ($path === $root || str_starts_with($path, $root.DIRECTORY_SEPARATOR)) ? $path : null;
    }

    /**
     * The files a folder link delivers: [absolute path => name inside the zip], filtered by format,
     * without junk files and without anything (e.g. a symlink) that resolves outside the folder.
     *
     * @return array<string, string>
     */
    public function folderFiles(): array
    {
        $base = $this->libraryPath();
        if ($base === null) {
            return [];
        }
        if (is_file($base)) {
            return [$base => basename($base)];
        }
        $formats = $this->formatList();
        $skip = array_map('strtolower', (array) config('downloads.skip_files', []));
        $exclude = array_flip($this->excludeList());
        $files = [];
        $dir = new \RecursiveDirectoryIterator($base, \FilesystemIterator::SKIP_DOTS);
        $filter = new \RecursiveCallbackFilterIterator($dir, function (\SplFileInfo $f) use ($base, $exclude) {
            if ($exclude === []) {
                return true;
            }
            $rel = str_replace(DIRECTORY_SEPARATOR, '/', substr($f->getPathname(), strlen($base) + 1));

            return ! isset($exclude[$rel]);
        });
        $iterator = new \RecursiveIteratorIterator($filter);
        foreach ($iterator as $file) {
            /** @var \SplFileInfo $file */
            $name = $file->getFilename();
            $lower = strtolower($name);
            if (! $file->isFile() || in_array($lower, $skip, true) || str_starts_with($name, '._')
                || str_contains($file->getPathname(), DIRECTORY_SEPARATOR.'__MACOSX'.DIRECTORY_SEPARATOR)) {
                continue;
            }
            if ($formats && ! in_array(strtolower($file->getExtension()), $formats, true)) {
                continue;
            }
            $real = $file->getRealPath();
            if (! $real || ! str_starts_with($real, $base.DIRECTORY_SEPARATOR)) {
                continue;
            }
            $files[$real] = str_replace(DIRECTORY_SEPARATOR, '/', substr($real, strlen($base) + 1));
        }
        ksort($files);

        return $files;
    }

    /** Record the result of a dead-link check. */
    public function recordCheck(?int $statusCode): void
    {
        $ok = $statusCode !== null && $statusCode < 400;
        $failures = $ok ? 0 : $this->failed_checks + 1;

        $this->forceFill([
            'last_checked_at' => now(),
            'last_status_code' => $statusCode,
            'failed_checks' => min($failures, 255),
            'is_broken' => $failures >= self::BROKEN_AFTER_FAILURES,
        ])->save();
    }
}
