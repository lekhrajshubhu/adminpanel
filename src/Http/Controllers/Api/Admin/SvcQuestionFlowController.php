<?php

namespace Systha\adminpanel\Http\Controllers\Api\Admin;

use Illuminate\Routing\Controller;
use Systha\Core\Models\Question;
use Systha\Core\Models\ServiceItem;
use Illuminate\Http\JsonResponse;

class SvcQuestionFlowController extends Controller
{
    public function show(ServiceItem $serviceItem): JsonResponse
    {
        $serviceItem->load('serviceGroup.category');

        $groupQuestions = $this->loadGroupQuestions($serviceItem);
        $itemQuestions = $this->loadItemQuestions($serviceItem);
        $directQuestions = $this->loadDirectQuestions($serviceItem);

        $ordered = collect();
        $seen = [];

        foreach ([$groupQuestions, $itemQuestions, $directQuestions] as $dataset) {
            foreach ($dataset as $question) {
                if (isset($seen[$question->id])) {
                    continue;
                }

                $seen[$question->id] = true;
                $ordered->push($question);
            }
        }

        $startQuestion = $ordered->first(function (Question $question): bool {
            return (bool) $question->is_start || (bool) ($question->source_is_start ?? false);
        });

        $responseQuestions = $ordered->map(function (Question $question) use ($serviceItem): array {
            $options = $question->code === 'service_items'
                ? ServiceItem::query()
                    ->where('service_group_id', $serviceItem->service_group_id)
                    ->where('is_active', true)
                    ->orderBy('id')
                    ->get()
                    ->map(fn (ServiceItem $item): array => [
                        'id' => $item->id,
                        'label' => $item->name,
                        'value' => (string) $item->id,
                        'price_adjustment' => 0,
                        'sort_order' => 0,
                        'next_question_id' => null,
                        'effective_next_question_id' => null,
                    ])
                    ->values()
                : $question->options
                    ->sortBy('sort_order')
                    ->values()
                    ->map(function ($option): array {
                        return [
                            'id' => $option->id,
                            'label' => $option->label,
                            'value' => $option->value,
                            'price_adjustment' => $option->price_adjustment,
                            'sort_order' => $option->sort_order,
                            'next_question_id' => $option->next_question_id,
                            'effective_next_question_id' => $option->next_question_id,
                        ];
                    });

            return [
                'id' => $question->id,
                'code' => $question->code,
                'title' => $question->title,
                'field_type' => $question->field_type,
                'is_required' => (bool) $question->is_required,
                'is_start' => (bool) $question->is_start || (bool) ($question->source_is_start ?? false),
                'is_active' => (bool) $question->is_active,
                'source' => $question->source,
                'sort_order' => $question->source_sort_order,
                'previous_question_id' => $question->previous_question_id,
                'next_question_id' => $question->next_question_id,
                'options' => $options,
                'transitions' => [],
            ];
        })->values();

        return response()->json([
            'data' => [
                'service_item' => [
                    'id' => $serviceItem->id,
                    'name' => $serviceItem->name,
                    'slug' => $serviceItem->slug,
                    'outcome_type' => $serviceItem->outcome_type,
                    'is_active' => $serviceItem->is_active,
                ],
                'service_group' => [
                    'id' => $serviceItem->serviceGroup->id,
                    'name' => $serviceItem->serviceGroup->name,
                    'slug' => $serviceItem->serviceGroup->slug,
                ],
                'category' => [
                    'id' => $serviceItem->serviceGroup->category->id,
                    'name' => $serviceItem->serviceGroup->category->name,
                    'slug' => $serviceItem->serviceGroup->category->slug,
                ],
                'start_question_id' => $startQuestion?->id,
                'questions' => $responseQuestions,
            ],
        ]);
    }

    private function loadGroupQuestions(ServiceItem $serviceItem)
    {
        return Question::query()
            ->select('svc_questions.*')
            ->selectRaw("'service_group' as source")
            ->selectRaw('sgq.sort_order as source_sort_order')
            ->selectRaw('sgq.is_start as source_is_start')
            ->join('svc_service_group_questions as sgq', 'sgq.question_id', '=', 'svc_questions.id')
            ->where('sgq.service_group_id', $serviceItem->service_group_id)
            ->where('svc_questions.is_active', true)
            ->with('options')
            ->orderBy('sgq.sort_order')
            ->get();
    }

    private function loadItemQuestions(ServiceItem $serviceItem)
    {
        return Question::query()
            ->select('svc_questions.*')
            ->selectRaw("'service_item' as source")
            ->selectRaw('siq.sort_order as source_sort_order')
            ->selectRaw('siq.is_start as source_is_start')
            ->join('svc_service_item_questions as siq', 'siq.question_id', '=', 'svc_questions.id')
            ->where('siq.service_item_id', $serviceItem->id)
            ->where('svc_questions.is_active', true)
            ->with('options')
            ->orderBy('siq.sort_order')
            ->get();
    }

    private function loadDirectQuestions(ServiceItem $serviceItem)
    {
        return Question::query()
            ->select('svc_questions.*')
            ->selectRaw("'direct' as source")
            ->selectRaw('999999 as source_sort_order')
            ->selectRaw('svc_questions.is_start as source_is_start')
            ->where('svc_questions.service_item_id', $serviceItem->id)
            ->where('svc_questions.is_active', true)
            ->with('options')
            ->orderBy('svc_questions.id')
            ->get();
    }
}
