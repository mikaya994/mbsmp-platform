<?php

namespace App\Services;

use App\Models\Category;
use Illuminate\Support\Collection;

class CategoryTree
{
    /**
     * Returns root categories with nested children (recursive, unlimited depth).
     * Each category has its children eager-loaded in the "children" relation.
     *
     * @return Collection<int, Category>
     */
    public static function forBusiness(int $businessId, bool $publicOnly = false): Collection
    {
        $query = Category::withoutGlobalScopes()
            ->where('business_id', $businessId)
            ->orderBy('sort_order')
            ->orderBy('name');

        if ($publicOnly) {
            $query->where('is_active', true)->where('is_visible', true);
        }

        $all = $query->get();
        $byParent = $all->groupBy(fn ($c) => $c->parent_id ?? 0);

        $build = function ($parentId) use (&$build, $byParent) {
            return $byParent->get($parentId, collect())->map(function ($category) use ($build) {
                $category->setRelation('children', $build($category->id));

                return $category;
            })->values();
        };

        return $build(0);
    }

    /**
     * Flatten a tree into rows: [['category' => Category, 'depth' => int], ...].
     */
    public static function flatten(Collection $tree, int $depth = 0): array
    {
        $rows = [];
        foreach ($tree as $category) {
            $rows[] = ['category' => $category, 'depth' => $depth];
            $children = $category->relationLoaded('children') ? $category->children : collect();
            if ($children->isNotEmpty()) {
                $rows = array_merge($rows, self::flatten($children, $depth + 1));
            }
        }

        return $rows;
    }

    /** Options for parent select: [id => "-- Name"] */
    public static function options(int $businessId, ?int $excludeId = null): array
    {
        $rows = self::flatten(self::forBusiness($businessId));
        $excluded = [];
        if ($excludeId) {
            $cat = Category::withoutGlobalScopes()->find($excludeId);
            if ($cat) {
                $excluded = array_merge([$cat->id], $cat->descendantIds());
            }
        }
        $options = [];
        foreach ($rows as $row) {
            if (in_array($row['category']->id, $excluded, true)) {
                continue;
            }
            $options[$row['category']->id] = str_repeat('— ', $row['depth']) . $row['category']->name;
        }

        return $options;
    }
}
