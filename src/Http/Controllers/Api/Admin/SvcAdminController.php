<?php

namespace Systha\adminpanel\Http\Controllers\Api\Admin;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Systha\Core\Models\Category;
use Systha\Core\Models\CustomerRequest;
use Systha\Core\Models\ServiceItem;

class SvcAdminController extends Controller
{
    public function overview(): JsonResponse
    {
        $statusCounts = CustomerRequest::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return response()->json([
            'data' => [
                'counts' => [
                    'categories' => Category::query()->count(),
                    'service_items' => ServiceItem::query()->count(),
                    'active_items' => ServiceItem::query()->where('is_active', true)->count(),
                    'requests' => CustomerRequest::query()->count(),
                ],
                'request_status' => [
                    'draft' => (int) ($statusCounts['draft'] ?? 0),
                    'submitted' => (int) ($statusCounts['submitted'] ?? 0),
                    'in_progress' => (int) ($statusCounts['in_progress'] ?? 0),
                    'completed' => (int) ($statusCounts['completed'] ?? 0),
                    'cancelled' => (int) ($statusCounts['cancelled'] ?? 0),
                ],
            ],
        ]);
    }

    public function catalog(): JsonResponse
    {
        $categories = Category::query()
            ->with([
                'serviceGroups' => fn ($query) => $query
                    ->orderBy('name')
                    ->with([
                        'serviceItems' => fn ($itemQuery) => $itemQuery->orderBy('name'),
                    ]),
            ])
            ->orderBy('name')
            ->get();

        $payload = $categories->map(function (Category $category): array {
            return [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
                'groups' => $category->serviceGroups->map(function ($group): array {
                    return [
                        'id' => $group->id,
                        'name' => $group->name,
                        'slug' => $group->slug,
                        'items' => $group->serviceItems->map(function ($item): array {
                            return [
                                'id' => $item->id,
                                'name' => $item->name,
                                'slug' => $item->slug,
                                'outcome_type' => $item->outcome_type,
                                'is_active' => (bool) $item->is_active,
                            ];
                        })->values(),
                    ];
                })->values(),
            ];
        })->values();

        return response()->json(['data' => $payload]);
    }

    public function requests(ServiceItem $serviceItem): JsonResponse
    {
        $requests = CustomerRequest::query()
            ->where('service_item_id', $serviceItem->id)
            ->with([
                'answers',
            ])
            ->latest('id')
            ->limit(20)
            ->get();

        $payload = $requests->map(function (CustomerRequest $request): array {
            return [
                'id' => $request->id,
                'status' => $request->status,
                'base_price' => $request->base_price,
                'total_adjustment' => $request->total_adjustment,
                'final_amount' => $request->final_amount,
                'currency' => $request->currency,
                'created_at' => optional($request->created_at)->toDateTimeString(),
                'answers' => $request->answers->map(function ($answer): array {
                    return [
                        'question_code' => $answer->question_code,
                        'question_text' => $answer->question_text,
                        'answer' => $answer->answer,
                        'price_type' => $answer->price_type,
                        'price' => $answer->price,
                    ];
                })->values(),
            ];
        })->values();

        return response()->json([
            'data' => [
                'service_item' => [
                    'id' => $serviceItem->id,
                    'name' => $serviceItem->name,
                    'slug' => $serviceItem->slug,
                ],
                'requests' => $payload,
            ],
        ]);
    }
}
