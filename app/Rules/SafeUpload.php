<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

/**
 * The one rule every upload point in Core uses.
 *
 * A file passes only when ALL of these hold for the chosen purpose:
 *  - the client extension is on the purpose's allow-list,
 *  - the detected (content-sniffed) MIME type belongs to that extension,
 *  - the name carries no script extension, dotfile name or second extension,
 *  - the size (and, for images, the pixel dimensions) is within the limit,
 *  - images really decode as images and carry no embedded PHP or script.
 *
 * SVG is never accepted: no SVG sanitiser is installed.
 *
 * Usage:
 *   'user_img' => ['nullable', new SafeUpload('avatar')]
 *   SafeUpload::assertFiles($request->file('blog-options'), 'media', 'blog-options');
 *
 * Store accepted files with App\Support\SafeUploadStore, which picks a random
 * name and the extension of the detected type.
 */
class SafeUpload implements ValidationRule
{
    private const IMAGES = [
        'jpg'  => ['image/jpeg', 'image/pjpeg'],
        'jpeg' => ['image/jpeg', 'image/pjpeg'],
        'png'  => ['image/png'],
        'webp' => ['image/webp'],
        'gif'  => ['image/gif'],
    ];

    private const ICO = [
        'ico' => ['image/vnd.microsoft.icon', 'image/x-icon', 'image/x-ico', 'image/ico'],
    ];

    /**
     * purpose => [extensions => allowed detected MIME types, max_kb, max_px (width/height), scan]
     */
    private const PURPOSES = [
        'image'    => ['types' => self::IMAGES, 'max_kb' => 5120, 'max_px' => 8000, 'image' => true],
        'media'    => ['types' => self::IMAGES + self::ICO, 'max_kb' => 5120, 'max_px' => 8000, 'image' => true],
        'avatar'   => ['types' => self::IMAGES, 'max_kb' => 2048, 'max_px' => 4096, 'image' => true],
        'logo'     => ['types' => self::IMAGES, 'max_kb' => 2048, 'max_px' => 4096, 'image' => true],
        'favicon'  => ['types' => ['png' => ['image/png']] + self::ICO, 'max_kb' => 1024, 'max_px' => 1024, 'image' => true],
        'document' => ['types' => ['pdf' => ['application/pdf']], 'max_kb' => 10240],
        'import'   => [
            'types' => [
                'xml'  => ['application/xml', 'text/xml'],
                'json' => ['application/json', 'text/plain'],
                'csv'  => ['text/csv', 'text/plain', 'application/csv'],
            ],
            'max_kb' => 20480,
        ],
        'package'  => [
            'types'  => ['zip' => ['application/zip', 'application/x-zip-compressed', 'application/x-zip']],
            'max_kb' => 204800,
        ],
    ];

    /** Extensions that must never appear anywhere in an uploaded name. */
    private const FORBIDDEN = 'php\d*|phtml|phar|pht|phps|shtml|htaccess|htpasswd|user\.ini|cgi|pl|py|asp|aspx|jsp|sh|bat|cmd|exe|com|dll|html?|xhtml|js|mjs|svg|svgz';

    /** A second extension from this list (x.jpg.png, x.zip.png) is a double extension. */
    private const KNOWN = 'jpe?g|png|gif|webp|ico|bmp|pdf|zip|rar|7z|tar|gz|xml|json|csv|txt|sql|css|ini|conf|env';

    private string $purpose;

    public function __construct(string $purpose = 'image')
    {
        if (!isset(self::PURPOSES[$purpose])) {
            throw new \InvalidArgumentException("Unknown upload purpose [$purpose].");
        }
        $this->purpose = $purpose;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $error = self::check($value, $this->purpose);
        if ($error !== null) {
            $fail($error);
        }
    }

