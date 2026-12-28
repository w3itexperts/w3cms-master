<?php

namespace App\Support;

use App\Rules\SafeUpload;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Stores an upload that passed App\Rules\SafeUpload.
 *
 * The stored name is random and its extension comes from the detected file
 * type, never from the name the browser sent. Files go to
 * storage/app/public/{folder} (served at /storage/{folder}).
 */
class SafeUploadStore
{
    /**
     * @return string the stored file name (no folder)
     */
    public static function store(UploadedFile $file, string $folder, string $purpose = 'media'): string
    {
        /* checked again here so a caller that forgot to validate still cannot store a bad file */
        $error = SafeUpload::check($file, $purpose);
        if ($error !== null) {
            throw ValidationException::withMessages(['file' => $error]);
        }

        $folder = self::folder($folder);
        $name   = Str::random(40).'.'.SafeUpload::extensionFor($file, $purpose);

        $file->storeAs('public/'.$folder, $name);

        return $name;
    }

    /**
     * Deletes a previously stored file. The name is reduced to its base name,
     * so a value such as "../.htaccess" can never leave the folder.
     */
    public static function delete(string $folder, mixed $name): bool
    {
        $name = self::safeName($name);
        if ($name === null) {
            return false;
        }

        $path = 'public/'.self::folder($folder).'/'.$name;

        return Storage::exists($path) ? Storage::delete($path) : false;
    }

    public static function exists(string $folder, mixed $name): bool
    {
        $name = self::safeName($name);

        return $name !== null && Storage::exists('public/'.self::folder($folder).'/'.$name);
    }

    /**
     * Base name of a stored file, or null when the value is not a plain file name.
     */
    public static function safeName(mixed $name): ?string
    {
        if (!is_string($name) || $name === '') {
            return null;
        }

        $name = basename(str_replace('\\', '/', $name));

        if ($name === '' || $name === '.' || $name === '..' || $name[0] === '.') {
            return null;
        }

        return $name;
    }

    private static function folder(string $folder): string
    {
        $folder = trim(str_replace('\\', '/', $folder), '/');

        if ($folder === '' || !preg_match('/^[A-Za-z0-9_\-]+(\/[A-Za-z0-9_\-]+)*$/', $folder)) {
            throw new \InvalidArgumentException('Invalid upload folder.');
        }

        return $folder;
    }
}
