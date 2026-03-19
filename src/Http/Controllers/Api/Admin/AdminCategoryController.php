<?php

namespace Systha\adminpanel\Http\Controllers\Api\Admin;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Systha\adminpanel\Http\Controllers\Api\Admin\Traits\HandlesAdminResources;
use Systha\Core\Models\Category;
use Systha\Core\Models\ServiceGroup;
use Systha\Core\Models\Tenant;
use Systha\Core\Models\TenantServiceItem;

class AdminCategoryController extends Controller
{
    use HandlesAdminResources;

    public function index(Request $request): JsonResponse
    {
        $query = Category::query()
            ->with(['serviceGroups.serviceItems'])
            ->orderBy('id');

        $search = $this->search($request);
        if ($search !== null) {
            $query->where(function ($builder) use ($search): void {
                $builder
                    ->where('name', 'like', '%' . $search . '%')
                    ->orWhere('slug', 'like', '%' . $search . '%');
            });
        }

        $paginator = $query->paginate($this->perPage($request))->withQueryString();
        $paginator->through(function (Category $category): array {
            $serviceItemsCount = $category->serviceGroups->sum(
                fn ($group) => $group->serviceItems->count(),
            );

            return [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
                'meta' => $category->meta,
                'service_groups_count' => $category->serviceGroups->count(),
                'service_items_count' => $serviceItemsCount,
                'updated_at' => optional($category->updated_at)->toDateTimeString(),
            ];
        });

        return $this->paginatedResponse($paginator);
    }

    public function show(Category $serviceCategory): JsonResponse
    {
        $serviceCategory->load('serviceGroups');

        $groups = ServiceGroup::query()
            ->where('category_id', $serviceCategory->id)
            ->withCount('serviceItems')
            ->orderBy('id')
            ->get();

        $groupIds = $groups->pluck('id')->all();
        $tenantsByGroup = collect();
        if ($groupIds !== []) {
            $tenantsByGroup = TenantServiceItem::query()
                ->join('svc_service_items', 'svc_service_items.id', '=', 'svc_tenant_service_items.service_item_id')
                ->whereIn('svc_service_items.service_group_id', $groupIds)
                ->selectRaw('svc_service_items.service_group_id as service_group_id, COUNT(DISTINCT svc_tenant_service_items.tenant_id) as tenants_count')
                ->groupBy('svc_service_items.service_group_id')
                ->pluck('tenants_count', 'service_group_id');
        }

        $tenants = Tenant::query()
            ->whereHas('tenantServiceItems.serviceItem', fn ($query) => $query->whereIn('service_group_id', $groupIds))
            ->withCount([
                'tenantServiceItems as services_in_group_count' => fn ($query) => $query->whereHas(
                    'serviceItem',
                    fn ($itemQuery) => $itemQuery->whereIn('service_group_id', $groupIds)
                ),
            ])
            ->orderBy('name')
            ->get()
            ->map(fn (Tenant $tenant): array => [
                'id' => $tenant->id,
                'name' => $tenant->name,
                'slug' => $tenant->slug,
                'email' => $tenant->email,
                'phone' => $tenant->phone,
                'logo_url' => data_get($tenant->meta, 'logo_url'),
                'is_active' => (bool) $tenant->is_active,
                'services_in_group_count' => (int) ($tenant->services_in_group_count ?? 0),
            ])
            ->values();

        $serviceItemsCount = (int) $groups->sum('service_items_count');

        return response()->json([
            'data' => [
                'id' => $serviceCategory->id,
                'name' => $serviceCategory->name,
                'slug' => $serviceCategory->slug,
                'meta' => $serviceCategory->meta,
                'service_groups_count' => $groups->count(),
                'service_items_count' => $serviceItemsCount,
                'tenants_count' => $tenants->count(),
                'groups' => $groups->map(fn (ServiceGroup $group): array => [
                    'id' => $group->id,
                    'name' => $group->name,
                    'slug' => $group->slug,
                    'meta' => $group->meta,
                    'service_items_count' => (int) ($group->service_items_count ?? 0),
                    'tenants_count' => (int) ($tenantsByGroup->get($group->id) ?? 0),
                    'updated_at' => optional($group->updated_at)->toDateTimeString(),
                ])->values(),
                'tenants' => $tenants,
            ],
        ]);
    }
}
