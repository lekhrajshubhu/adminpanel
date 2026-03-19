<?php

namespace Systha\adminpanel\Http\Controllers\Api\Admin;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Systha\adminpanel\Http\Controllers\Api\Admin\Traits\HandlesAdminResources;
use Systha\Core\Models\CustomerRequest as CustomerRequestModel;

class AdminServiceRequestController extends Controller
{
    use HandlesAdminResources;

    public function index(Request $request): JsonResponse
    {
        $query = CustomerRequestModel::query()
            ->with(['serviceItem.serviceGroup.category'])
            ->withCount(['answers'])
            ->latest('id');

        $search = $this->search($request);
        if ($search !== null) {
            $query->where(function ($builder) use ($search): void {
                $builder
                    ->where('status', 'like', '%' . $search . '%')
                    ->orWhere('id', $search)
                    ->orWhereHas('serviceItem', function ($serviceItemQuery) use ($search): void {
                        $serviceItemQuery
                            ->where('name', 'like', '%' . $search . '%')
                            ->orWhereHas('serviceGroup', function ($groupQuery) use ($search): void {
                                $groupQuery->where('name', 'like', '%' . $search . '%');
                            });
                    });
            });
        }

        $paginator = $query->paginate($this->perPage($request))->withQueryString();
        $paginator->through(function (CustomerRequestModel $request): array {
            return [
                'id' => $request->id,
                'status' => $request->status,
                'category_name' => $request->serviceItem?->serviceGroup?->category?->name,
                'group_name' => $request->serviceItem?->serviceGroup?->name,
                'service_item_name' => $request->serviceItem?->name,
                'base_price' => $request->base_price,
                'total_adjustment' => $request->total_adjustment,
                'final_amount' => $request->final_amount,
                'currency' => $request->currency,
                'answers_count' => (int) $request->answers_count,
                'created_at' => optional($request->created_at)->toDateTimeString(),
            ];
        });

        return $this->paginatedResponse($paginator);
    }

    public function show(CustomerRequestModel $requestModel): JsonResponse
    {
        $requestModel->load([
            'serviceItem.serviceGroup.category',
            'answers',
        ]);

        $orderedAnswerRows = $requestModel->answers
            ->sortBy([
                ['sort_order', 'asc'],
                ['id', 'asc'],
            ])
            ->values()
            ->map(function ($answer, int $index): array {
                return [
                    'id' => $answer->id,
                    'question_id' => $answer->question_id,
                    'question_code' => $answer->question_code,
                    'question_text' => $answer->question_text,
                    'answer' => $answer->answer,
                    'price_type' => $answer->price_type,
                    'price' => $answer->price,
                    'sort_order' => $answer->sort_order,
                    'step' => $index + 1,
                    'created_at' => optional($answer->created_at)->toDateTimeString(),
                ];
            });

        return response()->json([
            'data' => [
                'id' => $requestModel->id,
                'status' => $requestModel->status,
                'request_mode' => $requestModel->request_mode,
                'base_price' => $requestModel->base_price,
                'total_adjustment' => $requestModel->total_adjustment,
                'final_amount' => $requestModel->final_amount,
                'currency' => $requestModel->currency,
                'created_at' => optional($requestModel->created_at)->toDateTimeString(),
                'updated_at' => optional($requestModel->updated_at)->toDateTimeString(),
                'service_item' => [
                    'id' => $requestModel->serviceItem?->id,
                    'name' => $requestModel->serviceItem?->name,
                    'slug' => $requestModel->serviceItem?->slug,
                    'mobile_route_name' => data_get($requestModel->serviceItem?->meta, 'mobile_route_name'),
                    'outcome_type' => $requestModel->serviceItem?->outcome_type,
                    'group_name' => $requestModel->serviceItem?->serviceGroup?->name,
                    'category_name' => $requestModel->serviceItem?->serviceGroup?->category?->name,
                ],
                'answers_count' => $orderedAnswerRows->count(),
                'answers' => $orderedAnswerRows,
            ],
        ]);
    }
}
