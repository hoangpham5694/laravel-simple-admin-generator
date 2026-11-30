<?php

namespace HoangPhamDev\SimpleAdminGenerator\Services;

use HoangPhamDev\SimpleAdminGenerator\Enums\AdminMenuLinkType;
use HoangPhamDev\SimpleAdminGenerator\Models\AdminMenuItem;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

class AdminMenuManager
{
    public function __construct(private readonly MenuUrlResolver $urlResolver)
    {
    }

    public function sidebarTree(): Collection
    {
        try {
            if (!Schema::hasTable('admin_menu_items')) {
                return collect();
            }

            $items = AdminMenuItem::query()
                ->whereNull('parent_id')
                ->where('is_active', true)
                ->with('childrenRecursive')
                ->ordered()
                ->get();

            $isSuperUser = (int) Auth::guard('admin')->user()?->is_super_user === 1;

            return $this->decorate($items, $isSuperUser);
        } catch (Throwable) {
            return collect();
        }
    }

    private function decorate(Collection $items, bool $isSuperUser): Collection
    {
        return $items
            ->filter(fn (AdminMenuItem $item): bool => $this->isVisible($item, $isSuperUser))
            ->map(function (AdminMenuItem $item) use ($isSuperUser): AdminMenuItem {
                $children = $this->decorate($item->childrenRecursive, $isSuperUser);
                $item->setRelation('childrenRecursive', $children);
                $item->setAttribute('resolved_url', $this->urlResolver->resolve($item));
                $item->setAttribute(
                    'menu_active',
                    $this->urlResolver->isCurrent($item)
                    || $children->contains(
                        fn (AdminMenuItem $child): bool => (bool) $child->menu_active
                    )
                );

                return $item;
            })
            ->values();
    }

    private function isVisible(AdminMenuItem $item, bool $isSuperUser): bool
    {
        $requiresSuperUser = in_array($item->key, ['administrators', 'system'], true)
            || Str::startsWith($item->key, ['administrators.', 'system.'])
            || ($item->link_type === AdminMenuLinkType::Route
                && (Str::startsWith((string) $item->target, ['sag.admin.', 'sag.menu.'])
                    || $item->target === 'sag.notifications.index'));

        if ($requiresSuperUser && !$isSuperUser) {
            return false;
        }

        return empty($item->permission) || Gate::allows($item->permission);
    }
}
