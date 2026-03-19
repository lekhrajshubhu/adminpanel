<?php

namespace Systha\adminpanel\Http\Controllers\Api\Admin;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Systha\adminpanel\Http\Controllers\Api\Admin\Traits\HandlesAdminResources;
use Systha\Core\Models\Question;
use Systha\Core\Models\QuestionOption;

class AdminQuestionController extends Controller
{
    use HandlesAdminResources;

    public function index(Request $request): JsonResponse
    {
        $query = Question::query()
            ->with(['serviceItem.serviceGroup.category', 'previousQuestion', 'nextQuestion'])
            ->withCount('options')
            ->orderBy('id');

        $search = $this->search($request);
        if ($search !== null) {
            $query->where(function ($builder) use ($search): void {
                $builder
                    ->where('code', 'like', '%' . $search . '%')
                    ->orWhere('title', 'like', '%' . $search . '%')
                    ->orWhere('field_type', 'like', '%' . $search . '%')
                    ->orWhereHas('serviceItem', function ($serviceItemQuery) use ($search): void {
                        $serviceItemQuery->where('name', 'like', '%' . $search . '%');
                    });
            });
        }

        $paginator = $query->paginate($this->perPage($request))->withQueryString();
        $paginator->through(function (Question $question): array {
            return [
                'id' => $question->id,
                'code' => $question->code,
                'title' => $question->title,
                'field_type' => $question->field_type,
                'is_required' => (bool) $question->is_required,
                'is_start' => (bool) $question->is_start,
                'is_active' => (bool) $question->is_active,
                'category_name' => $question->serviceItem?->serviceGroup?->category?->name,
                'group_name' => $question->serviceItem?->serviceGroup?->name,
                'service_item_name' => $question->serviceItem?->name,
                'options_count' => (int) $question->options_count,
                'previous_question_code' => $question->previousQuestion?->code,
                'next_question_code' => $question->nextQuestion?->code,
                'updated_at' => optional($question->updated_at)->toDateTimeString(),
            ];
        });

        return $this->paginatedResponse($paginator);
    }

    public function options(Request $request): JsonResponse
    {
        $query = QuestionOption::query()
            ->with(['question', 'nextQuestion'])
            ->orderBy('question_id')
            ->orderBy('sort_order');

        $search = $this->search($request);
        if ($search !== null) {
            $query->where(function ($builder) use ($search): void {
                $builder
                    ->where('label', 'like', '%' . $search . '%')
                    ->orWhere('value', 'like', '%' . $search . '%')
                    ->orWhereHas('question', function ($questionQuery) use ($search): void {
                        $questionQuery
                            ->where('code', 'like', '%' . $search . '%')
                            ->orWhere('title', 'like', '%' . $search . '%');
                    });
            });
        }

        $paginator = $query->paginate($this->perPage($request))->withQueryString();
        $paginator->through(function (QuestionOption $option): array {
            return [
                'id' => $option->id,
                'question_code' => $option->question?->code,
                'question_title' => $option->question?->title,
                'label' => $option->label,
                'value' => $option->value,
                'price_adjustment' => $option->price_adjustment,
                'next_question_code' => $option->nextQuestion?->code,
                'sort_order' => (int) $option->sort_order,
                'updated_at' => optional($option->updated_at)->toDateTimeString(),
            ];
        });

        return $this->paginatedResponse($paginator);
    }
}
