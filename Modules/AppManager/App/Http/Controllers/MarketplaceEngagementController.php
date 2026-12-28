<?php

namespace Modules\AppManager\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\AppManager\App\Models\W3app;
use Modules\AppManager\App\Models\W3appLike;
use Modules\AppManager\App\Models\W3appUserReview;
use Modules\AppManager\App\Support\MarketplaceApiAuth;

class MarketplaceEngagementController extends Controller
{
    private const REVIEW_STATUS_APPROVED = 1;

    private const REVIEW_STATUS_PENDING = 2;

    public function packageLikeStatus(Request $request): JsonResponse
    {
        $slug = (string) $request->input('slug', '');
        if ($slug === '') {
            return response()->json([
                'success' => false,
                'message' => 'Missing slug parameter.',
            ], 422);
        }

        $w3app = $this->resolveLiveW3app($slug);
        if (! $w3app) {
            return response()->json([
                'success' => false,
                'message' => 'Package not found.',
            ], 404);
        }

        $likesCount = (int) W3appLike::query()->where('w3app_id', $w3app->id)->count();
        $user = MarketplaceApiAuth::user($request);
        $userLiked = false;
        if ($user) {
            $userLiked = W3appLike::query()
                ->where('w3app_id', $w3app->id)
                ->where('user_id', $user->id)
                ->exists();
        }

        return response()->json([
            'success' => true,
            'slug' => $w3app->slug,
            'likes_count' => $likesCount,
            'user_liked' => $userLiked,
        ]);
    }

