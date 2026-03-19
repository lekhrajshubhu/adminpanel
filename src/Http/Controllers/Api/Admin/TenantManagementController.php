<?php

namespace Systha\adminpanel\Http\Controllers\Api\Admin;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Systha\adminpanel\Http\Controllers\Api\Admin\Traits\HandlesAdminResources;
use Systha\Core\Models\Tenant;
use Systha\Core\Models\TenantServiceItem;

class TenantManagementController extends Controller
{
    use HandlesAdminResources;

    public function index(Request $request): JsonResponse
    {
        $query = Tenant::query()
            ->withCount(['tenantServiceItems', 'requestTenantQuotes','members'])
            ->orderBy('id');

        $search = $this->search($request);
        if ($search !== null) {
            $query->where(function ($builder) use ($search): void {
                $builder
                    ->where('name', 'like', '%' . $search . '%')
                    ->orWhere('code', 'like', '%' . $search . '%')
                    ->orWhere('phone', 'like', '%' . $search . '%');
            });
        }

        $paginator = $query->paginate($this->perPage($request))->withQueryString();
        $paginator->through(function (Tenant $tenant): array {
            return [
                'id' => $tenant->id,
                'name' => $tenant->name,
                'logo' => $tenant->logo,
                'code' => $tenant->code,
                'status' => $tenant->status,
                'timezone' => $tenant->timezone,
                'currency' => $tenant->currency,
                'phone' => $tenant->phone,
                'joined_on' => optional($tenant->created_at)->toDateTimeString(),
                'services_count' => (int) $tenant->tenant_service_items_count,
                'quotes_count' => (int) $tenant->request_tenant_quotes_count,
                'members_count' => (int) $tenant->members_count,
            ];
        });

        return $this->paginatedResponse($paginator);
    }

    public function show(Tenant $tenant): JsonResponse
    {
        $tenant->load([
            'address',
            'members' => fn ($query) => $query->with(['person', 'role'])->orderBy('id'),
        ])->loadCount(['tenantServiceItems', 'requestTenantQuotes', 'members']);

        return response()->json([
            'data' => [
                'id' => $tenant->id,
                'name' => $tenant->name,
                'logo' => $tenant->logo,
                'code' => $tenant->code,
                'phone' => $tenant->phone,
                'status' => $tenant->status,
                'timezone' => $tenant->timezone,
                'currency' => $tenant->currency,
                'is_active' => (bool) $tenant->is_active,
                'is_verified' => (bool) $tenant->is_verified,
                'meta' => $tenant->meta,
                'services_count' => (int) $tenant->tenant_service_items_count,
                'quotes_count' => (int) $tenant->request_tenant_quotes_count,
                'members_count' => (int) $tenant->members_count,
                'address' => $tenant->address ? [
                    'type' => $tenant->address->type,
                    'line_1' => $tenant->address->line_1,
                    'line_2' => $tenant->address->line_2,
                    'city' => $tenant->address->city,
                    'state' => $tenant->address->state,
                    'zip' => $tenant->address->zip,
                    'country' => $tenant->address->country,
                    'lat' => $tenant->address->lat,
                    'lng' => $tenant->address->lng,
                    'is_primary' => (bool) $tenant->address->is_primary,
                ] : null,
                'members' => $tenant->members->map(fn ($member): array => [
                    'id' => $member->id,
                    'first_name' => $member->first_name,
                    'last_name' => $member->last_name,
                    'email' => $member->email,
                    'phone' => $member->person?->phone,
                    'mobile' => $member->person?->mobile,
                    'role' => $member->role?->name,
                    'status' => $member->status,
                    'is_active' => (bool) $member->is_active,
                    'joined_at' => optional($member->joined_at)->toDateTimeString(),
                    'last_login_at' => optional($member->last_login_at)->toDateTimeString(),
                    'email_verified_at' => optional($member->email_verified_at)->toDateTimeString(),
                ])->values(),
                'created_at' => optional($tenant->created_at)->toDateTimeString(),
                'updated_at' => optional($tenant->updated_at)->toDateTimeString(),
            ],
        ]);
    }