    /**
     * Returns null when the file is acceptable, otherwise the message to show.
     */
    public static function check(mixed $file, string $purpose): ?string
    {
        $config = self::PURPOSES[$purpose] ?? null;
        if ($config === null) {
            return self::message('upload_not_allowed', 'This file type is not allowed.');
        }

        if (!$file instanceof UploadedFile || !$file->isValid()) {
            return self::message('upload_failed', 'The file could not be uploaded.');
        }

        $name = (string) $file->getClientOriginalName();
        if (self::nameIsUnsafe($name)) {
            return self::message('upload_name_not_allowed', 'This file name is not allowed. Rename the file so it has one plain extension and try again.');
        }

        $allowed   = implode(', ', array_keys($config['types']));
        $extension = strtolower((string) $file->getClientOriginalExtension());
        if (!isset($config['types'][$extension])) {
            return self::message('upload_type_not_allowed', 'Only these file types are allowed: :types.', ['types' => $allowed]);
        }

        try {
            $mime = strtolower((string) $file->getMimeType());
        } catch (\Throwable $e) {
            /* unreadable file (for example removed by an antivirus scanner): never accept it */
            return self::message('upload_failed', 'The file could not be uploaded.');
        }
        if (!in_array($mime, $config['types'][$extension], true)) {
            return self::message('upload_content_mismatch', 'The file content does not match its type. Allowed types: :types.', ['types' => $allowed]);
        }

        $sizeKb = (int) ceil($file->getSize() / 1024);
        if ($sizeKb <= 0 || $sizeKb > $config['max_kb']) {
            return self::message('upload_too_large', 'The file is too large. The limit is :max MB.', ['max' => round($config['max_kb'] / 1024, 1)]);
        }

        $path = $file->getRealPath();

        if (!empty($config['image'])) {
            $info = @getimagesize($path);
            if ($info === false || empty($info[0]) || empty($info[1])) {
                return self::message('upload_not_an_image', 'The file is not a valid image.');
            }
            if ($info[0] > $config['max_px'] || $info[1] > $config['max_px']) {
                return self::message('upload_image_too_big', 'The image is too big. The limit is :max x :max pixels.', ['max' => $config['max_px']]);
            }
        }

        /* a real image never contains these markers; data files and packages legitimately may */
        if (!empty($config['image']) && self::containsCode($path, true)) {
            return self::message('upload_contains_code', 'The file contains code and cannot be uploaded.');
        }

        return null;
    }

    /**
     * Validates one file, a list of files or any nested array of files
     * (blog-options[..][..][..]) and throws a normal validation error.
     */
    public static function assertFiles(mixed $files, string $purpose, string $attribute = 'file'): void
    {
        if ($files === null || $files === '' || $files === []) {
            return;
        }

        if (is_array($files)) {
            foreach ($files as $key => $file) {
                self::assertFiles($file, $purpose, $attribute.'.'.$key);
            }
            return;
        }

        $error = self::check($files, $purpose);
        if ($error !== null) {
            throw ValidationException::withMessages([$attribute => $error]);
        }
    }

    /**
     * Extension to store the file under, taken from the detected type.
     * Call only after check() passed.
     */
    public static function extensionFor(UploadedFile $file, string $purpose): string
    {
        $types = self::PURPOSES[$purpose]['types'];
        $mime  = strtolower((string) $file->getMimeType());

        /* text/plain is shared by json and csv: there the (allow-listed) client extension decides */
        $client = strtolower((string) $file->getClientOriginalExtension());
        if ($mime === 'text/plain' && isset($types[$client])) {
            return $client;
        }

        foreach ($types as $extension => $mimes) {
            if (in_array($mime, $mimes, true)) {
                return $extension === 'jpeg' ? 'jpg' : $extension;
            }
        }

        throw new \RuntimeException('File type is not allowed.');
    }

    public static function maxKb(string $purpose): int
    {
        return self::PURPOSES[$purpose]['max_kb'];
    }

    private static function nameIsUnsafe(string $name): bool
    {
        if ($name === '' || strlen($name) > 200 || preg_match('/[\x00-\x1F\x7F\/\\\\:*?"<>|]/', $name)) {
            return true;
        }
        if ($name[0] === '.' || str_ends_with($name, '.') || str_ends_with($name, ' ')) {
            return true;
        }

        /* a script extension or dotfile name anywhere: shell.php, shell.php.png, x.phtml, .htaccess */
        if (preg_match('/\.('.self::FORBIDDEN.')(\.|$)/i', $name)) {
            return true;
        }

        /* a second real extension before the last one: x.jpg.png, x.zip.png */
        $stem = pathinfo($name, PATHINFO_FILENAME);
        if (preg_match('/\.('.self::KNOWN.')(\.|$)/i', $stem)) {
            return true;
        }

        return false;
    }

    private static function containsCode(string $path, bool $isImage): bool
    {
        $needles = ['<?php', '__halt_compiler'];
        if ($isImage) {
            $needles[] = '<script';
        }

        $handle = @fopen($path, 'rb');
        if ($handle === false) {
            return true;
        }

        $tail = '';
        while (!feof($handle)) {
            $chunk = fread($handle, 1048576);
            if ($chunk === false) {
                break;
            }
            $haystack = strtolower($tail.$chunk);
            foreach ($needles as $needle) {
                if (strpos($haystack, $needle) !== false) {
                    fclose($handle);
                    return true;
                }
            }
            $tail = substr($chunk, -32);
        }
        fclose($handle);

        return false;
    }

    private static function message(string $key, string $default, array $replace = []): string
    {
        $full = 'common.'.$key;
        $text = __($full, $replace);
        if ($text !== $full) {
            return $text;
        }
        foreach ($replace as $name => $value) {
            $default = str_replace(':'.$name, (string) $value, $default);
        }
        return $default;
    }
}