    public function updatePackageLike(Request $request): JsonResponse
    {
        $data = $request->validate([
            'slug' => 'required|string|max:191',
            'like' => 'required|boolean',
        ]);

        $user = $request->user();
        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated.',
            ], 401);
        }

        $w3app = $this->resolveLiveW3app($data['slug']);
        if (! $w3app) {
            return response()->json([
                'success' => false,
                'message' => 'Package not found.',
            ], 404);
        }

        if ($data['like']) {
            W3appLike::query()->firstOrCreate([
                'w3app_id' => $w3app->id,
                'user_id' => $user->id,
            ], [
                'created_at' => now(),
            ]);
        } else {
            W3appLike::query()
                ->where('w3app_id', $w3app->id)
                ->where('user_id', $user->id)
                ->delete();
        }

        $likesCount = (int) W3appLike::query()->where('w3app_id', $w3app->id)->count();

        return response()->json([
            'success' => true,
            'slug' => $w3app->slug,
            'likes_count' => $likesCount,
            'user_liked' => (bool) $data['like'],
        ]);
    }

    public function packageRatingStats(Request $request): JsonResponse
    {
        $slug = (string) $request->input('slug', '');
        if ($slug === '') {
            return response()->json([
                'success' => false,
                'message' => 'Missing slug parameter.',
            ], 422);
        }

        $w3app = $this->resolveLiveW3app($slug);
        if (! $w3app) {
            return response()->json([
                'success' => false,
                'message' => 'Package not found.',
            ], 404);
        }

        $stats = $this->approvedRatingStats($w3app->id);
        $likesCount = (int) W3appLike::query()->where('w3app_id', $w3app->id)->count();

        $payload = [
            'success' => true,
            'slug' => $w3app->slug,
            'rating_count' => $stats['rating_count'],
            'likes_count' => $likesCount,
        ];

        if ($stats['rating_count'] > 0 && $stats['rating_average'] !== null) {
            $payload['rating_average'] = $stats['rating_average'];
        }

        $user = MarketplaceApiAuth::user($request);
        if ($user) {
            $payload['user_liked'] = W3appLike::query()
                ->where('w3app_id', $w3app->id)
                ->where('user_id', $user->id)
                ->exists();

            $ownReview = W3appUserReview::query()
                ->where('w3app_id', $w3app->id)
                ->where('user_id', $user->id)
                ->first();

            if ($ownReview) {
                $payload['user_review'] = $this->serializeOwnReview($ownReview);
            }
        }

        return response()->json($payload);
    }

    public function packageReviews(Request $request): JsonResponse
    {
        $slug = (string) $request->input('slug', '');
        if ($slug === '') {
            return response()->json([
                'success' => false,
                'message' => 'Missing slug parameter.',
            ], 422);
        }

        $w3app = $this->resolveLiveW3app($slug);
        if (! $w3app) {
            return response()->json([
                'success' => false,
                'message' => 'Package not found.',
            ], 404);
        }

        $perPage = max(1, min(50, (int) $request->input('per_page', 15)));
        $paginator = W3appUserReview::query()
            ->where('w3app_id', $w3app->id)
            ->where('status', self::REVIEW_STATUS_APPROVED)
            ->with('reviewAuthor:id,name')
            ->orderByDesc('created_at')
            ->paginate($perPage);

        $stats = $this->approvedRatingStats($w3app->id);

        $reviews = $paginator->getCollection()
            ->map(fn (W3appUserReview $review) => $this->serializePublicReview($review))
            ->values()
            ->all();

        $payload = [
            'success' => true,
            'slug' => $w3app->slug,
            'reviews' => $reviews,
            'rating_count' => $stats['rating_count'],
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ],
        ];

        if ($stats['rating_count'] > 0 && $stats['rating_average'] !== null) {
            $payload['rating_average'] = $stats['rating_average'];
        }

        $user = MarketplaceApiAuth::user($request);
        if ($user) {
            $ownReview = W3appUserReview::query()
                ->where('w3app_id', $w3app->id)
                ->where('user_id', $user->id)
                ->first();
            if ($ownReview) {
                $payload['user_review'] = $this->serializeOwnReview($ownReview);
            }
        }

        return response()->json($payload);
    }

    public function submitPackageReview(Request $request): JsonResponse
    {
        $data = $request->validate([
            'slug' => 'required|string|max:191',
            'rating' => 'required|integer|min:1|max:5',
            'title' => 'nullable|string|max:191',
            'review' => 'nullable|string|max:20000',
        ]);

        $user = $request->user();
        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated.',
            ], 401);
        }

        $w3app = $this->resolveLiveW3app($data['slug']);
        if (! $w3app) {
            return response()->json([
                'success' => false,
                'message' => 'Package not found.',
            ], 404);
        }

        $title = isset($data['title']) ? trim((string) $data['title']) : '';
        $body = isset($data['review']) ? trim((string) $data['review']) : '';
        if ($title === '' && $body === '') {
            return response()->json([
                'success' => false,
                'message' => 'Provide a review title or body.',
            ], 422);
        }

        $review = W3appUserReview::query()->firstOrNew([
            'w3app_id' => $w3app->id,
            'user_id' => $user->id,
        ]);

        $review->rating = (int) $data['rating'];
        $review->title = $title !== '' ? $title : null;
        $review->review = $body !== '' ? $body : null;
        $review->status = self::REVIEW_STATUS_PENDING;
        $review->save();

        return response()->json([
            'success' => true,
            'slug' => $w3app->slug,
            'message' => 'Review submitted and is pending moderation.',
            'review' => $this->serializeOwnReview($review),
        ]);
    }

    private function resolveLiveW3app(string $slug): ?W3app
    {
        return W3app::query()
            ->where('slug', $slug)
            ->where('status', 'L')
            ->whereHas('versions', function ($q) {
                $q->where('release_status', 1)
                    ->whereNotNull('package_file')
                    ->where('package_file', '!=', '');
            })
            ->first();
    }

    /**
     * @return array{rating_count: int, rating_average: ?float}
     */
    private function approvedRatingStats(int $w3appId): array
    {
        $query = W3appUserReview::query()
            ->where('w3app_id', $w3appId)
            ->where('status', self::REVIEW_STATUS_APPROVED);

        $count = (int) (clone $query)->count();
        if ($count === 0) {
            return ['rating_count' => 0, 'rating_average' => null];
        }

        $average = round((float) (clone $query)->avg('rating'), 1);

        return ['rating_count' => $count, 'rating_average' => $average];
    }

  /**
     * @return array<string, mixed>
     */
    private function serializePublicReview(W3appUserReview $review): array
    {
        $author = $review->reviewAuthor;

        return [
            'rating' => (int) $review->rating,
            'title' => $review->title,
            'review' => $review->review,
            'created_at' => $review->created_at?->toIso8601String(),
            'author_name' => $author?->name ?: 'User',
            'is_verified_purchase' => (bool) $review->is_verified_purchase,
            'helpful_count' => (int) $review->helpful_count,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeOwnReview(W3appUserReview $review): array
    {
        return [
            'rating' => (int) $review->rating,
            'title' => $review->title,
            'review' => $review->review,
            'status' => (int) $review->status,
            'status_label' => config('appmanager.user_review_status.'.$review->status, (string) $review->status),
            'created_at' => $review->created_at?->toIso8601String(),
            'updated_at' => $review->updated_at?->toIso8601String(),
        ];
    }
}