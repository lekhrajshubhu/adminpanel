<?php

namespace Systha\adminpanel\Http\Controllers\Api\Admin;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Systha\adminpanel\Http\Controllers\Api\Admin\Traits\HandlesAdminResources;
use Systha\Core\Models\Question;
use Systha\Core\Models\ServiceItem;
use Systha\Core\Models\ServiceItemQuestion;
use Systha\Core\Models\TenantServiceItem;

class AdminServiceItemController extends Controller
{
    use HandlesAdminResources;

    public function overview(ServiceItem $serviceItem): JsonResponse
    {
        $serviceItem->load(['serviceGroup.category']);
        $serviceItem->loadCount(['questions', 'directQuestions', 'tenantServiceItems']);

        return response()->json([
            'data' => [
                'id' => $serviceItem->id,
                'name' => $serviceItem->name,
                'slug' => $serviceItem->slug,
                'meta' => $serviceItem->meta,
                'mobile_route_name' => data_get($serviceItem->meta, 'mobile_route_name'),
                'outcome_type' => $serviceItem->outcome_type,
                'is_active' => (bool) $serviceItem->is_active,
                'category_name' => $serviceItem->serviceGroup?->category?->name,
                'group_name' => $serviceItem->serviceGroup?->name,
                'attached_questions_count' => (int) $serviceItem->questions_count + (int) $serviceItem->direct_questions_count,
                'transitions_count' => 0,
                'tenants_count' => (int) $serviceItem->tenant_service_items_count,
            ],
        ]);
    }

    public function questions(ServiceItem $serviceItem): JsonResponse
    {
        $serviceItem->load([
            'serviceItemQuestions.question.options' => function ($query): void {
                $query->orderBy('sort_order')->orderBy('id');
            },
            'serviceItemQuestions.question.previousQuestion',
            'serviceItemQuestions.question.nextQuestion',
            'directQuestions.options' => function ($query): void {
                $query->orderBy('sort_order')->orderBy('id');
            },
            'directQuestions.previousQuestion',
            'directQuestions.nextQuestion',
        ]);

        $payload = $this->questionsPayload($serviceItem);

        return response()->json([
            'data' => $payload,
        ]);
    }

