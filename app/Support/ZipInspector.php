<?php

namespace App\Support;

use Illuminate\Support\Str;
use ZipArchive;

/**
 * Checks a ZIP package WITHOUT extracting it. Shared by theme, module and
 * language-pack installs, so the rules live in one place.
 *
 * A package passes only when:
 *  - the file starts with the ZIP signature and opens as a ZIP,
 *  - it has between 1 and `max_entries` entries,
 *  - every entry sits inside ONE top folder whose name matches `folder_pattern`,
 *  - no entry uses "..", an absolute path, a drive letter or a NUL byte,
 *  - no entry is a symbolic link,
 *  - the unpacked size stays under `max_bytes`,
 *  - `required` (a path inside the top folder) exists, when given,
 *  - every file has an extension from `extensions`, when given.
 */
class ZipInspector
{
    /**
     * @param  array{folder_pattern?:string,max_entries?:int,max_bytes?:int,required?:?string,extensions?:?array,label?:string}  $options
     * @return array{folder:string,entries:list<string>,count:int,bytes:int}
     *
     * @throws \Exception with a message that is safe to show to the user
     */
    public static function inspect(string $zipPath, array $options = []): array
    {
        $pattern    = $options['folder_pattern'] ?? '/^[A-Za-z0-9_][A-Za-z0-9_\-]*$/';
        $maxEntries = $options['max_entries'] ?? 20000;
        $maxBytes   = $options['max_bytes'] ?? 500 * 1024 * 1024;
        $required   = $options['required'] ?? null;
        $extensions = $options['extensions'] ?? null;
        $label      = $options['label'] ?? 'package';

        $handle = @fopen($zipPath, 'rb');
        $magic  = $handle ? (string) fread($handle, 2) : '';
        if ($handle) {
            fclose($handle);
        }

        $zip = new ZipArchive;
        if ($magic !== 'PK' || $zip->open($zipPath) !== true) {
            throw new \Exception(__('The file is not a valid ZIP archive.'));
        }

        try {
            if ($zip->numFiles < 1 || $zip->numFiles > $maxEntries) {
                throw new \Exception(__('The :label has no files or too many files.', ['label' => $label]));
            }

            $folder = explode('/', trim(str_replace('\\', '/', (string) $zip->getNameIndex(0)), '/'))[0];
            if ($folder === '' || ! preg_match($pattern, $folder)) {
                throw new \Exception(__('Invalid folder name in the :label.', ['label' => $label]));
            }

            $entries = [];
            $total   = 0;

            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entry = str_replace('\\', '/', (string) $zip->getNameIndex($i));

                if ($entry === '' || str_contains($entry, "\0") || str_contains($entry, '..') || str_starts_with($entry, '/') || preg_match('/^[A-Za-z]:/', $entry)) {
                    throw new \Exception(__('Invalid :label: unsafe file path inside the ZIP.', ['label' => $label]));
                }

                if ($entry !== $folder.'/' && ! str_starts_with($entry, $folder.'/')) {
                    throw new \Exception(__('Invalid :label: ":entry" is outside the folder ":folder".', [
                        'label'  => $label,
                        'entry'  => Str::limit($entry, 80),
                        'folder' => $folder,
                    ]));
                }

                $opsys = 0;
                $attr  = 0;
                if ($zip->getExternalAttributesIndex($i, $opsys, $attr) && $opsys === ZipArchive::OPSYS_UNIX && (($attr >> 16) & 0170000) === 0120000) {
                    throw new \Exception(__('Invalid :label: symbolic links are not allowed.', ['label' => $label]));
                }

                if ($extensions !== null && ! str_ends_with($entry, '/')) {
                    $extension = strtolower(pathinfo($entry, PATHINFO_EXTENSION));
                    if (! in_array($extension, $extensions, true)) {
                        throw new \Exception(__('Invalid :label: the file ":entry" is not allowed.', [
                            'label' => $label,
                            'entry' => Str::limit($entry, 80),
                        ]));
                    }
                }

                $stat   = $zip->statIndex($i);
                $total += (int) ($stat['size'] ?? 0);
                if ($total > $maxBytes) {
                    throw new \Exception(__('The :label is too large when unpacked.', ['label' => $label]));
                }

                if (count($entries) < 400) {
                    $entries[] = $entry;
                }
            }

            if ($required !== null && $zip->locateName($folder.'/'.$required) === false) {
                throw new \Exception(__('Invalid :label: :file not found.', ['label' => $label, 'file' => $folder.'/'.$required]));
            }

            return [
                'folder'  => $folder,
                'entries' => $entries,
                'count'   => $zip->numFiles,
                'bytes'   => $total,
            ];
        } finally {
            $zip->close();
        }
    }

    /**
     * True when the extracted tree contains a symbolic link (checked after extraction as a second line).
     */
    public static function containsSymlink(string $directory): bool
    {
        if (! is_dir($directory)) {
            return false;
        }

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($iterator as $item) {
            if ($item->isLink()) {
                return true;
            }
        }

        return false;
    }
}
