<?php

namespace Modules\AppManager\App\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Modules\AppManager\App\Models\ThemePreset;
use Modules\AppManager\App\Models\W3app;
use Modules\AppManager\App\Models\W3appCategory;
use Modules\AppManager\App\Models\W3appFile;
use Modules\AppManager\App\Models\W3appVersion;
use Modules\AppManager\App\Support\W3appStorage;

class MigrateW3appUploadsCommand extends Command
{
    protected $signature = 'appmanager:migrate-uploads
        {--prune : Delete original files after a verified copy}
        {--dry-run : Report actions without copying or updating records}';

    protected $description = 'Copy AppManager uploads from the module assets tree into storage/app/public/w3apps-files';

    /** @var list<string> */
    protected array $copied = [];

    /** @var list<string> */
    protected array $skipped = [];

    /** @var list<string> */
    protected array $missing = [];

    /** @var list<string> */
    protected array $conflicts = [];

    /** @var list<string> */
    protected array $updated = [];

    /** @var list<string> */
    protected array $legacySources = [];

    public function handle(): int
    {
        W3appStorage::ensurePublicLink();

        $dry = (bool) $this->option('dry-run');
        $prune = (bool) $this->option('prune');

        $this->info($dry ? 'Dry run — no files or records will change.' : 'Migrating AppManager uploads to public storage.');

        $this->migrateTable(W3app::query()->get(['id', 'icon', 'preview_image']), ['icon', 'preview_image'], 'w3apps', $dry);
        $this->migrateTable(W3appFile::query()->get(['id', 'file']), ['file'], 'w3app_files', $dry);
        $this->migrateTable(W3appVersion::query()->get(['id', 'package_file']), ['package_file'], 'w3app_versions', $dry);
        $this->migrateTable(W3appCategory::query()->get(['id', 'icon']), ['icon'], 'w3app_categories', $dry);
        $this->migrateTable(ThemePreset::query()->get(['id', 'preview_image']), ['preview_image'], 'theme_presets', $dry);
        $this->copyRemainingTree($dry);

        if ($prune && ! $dry && $this->conflicts === []) {
            $this->pruneCopiedSources();
        } elseif ($prune && $this->conflicts !== []) {
            $this->warn('Skipped pruning originals because conflicting files were reported.');
        }

        $this->newLine();
        $this->line('Copied: '.count($this->copied));
        $this->line('Already on new disk: '.count($this->skipped));
        $this->line('Database paths updated: '.count($this->updated));
        $this->line('Missing sources: '.count($this->missing));
        $this->line('Conflicts: '.count($this->conflicts));

        foreach ($this->missing as $row) {
            $this->warn('Missing: '.$row);
        }
        foreach ($this->conflicts as $row) {
            $this->error('Conflict: '.$row);
        }

        return $this->conflicts === [] ? self::SUCCESS : self::FAILURE;
    }

    /**
     * @param  \Illuminate\Support\Collection<int, \Illuminate\Database\Eloquent\Model>  $rows
     * @param  list<string>  $columns
     */
    protected function migrateTable($rows, array $columns, string $table, bool $dry): void
    {
        foreach ($rows as $row) {
            $changes = [];
            foreach ($columns as $column) {
                $current = (string) ($row->{$column} ?? '');
                $result = $this->migratePath($current, $table.'#'.$row->getKey().'.'.$column, $dry);
                if ($result !== null && $result !== $current) {
                    $changes[$column] = $result;
                }
            }
            if ($changes === [] || $dry) {
                continue;
            }
            DB::table($table)->where('id', $row->getKey())->update($changes);
            foreach ($changes as $column => $path) {
                $this->updated[] = $table.'#'.$row->getKey().'.'.$column.' => '.$path;
            }
        }
    }

    protected function migratePath(string $current, string $label, bool $dry): ?string
    {
        $current = W3appStorage::normalize($current);
        if ($current === '' || str_starts_with($current, 'http://') || str_starts_with($current, 'https://')) {
            return null;
        }
        if (str_starts_with($current, W3appStorage::ROOT.'/')) {
            if (W3appStorage::exists($current)) {
                $this->skipped[] = $label;

                return $current;
            }
            $this->missing[] = $label.' ('.$current.')';

            return null;
        }

        $mapped = W3appStorage::mappedRelativePath($current);
        if ($mapped === null) {
            return null;
        }

        $source = W3appStorage::absolutePath($current);
        if (! $source) {
            $this->missing[] = $label.' ('.$current.')';

            return null;
        }

        $disk = W3appStorage::disk();
        if ($disk->exists($mapped)) {
            $dest = $disk->path($mapped);
            if (is_file($dest) && @filesize($dest) === @filesize($source) && @hash_file('sha256', $dest) === @hash_file('sha256', $source)) {
                $this->skipped[] = $label;
                $this->legacySources[] = $source;

                return $mapped;
            }
            $this->conflicts[] = $label.' source '.$current.' -> '.$mapped;

            return null;
        }

        if ($dry) {
            $this->copied[] = $mapped;

            return $mapped;
        }

        $contents = file_get_contents($source);
        if ($contents === false) {
            $this->missing[] = $label.' (unreadable '.$current.')';

            return null;
        }
        $disk->put($mapped, $contents);
        $dest = $disk->path($mapped);
        if (! is_file($dest) || @filesize($dest) !== @filesize($source) || @hash_file('sha256', $dest) !== @hash_file('sha256', $source)) {
            $this->conflicts[] = $label.' copy verification failed for '.$mapped;
            $disk->delete($mapped);

            return null;
        }

        $this->copied[] = $mapped;
        $this->legacySources[] = $source;

        return $mapped;
    }

    protected function pruneCopiedSources(): void
    {
        $removed = 0;
        foreach (array_unique($this->legacySources) as $source) {
            if (! is_file($source)) {
                continue;
            }
            if (@unlink($source)) {
                $removed++;
            }
        }
        $this->comment('Removed '.$removed.' verified original file(s).');
    }

    protected function copyRemainingTree(bool $dry): void
    {
        $root = module_path('AppManager', 'resources/assets/uploads');
        $base = realpath($root);
        if ($base === false || ! is_dir($base)) {
            return;
        }
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($base, \FilesystemIterator::SKIP_DOTS)
        );
        foreach ($iterator as $file) {
            if (! $file->isFile()) {
                continue;
            }
            $full = $file->getRealPath() ?: $file->getPathname();
            $rel = str_replace('\\', '/', ltrim(substr($full, strlen($base)), '/\\'));
            if ($rel === '' || str_starts_with($rel, '.')) {
                continue;
            }
            $legacy = W3appStorage::LEGACY_PREFIX.'/'.$rel;
            if (W3appStorage::mappedRelativePath($legacy) === null) {
                continue;
            }
            $this->migratePath($legacy, 'tree:'.$rel, $dry);
        }
    }
}