    public function tenants(ServiceItem $serviceItem): JsonResponse
    {
        $serviceItem->load(['tenantServiceItems.tenant.address']);

        $tenants = $serviceItem->tenantServiceItems->map(function (TenantServiceItem $mapping) {
            $tenant = $mapping->tenant;
            return [
                'name' => $tenant?->name,
                'logo_url' => $tenant?->logo,
                'base_price' => $mapping->currency && $mapping->base_price !== null
                    ? $mapping->currency . ' ' . $mapping->base_price
                    : null,
                'lead_time_hours' => $mapping->lead_time_hours,
                'status' => $tenant?->status,
                'address' => [
                    'line_1' => $tenant?->address?->line_1,
                    'city' => $tenant?->address?->city,
                    'state' => $tenant?->address?->state,
                ],
            ];
        });

        return response()->json([
            'data' => [
                'tenants_count' => $tenants->count(),
                'tenants' => $tenants,
            ],
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $query = ServiceItem::query()
            ->with(['serviceGroup.category'])
            ->withCount(['questions', 'directQuestions', 'requests', 'tenantServiceItems'])
            ->orderBy('id');

        $categoryId = (int) $request->input('category_id', 0);
        if ($categoryId > 0) {
            $query->whereHas('serviceGroup', function ($groupQuery) use ($categoryId): void {
                $groupQuery->where('category_id', $categoryId);
            });
        }

        $serviceGroupId = (int) $request->input('service_group_id', 0);
        if ($serviceGroupId > 0) {
            $query->where('service_group_id', $serviceGroupId);
        }

        $search = $this->search($request);
        if ($search !== null) {
            $query->where(function ($builder) use ($search): void {
                $builder
                    ->where('name', 'like', '%' . $search . '%')
                    ->orWhere('slug', 'like', '%' . $search . '%')
                    ->orWhere('outcome_type', 'like', '%' . $search . '%')
                    ->orWhereHas('serviceGroup', function ($groupQuery) use ($search): void {
                        $groupQuery
                            ->where('name', 'like', '%' . $search . '%')
                            ->orWhereHas('category', function ($categoryQuery) use ($search): void {
                                $categoryQuery->where('name', 'like', '%' . $search . '%');
                            });
                    });
            });
        }

        $paginator = $query->paginate($this->perPage($request))->withQueryString();
        $paginator->through(function (ServiceItem $service): array {
            return [
                'id' => $service->id,
                'name' => $service->name,
                'slug' => $service->slug,
                'category_name' => $service->serviceGroup?->category?->name,
                'category_meta' => $service->serviceGroup?->category?->meta,
                'group_name' => $service->serviceGroup?->name,
                'group_meta' => $service->serviceGroup?->meta,
                'outcome_type' => $service->outcome_type,
                'is_active' => (bool) $service->is_active,
                'meta' => $service->meta,
                'mobile_route_name' => data_get($service->meta, 'mobile_route_name'),
                'attached_questions_count' => (int) $service->questions_count + (int) $service->direct_questions_count,
                'requests_count' => (int) $service->requests_count,
                'tenants_count' => (int) $service->tenant_service_items_count,
                'updated_at' => optional($service->updated_at)->toDateTimeString(),
            ];
        });

        return $this->paginatedResponse($paginator);
    }

    public function show(ServiceItem $serviceItem): JsonResponse
    {
        $serviceItem->load([
            'serviceGroup.category',
            'serviceItemQuestions.question.options' => function ($query): void {
                $query->orderBy('sort_order')->orderBy('id');
            },
            'serviceItemQuestions.question.previousQuestion',
            'serviceItemQuestions.question.nextQuestion',
            'directQuestions.options' => function ($query): void {
                $query->orderBy('sort_order')->orderBy('id');
            },
            'directQuestions.previousQuestion',
            'directQuestions.nextQuestion',
            'tenantServiceItems.tenant',
        ]);

        $questionsPayload = $this->questionsPayload($serviceItem);
        $tenantsPayload = $this->tenantsPayload($serviceItem);

        return response()->json([
            'data' => [
                'id' => $serviceItem->id,
                'name' => $serviceItem->name,
                'slug' => $serviceItem->slug,
                'meta' => $serviceItem->meta,
                'mobile_route_name' => data_get($serviceItem->meta, 'mobile_route_name'),
                'outcome_type' => $serviceItem->outcome_type,
                'is_active' => (bool) $serviceItem->is_active,
                'category_name' => $serviceItem->serviceGroup?->category?->name,
                'group_name' => $serviceItem->serviceGroup?->name,
                'attached_questions_count' => (int) ($questionsPayload['attached_questions_count'] ?? 0),
                'transitions_count' => 0,
                'tenants_count' => (int) ($tenantsPayload['tenants_count'] ?? 0),
                'questions' => $questionsPayload['questions'] ?? [],
                'question_flow' => [],
                'tenants' => $tenantsPayload['tenants'] ?? [],
            ],
        ]);
    }

    public function upsertQuestion(Request $request, ServiceItem $serviceItem): JsonResponse
    {
        $payload = $request->validate([
            'question_id' => ['required', 'integer', 'exists:svc_questions,id'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_start' => ['nullable', 'boolean'],
        ]);

        $isStart = (bool) ($payload['is_start'] ?? false);
        if ($isStart) {
            ServiceItemQuestion::query()
                ->where('service_item_id', $serviceItem->id)
                ->update(['is_start' => false]);
        }

        ServiceItemQuestion::query()->updateOrCreate(
            [
                'service_item_id' => $serviceItem->id,
                'question_id' => (int) $payload['question_id'],
            ],
            [
                'sort_order' => (int) ($payload['sort_order'] ?? 0),
                'is_start' => $isStart,
            ]
        );

        return $this->show($serviceItem->fresh());
    }

    public function updateQuestion(
        Request $request,
        ServiceItem $serviceItem,
        Question $question
    ): JsonResponse {
        $payload = $request->validate([
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_start' => ['nullable', 'boolean'],
        ]);

        $link = ServiceItemQuestion::query()
            ->where('service_item_id', $serviceItem->id)
            ->where('question_id', $question->id)
            ->firstOrFail();

        $isStart = array_key_exists('is_start', $payload) ? (bool) $payload['is_start'] : (bool) $link->is_start;
        if ($isStart) {
            ServiceItemQuestion::query()
                ->where('service_item_id', $serviceItem->id)
                ->update(['is_start' => false]);
        }

        $link->update([
            'sort_order' => array_key_exists('sort_order', $payload) ? (int) $payload['sort_order'] : (int) $link->sort_order,
            'is_start' => $isStart,
        ]);

        return $this->show($serviceItem->fresh());
    }

    public function deleteQuestion(ServiceItem $serviceItem, Question $question): JsonResponse
    {
        ServiceItemQuestion::query()
            ->where('service_item_id', $serviceItem->id)
            ->where('question_id', $question->id)
            ->delete();

        return $this->show($serviceItem->fresh());
    }

    private function questionsPayload(ServiceItem $serviceItem): array
    {
        $pivotQuestionIds = $serviceItem->serviceItemQuestions->pluck('question_id')->all();
        $directOnlyQuestions = $serviceItem->directQuestions
            ->whereNotIn('id', $pivotQuestionIds)
            ->values();

        $attachedQuestions = $serviceItem->serviceItemQuestions
            ->sortBy([['sort_order', 'asc'], ['id', 'asc']])
            ->values()
            ->map(function ($link): array {
                $question = $link->question;

                return [
                    'source' => 'pivot',
                    'sort_order' => (int) $link->sort_order,
                    'is_start' => (bool) $link->is_start,
                    'id' => $question?->id,
                    'code' => $question?->code,
                    'title' => $question?->title,
                    'field_type' => $question?->field_type,
                    'is_required' => (bool) $question?->is_required,
                    'is_active' => (bool) $question?->is_active,
                    'previous_question_code' => $question?->previousQuestion?->code,
                    'next_question_code' => $question?->nextQuestion?->code,
                    'options' => $question?->options?->map(fn ($option): array => [
                        'id' => $option->id,
                        'label' => $option->label,
                        'value' => $option->value,
                        'price_adjustment' => $option->price_adjustment,
                        'next_question_id' => $option->next_question_id,
                    ])->values(),
                ];
            });

        $directQuestions = $directOnlyQuestions->map(function ($question): array {
            return [
                'source' => 'direct',
                'sort_order' => null,
                'is_start' => (bool) $question->is_start,
                'id' => $question->id,
                'code' => $question->code,
                'title' => $question->title,
                'field_type' => $question->field_type,
                'is_required' => (bool) $question->is_required,
                'is_active' => (bool) $question->is_active,
                'previous_question_code' => $question->previousQuestion?->code,
                'next_question_code' => $question->nextQuestion?->code,
                'options' => $question->options->map(fn ($option): array => [
                    'id' => $option->id,
                    'label' => $option->label,
                    'value' => $option->value,
                    'price_adjustment' => $option->price_adjustment,
                    'next_question_id' => $option->next_question_id,
                ])->values(),
            ];
        });

        $questions = $attachedQuestions->concat($directQuestions)->values();

        return [
            'attached_questions_count' => $questions->count(),
            'questions' => $questions,
        ];
    }

    private function tenantsPayload(ServiceItem $serviceItem): array
    {
        $tenants = $serviceItem->tenantServiceItems
            ->sortBy([['id', 'asc']])
            ->values()
            ->map(fn (TenantServiceItem $mapping): array => [
                'id' => $mapping->id,
                'tenant_id' => $mapping->tenant_id,
                'tenant_name' => $mapping->tenant?->name,
                'tenant_slug' => $mapping->tenant?->slug,
                'logo_url' => data_get($mapping->tenant?->meta, 'logo_url'),
                'email' => $mapping->tenant?->email,
                'phone' => $mapping->tenant?->phone,
                'is_active' => (bool) $mapping->is_active,
                'base_price' => $mapping->base_price,
                'currency' => $mapping->currency,
                'lead_time_hours' => $mapping->lead_time_hours,
            ]);

        return [
            'tenants_count' => $tenants->count(),
            'tenants' => $tenants,
        ];
    }
}
