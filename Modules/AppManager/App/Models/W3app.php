<?php

namespace Modules\AppManager\App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Modules\AppManager\App\Support\W3appSchema;
use Modules\AppManager\App\Support\W3appStorage;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Throwable;

class W3app extends AppModel
{
    protected $table = 'w3apps';

    protected $fillable = [
        'parent_id',
        'author_id',
        'code',
        'title',
        'slug',
        'description',
        'excerpt',
        'type',
        'icon',
        'preview_image',
        'keywords',
        'feature_tags',
        'technology_platform',
        'demo_link',
        'documentation_link',
        'is_core',
        'is_featured',
        'launching_date',
        'status',
        'wizard_completed_step',
    ];

    protected function casts(): array
    {
        return [
            'is_core' => 'boolean',
            'is_featured' => 'boolean',
            'launching_date' => 'date',
            'wizard_completed_step' => 'integer',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, W3appSchema::parentForeignKey());
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, W3appSchema::parentForeignKey());
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(W3appAuthor::class, 'author_id');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(W3appVersion::class, 'w3app_id');
    }

    public function files(): HasMany
    {
        return $this->hasMany(W3appFile::class, 'w3app_id');
    }

    public function screenshotFiles(): HasMany
    {
        return $this->hasMany(W3appFile::class, 'w3app_id')->where('type', 'screenshot');
    }

    public function supportingFiles(): HasMany
    {
        return $this->hasMany(W3appFile::class, 'w3app_id')->where('type', '!=', 'screenshot');
    }

    public function dependencies(): HasMany
    {
        return $this->hasMany(W3appDependency::class, 'w3app_id');
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(W3appCategory::class, 'w3app_category_map', 'w3app_id', 'category_id')
            ->withPivot(['is_primary', 'sort_order']);
    }

    public function submissionReviews(): HasMany
    {
        return $this->hasMany(W3appSubmissionReview::class, 'w3app_id');
    }

    public function userReviews(): HasMany
    {
        return $this->hasMany(W3appUserReview::class, 'w3app_id');
    }

    public function installations(): HasMany
    {
        return $this->hasMany(InstalledW3app::class, 'w3app_id');
    }

    public function themePresets(): HasMany
    {
        return $this->hasMany(ThemePreset::class, 'w3app_id');
    }

    public function downloads(): HasMany
    {
        return $this->hasMany(W3appDownload::class, 'w3app_id');
    }

    public function likes(): HasMany
    {
        return $this->hasMany(W3appLike::class, 'w3app_id');
    }

    public function latestVersion()
    {
        return $this->hasOne(W3appVersion::class, 'w3app_id')->latestOfMany();
    }

  /**
     * Latest published (storefront) version for marketplace API consumers.
     */
    public function publishedVersion(): HasOne
    {
        return $this->hasOne(W3appVersion::class, 'w3app_id')->ofMany(
            ['id' => 'max'],
            fn ($query) => $query->where('release_status', 1)
        );
    }

    public function screenshotFilesForStorefront(): HasMany
    {
        return $this->hasMany(W3appFile::class, 'w3app_id')->where('type', 'screenshot');
    }

    public function fileUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        return str_starts_with($path, 'http') ? $path : (W3appStorage::url($path) ?: asset($path));
    }

    public function previewUrl(): string
    {
        return $this->fileUrl($this->icon)
            ?: $this->fileUrl($this->preview_image)
            ?: asset('modules/appmanager/images/w3apps/business-core.png');
    }

    public function coverUrl(): ?string
    {
        return $this->fileUrl($this->preview_image);
    }

    public function resolvedWizardCompletedStep(): int
    {
        $stored = (int) ($this->wizard_completed_step ?? 0);
        $inferred = 0;
        if ($this->title && $this->author_id && $this->code) {
            $inferred = 1;
        }
        if ($this->icon && $this->preview_image && $this->latestVersion?->package_file) {
            $inferred = max($inferred, 2);
        }
        if ($this->relationLoaded('categories') ? $this->categories->isNotEmpty() : $this->categories()->exists()) {
            $inferred = max($inferred, 3);
        }
        if ($inferred >= 3) {
            $inferred = max($inferred, 4);
        }
        if ($stored >= 5 || $inferred >= 4) {
            $inferred = max($inferred, min(5, $stored));
        }

        return max($stored, $inferred);
    }

    public static function humanFileSize(?int $bytes): string
    {
        if ($bytes === null || $bytes < 1) {
            return '—';
        }

        $units = ['B', 'KB', 'MB', 'GB'];
        $i = 0;
        $size = (float) $bytes;
        while ($size >= 1024 && $i < count($units) - 1) {
            $size /= 1024;
            $i++;
        }

        $precision = ($i === 0 || $size >= 10) ? 0 : 1;

        return round($size, $precision).' '.$units[$i];
    }

    public function scopeCatalog($query, $request)
    {
        return $query
            ->with(['author', 'latestVersion'])
            ->withCount('downloads')
            ->when($request->filled('title'), function ($q) use ($request) {
                $term = $request->input('title');
                $q->where(function ($inner) use ($term) {
                    $inner->where('title', 'like', '%'.$term.'%')
                        ->orWhere('code', 'like', '%'.$term.'%')
                        ->orWhere('slug', 'like', '%'.$term.'%')
                        ->orWhere('keywords', 'like', '%'.$term.'%')
                        ->orWhere('feature_tags', 'like', '%'.$term.'%');
                });
            })
            ->when($request->filled('author_id'), function ($q) use ($request) {
                $q->where('author_id', $request->input('author_id'));
            })
            ->when($request->filled('technology_platform'), function ($q) use ($request) {
                $q->where('technology_platform', $request->input('technology_platform'));
            })
            ->when($request->filled('status'), function ($q) use ($request) {
                $q->where('status', $request->input('status'));
            })
            ->when(self::parseRequestDate($request->input('launching_date_from')), function ($q, $from) {
                $q->whereDate('launching_date', '>=', $from);
            })
            ->when(self::parseRequestDate($request->input('launching_date_to')), function ($q, $to) {
                $q->whereDate('launching_date', '<=', $to);
            })
            ->when($request->filled('keywords'), function ($q) use ($request) {
                $q->where('keywords', 'like', '%'.$request->input('keywords').'%');
            })
            ->when($request->filled('feature_tags'), function ($q) use ($request) {
                $q->where('feature_tags', 'like', '%'.$request->input('feature_tags').'%');
            })
            ->orderByDesc('id');
    }

    public function typeLabel(): string
    {
        return config('appmanager.w3app_types.'.$this->type, $this->type);
    }

    public function typeBadgeClass(): string
    {
        return config('appmanager.w3app_type_badges.'.$this->type, 'bg-secondary-subtle text-secondary');
    }

    public function statusLabel(): string
    {
        return config('appmanager.w3app_status.'.$this->status, $this->status);
    }

    public function statusBadgeClass(): string
    {
        return config('appmanager.w3app_status_badges.'.$this->status, 'bg-secondary-subtle text-secondary');
    }

    public function platformLabel(): string
    {
        return config('appmanager.technology_platform.'.$this->technology_platform, $this->technology_platform ?? '—');
    }

    public function developmentStatusLabel(): string
    {
        $code = $this->latestVersion?->development_status ?? $this->status;

        return config('appmanager.development_status_labels.'.$code, $code);
    }

    public function developmentStatusBadgeClass(): string
    {
        $code = $this->latestVersion?->development_status ?? $this->status;

        return config('appmanager.development_status_badges.'.$code, 'bg-secondary-subtle text-secondary');
    }

    protected static function parseRequestDate(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        try {
            return Carbon::parse($value)->toDateString();
        } catch (Throwable $e) {
            return null;
        }
    }
}