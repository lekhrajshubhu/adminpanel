<?php

namespace Systha\adminpanel\Http\Controllers\Api\Admin;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Systha\adminpanel\Http\Controllers\Api\Admin\Traits\HandlesAdminResources;
use Systha\Core\Models\Category;
use Systha\Core\Models\Question;
use Systha\Core\Models\ServiceGroup;
use Systha\Core\Models\ServiceGroupQuestion;
use Systha\Core\Models\ServiceItem;
use Systha\Core\Models\Tenant;

class AdminServiceGroupController extends Controller
{
    use HandlesAdminResources;

    public function filters(Request $request): JsonResponse
    {
        $categoryId = (int) $request->input('category_id', 0);

        $categories = Category::query()
            ->select(['id', 'name', 'meta'])
            ->orderBy('name')
            ->get()
            ->map(fn (Category $category): array => [
                'id' => $category->id,
                'name' => $category->name,
                'meta' => $category->meta,
            ])
            ->values();

        $groupsQuery = ServiceGroup::query()
            ->with('category:id,meta')
            ->select(['id', 'category_id', 'name', 'meta'])
            ->orderBy('name');

        if ($categoryId > 0) {
            $groupsQuery->where('category_id', $categoryId);
        }

        $serviceGroups = $groupsQuery->get()->map(fn (ServiceGroup $group): array => [
            'id' => $group->id,
            'category_id' => $group->category_id,
            'name' => $group->name,
            'meta' => array_merge(
                (array) ($group->meta ?? []),
                [
                    'icon_mdi' => data_get($group->meta, 'icon_mdi') ?? data_get($group->category?->meta, 'icon_mdi'),
                ],
            ),
        ])->values();

        return response()->json([
            'data' => [
                'categories' => $categories,
                'service_groups' => $serviceGroups,
            ],
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $query = ServiceGroup::query()
            ->with('category')
            ->withCount(['serviceItems', 'serviceGroupQuestions'])
            ->orderBy('id');

        $search = $this->search($request);
        if ($search !== null) {
            $query->where(function ($builder) use ($search): void {
                $builder
                    ->where('name', 'like', '%' . $search . '%')
                    ->orWhere('slug', 'like', '%' . $search . '%')
                    ->orWhereHas('category', function ($categoryQuery) use ($search): void {
                        $categoryQuery->where('name', 'like', '%' . $search . '%');
                    });
            });
        }

        $category = trim((string) $request->input('category', ''));
        if ($category !== '' && $category !== 'All') {
            $query->whereHas('category', function ($categoryQuery) use ($category): void {
                $categoryQuery->where('name', $category);
            });
        }

        $paginator = $query->paginate($this->perPage($request))->withQueryString();
        $paginator->through(function (ServiceGroup $group): array {
            return [
                'id' => $group->id,
                'name' => $group->name,
                'meta' => array_merge(
                    (array) ($group->meta ?? []),
                    [
                        'icon_mdi' => data_get($group->meta, 'icon_mdi') ?? data_get($group->category?->meta, 'icon_mdi'),
                    ],
                ),
                'slug' => $group->slug,
                'category' => $group->category ? [
                    'name' => $group->category->name,
                    'color' => $group->category->meta['color'] ?? null,
                    'icon' => $group->category->meta['icon_md'] ?? null,
                ] : null,
                'service_items_count' => (int) $group->service_items_count,
                'attached_questions_count' => (int) $group->service_group_questions_count,
                'updated_at' => optional($group->updated_at)->toDateTimeString(),
            ];
        });

        return $this->paginatedResponse($paginator);
    }

    public function show(ServiceGroup $serviceGroup): JsonResponse
    {
        $serviceGroup->load([
            'category',
            'serviceItems:id,service_group_id,name,slug,outcome_type,is_active',
            'serviceGroupQuestions.question' => fn ($query) => $query
                ->withCount('options')
                ->with(['options' => fn ($optionQuery) => $optionQuery->orderBy('sort_order')->orderBy('id')]),
        ]);

        $tenants = Tenant::query()
            ->whereHas('tenantServiceItems.serviceItem', fn ($query) => $query->where('service_group_id', $serviceGroup->id))
            // Eager load address to avoid N+1 queries
            ->with('address')
            ->withCount([
                'tenantServiceItems as services_in_group_count' => fn ($query) => $query->whereHas(
                    'serviceItem',
                    fn ($itemQuery) => $itemQuery->where('service_group_id', $serviceGroup->id)
                ),
            ])
            ->orderBy('name')
            ->get()
            // Map tenant fields for admin service group detail: id, name, logo_url, status, address (line_1, city), phone, code
            ->map(fn (Tenant $tenant): array => [
                'id' => $tenant->id,
                'name' => $tenant->name,
                'logo_url' => $tenant->logo,
                'status' => $tenant->status,
                // Robust address mapping for admin/tenant flows
                'address_line' => $tenant->address ? [
                    'line_1' => $tenant->address->line_1 ?? null,
                    'city' => $tenant->address->city ?? null,
                    'state' => $tenant->address->state ?? null,
                ] : null,
                'phone' => $tenant->phone,
                'code' => $tenant->code,
            ])
            ->values();

        $groupQuestions = $serviceGroup->serviceGroupQuestions
            ->sortBy([['sort_order', 'asc'], ['id', 'asc']])
            ->values()
            ->map(function ($link) use ($serviceGroup): array {
                $isServiceItemsQuestion = $link->question?->code === 'service_items';
                $dynamicServiceItemOptions = $isServiceItemsQuestion
                    ? $serviceGroup->serviceItems
                        ->sortBy('id')
                        ->values()
                        ->map(fn (ServiceItem $item): array => [
                            'id' => $item->id,
                            'label' => $item->name,
                            'value' => (string) $item->id,
                            'price_adjustment' => 0,
                        ])
                        ->all()
                    : [];

                return [
                    'question_id' => $link->question_id,
                    'code' => $link->question?->code,
                    'title' => $link->question?->title,
                    'field_type' => $link->question?->field_type,
                    'options_count' => $isServiceItemsQuestion
                        ? count($dynamicServiceItemOptions)
                        : (int) ($link->question?->options_count ?? 0),
                    'options' => $isServiceItemsQuestion
                        ? $dynamicServiceItemOptions
                        : ($link->question?->options?->map(fn ($option): array => [
                        'id' => $option->id,
                        'label' => $option->label,
                        'value' => $option->value,
                        'price_adjustment' => $option->price_adjustment,
                    ])->values()->all() ?? []),
                    'sort_order' => (int) $link->sort_order,
                    'is_start' => (bool) $link->is_start,
                ];
            });

        return response()->json([
            'data' => [
                'id' => $serviceGroup->id,
                'name' => $serviceGroup->name,
                'slug' => $serviceGroup->slug,
                'meta' => $serviceGroup->meta,
                'category_name' => $serviceGroup->category?->name,
                'service_items' => $serviceGroup->serviceItems
                    ->sortBy('name')
                    ->values()
                    ->map(fn (ServiceItem $item): array => [
                        'id' => $item->id,
                        'name' => $item->name,
                        'slug' => $item->slug,
                        'outcome_type' => $item->outcome_type,
                        'is_active' => (bool) $item->is_active,
                    ]),
                'group_questions' => $groupQuestions,
                'tenants' => $tenants,
            ],
        ]);
    }

    public function upsertQuestion(Request $request, ServiceGroup $serviceGroup): JsonResponse
    {
        $payload = $request->validate([
            'question_id' => ['required', 'integer', 'exists:svc_questions,id'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_start' => ['nullable', 'boolean'],
        ]);

        $isStart = (bool) ($payload['is_start'] ?? false);
        if ($isStart) {
            ServiceGroupQuestion::query()
                ->where('service_group_id', $serviceGroup->id)
                ->update(['is_start' => false]);
        }

        ServiceGroupQuestion::query()->updateOrCreate(
            [
                'service_group_id' => $serviceGroup->id,
                'question_id' => (int) $payload['question_id'],
            ],
            [
                'sort_order' => (int) ($payload['sort_order'] ?? 0),
                'is_start' => $isStart,
            ]
        );

        return $this->show($serviceGroup->fresh());
    }

    public function updateQuestion(
        Request $request,
        ServiceGroup $serviceGroup,
        Question $question
    ): JsonResponse {
        $payload = $request->validate([
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_start' => ['nullable', 'boolean'],
        ]);

        $link = ServiceGroupQuestion::query()
            ->where('service_group_id', $serviceGroup->id)
            ->where('question_id', $question->id)
            ->firstOrFail();

        $isStart = array_key_exists('is_start', $payload) ? (bool) $payload['is_start'] : (bool) $link->is_start;
        if ($isStart) {
            ServiceGroupQuestion::query()
                ->where('service_group_id', $serviceGroup->id)
                ->update(['is_start' => false]);
        }

        $link->update([
            'sort_order' => array_key_exists('sort_order', $payload) ? (int) $payload['sort_order'] : (int) $link->sort_order,
            'is_start' => $isStart,
        ]);

        return $this->show($serviceGroup->fresh());
    }

    public function deleteQuestion(ServiceGroup $serviceGroup, Question $question): JsonResponse
    {
        ServiceGroupQuestion::query()
            ->where('service_group_id', $serviceGroup->id)
            ->where('question_id', $question->id)
            ->delete();

        return $this->show($serviceGroup->fresh());
    }
}