    public function services(Request $request, Tenant $tenant): JsonResponse
    {
        $query = TenantServiceItem::query()
            ->where('tenant_id', $tenant->id)
            ->with([
                'serviceItem.serviceGroup.category',
                'serviceItem.serviceGroup.serviceGroupQuestions.question',
                'serviceItem.serviceGroup.serviceGroupQuestions.question.options',
                'serviceItem.serviceItemQuestions.question',
                'serviceItem.serviceItemQuestions.question.options',
                'serviceItem.directQuestions',
                'serviceItem.directQuestions.options',
            ])
            ->orderByDesc('id');

        $search = $this->search($request);
        if ($search !== null) {
            $query->where(function ($builder) use ($search): void {
                $builder
                    ->whereHas('serviceItem', function ($serviceItemQuery) use ($search): void {
                        $serviceItemQuery
                            ->where('name', 'like', '%' . $search . '%')
                            ->orWhere('slug', 'like', '%' . $search . '%')
                            ->orWhereHas('serviceGroup', function ($groupQuery) use ($search): void {
                                $groupQuery
                                    ->where('name', 'like', '%' . $search . '%')
                                    ->orWhereHas('category', function ($categoryQuery) use ($search): void {
                                        $categoryQuery->where('name', 'like', '%' . $search . '%');
                                    });
                            });
                    })
                    ->orWhere('currency', 'like', '%' . $search . '%');
            });
        }

        $paginator = $query->paginate($this->perPage($request))->withQueryString();
        $paginator->through(function (TenantServiceItem $mapping): array {
            $serviceItem = $mapping->serviceItem;

            $groupFlow = collect($serviceItem?->serviceGroup?->serviceGroupQuestions ?? [])
                ->sortBy([['sort_order', 'asc'], ['id', 'asc']])
                ->values()
                ->map(fn ($link): array => [
                    'id' => $link->question?->id,
                    'code' => $link->question?->code,
                    'title' => $link->question?->title,
                    'field_type' => $link->question?->field_type,
                    'is_required' => (bool) ($link->question?->is_required ?? false),
                    'is_active' => (bool) ($link->question?->is_active ?? false),
                    'previous_question_id' => $link->question?->previous_question_id,
                    'next_question_id' => $link->question?->next_question_id,
                    'source' => 'group',
                    'sort_order' => (int) $link->sort_order,
                    'is_start' => (bool) $link->is_start,
                    'options' => collect($link->question?->options ?? [])
                        ->sortBy([['sort_order', 'asc'], ['id', 'asc']])
                        ->values()
                        ->map(fn ($option): array => [
                            'id' => $option->id,
                            'label' => $option->label,
                            'value' => $option->value,
                            'price_adjustment' => $option->price_adjustment,
                            'next_question_id' => $option->next_question_id,
                        ])->values(),
                ])
                ->filter(fn (array $row): bool => $row['id'] !== null);

            $itemFlow = collect($serviceItem?->serviceItemQuestions ?? [])
                ->sortBy([['sort_order', 'asc'], ['id', 'asc']])
                ->values()
                ->map(fn ($link): array => [
                    'id' => $link->question?->id,
                    'code' => $link->question?->code,
                    'title' => $link->question?->title,
                    'field_type' => $link->question?->field_type,
                    'is_required' => (bool) ($link->question?->is_required ?? false),
                    'is_active' => (bool) ($link->question?->is_active ?? false),
                    'previous_question_id' => $link->question?->previous_question_id,
                    'next_question_id' => $link->question?->next_question_id,
                    'source' => 'item',
                    'sort_order' => (int) $link->sort_order,
                    'is_start' => (bool) $link->is_start,
                    'options' => collect($link->question?->options ?? [])
                        ->sortBy([['sort_order', 'asc'], ['id', 'asc']])
                        ->values()
                        ->map(fn ($option): array => [
                            'id' => $option->id,
                            'label' => $option->label,
                            'value' => $option->value,
                            'price_adjustment' => $option->price_adjustment,
                            'next_question_id' => $option->next_question_id,
                        ])->values(),
                ])
                ->filter(fn (array $row): bool => $row['id'] !== null);

            $directFlow = collect($serviceItem?->directQuestions ?? [])
                ->sortBy([['id', 'asc']])
                ->values()
                ->map(fn ($question): array => [
                    'id' => $question->id,
                    'code' => $question->code,
                    'title' => $question->title,
                    'field_type' => $question->field_type,
                    'is_required' => (bool) $question->is_required,
                    'is_active' => (bool) $question->is_active,
                    'previous_question_id' => $question->previous_question_id,
                    'next_question_id' => $question->next_question_id,
                    'source' => 'direct',
                    'sort_order' => null,
                    'is_start' => (bool) $question->is_start,
                    'options' => $question->options
                        ->sortBy([['sort_order', 'asc'], ['id', 'asc']])
                        ->values()
                        ->map(fn ($option): array => [
                            'id' => $option->id,
                            'label' => $option->label,
                            'value' => $option->value,
                            'price_adjustment' => $option->price_adjustment,
                            'next_question_id' => $option->next_question_id,
                        ])->values(),
                ]);

            $questionFlow = $groupFlow
                ->concat($itemFlow)
                ->concat($directFlow)
                ->unique('id')
                ->values();

            return [
                'id' => $mapping->id,
                'service_item_id' => $mapping->service_item_id,
                'service_name' => $mapping->serviceItem?->name,
                'service_slug' => $mapping->serviceItem?->slug,
                'category_name' => $mapping->serviceItem?->serviceGroup?->category?->name,
                'group_name' => $mapping->serviceItem?->serviceGroup?->name,
                'is_active' => (bool) $mapping->is_active,
                'base_price' => $mapping->base_price,
                'currency' => $mapping->currency,
                'lead_time_hours' => $mapping->lead_time_hours,
                'question_count' => $questionFlow->count(),
                'question_flow' => $questionFlow,
                'updated_at' => optional($mapping->updated_at)->toDateTimeString(),
            ];
        });

        return $this->paginatedResponse($paginator);
    }
}
