<?php

namespace Modules\AppManager\App\Support;

use Illuminate\Support\Collection;
use Modules\AppManager\App\Models\W3appCategory;

class W3appCategoryTree
{
    /**
     * @return Collection<int, W3appCategory>
     */
    public static function rootsWithChildren(): Collection
    {
        $all = W3appCategory::query()
            ->where('status', 'active')
            ->orderBy('sort_order')
            ->orderBy('title')
            ->get();

        $byParent = $all->groupBy(fn (W3appCategory $c) => (string) ($c->parent_id ?? ''));

        return $all
            ->whereNull('parent_id')
            ->values()
            ->each(function (W3appCategory $root) use ($byParent) {
                $root->setRelation(
                    'children',
                    $byParent->get((string) $root->id, collect())->values()
                );
            });
    }
}