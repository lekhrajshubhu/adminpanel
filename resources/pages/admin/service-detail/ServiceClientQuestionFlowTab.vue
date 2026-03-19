<template>
    <div>
        <v-alert
            v-if="errorMessage"
            type="error"
            variant="tonal"
            density="compact"
        >
            {{ errorMessage }}
        </v-alert>
        <div
            v-else-if="!service?.slug"
            class="text-body-2 text-medium-emphasis"
        >
            Waiting for service details...
        </div>
        <v-row>
            <v-col cols="12" lg="8" offset="2">
                <div>
                    <v-card class="pa-6 mt-6 border" variant="flat">
                        <v-card-title class="text-h6"
                            >Interactive Client Fillup Simulator</v-card-title
                        >
                        <v-card-subtitle class="pa-0">
                            Item-level journey (service item + direct
                            questions).
                        </v-card-subtitle>
                       

                        <div class="px-2 pb-4 mt-3">
                            <div
                                v-if="isLoading"
                                class="text-body-2 text-medium-emphasis"
                            >
                                Loading flow...
                            </div>

                            <div
                                v-else-if="simCompleted"
                                class="d-flex align-center ga-2"
                            >
                                <v-chip
                                    size="small"
                                    variant="tonal"
                                    label
                                    color="success"
                                    >Flow Completed</v-chip
                                >
                                <span class="text-body-2 text-medium-emphasis"
                                    >No next question found.</span
                                >
                            </div>

                            <div
                                v-else-if="simCurrentQuestion"
                                class="d-flex flex-column ga-3"
                            >
                                <div class="d-flex align-center ga-2">
                                    <v-chip
                                        size="small"
                                        variant="tonal"
                                        label
                                        color="primary"
                                    >
                                        Step {{ simHistory.length + 1 }}
                                    </v-chip>
                                    <span class="text-subtitle-1">{{
                                        simCurrentQuestion.title
                                    }}</span>
                                </div>

                                <div class="text-caption text-medium-emphasis">
                                    {{ simCurrentQuestion.code }} |
                                    {{ simCurrentQuestion.field_type }} |
                                    {{
                                        simCurrentQuestion.is_required
                                            ? "Required"
                                            : "Optional"
                                    }}
                                </div>

                                <v-radio-group
                                    v-if="simCurrentQuestion.options.length > 0"
                                    v-model="simSelectedOptionId"
                                    density="compact"
                                    hide-details
                                >
                                    <v-radio
                                        v-for="option in simCurrentQuestion.options"
                                        :key="`sim-option-${option.id}`"
                                        :label="`${option.label} (${option.value})`"
                                        :value="option.id"
                                    />
                                </v-radio-group>

                                <v-text-field
                                    v-else
                                    v-model="simInputValue"
                                    density="compact"
                                    variant="outlined"
                                    label="Client input value"
                                    hide-details
                                />

                                <div class="text-caption text-medium-emphasis">
                                    Next question:
                                    <strong>{{
                                        simNextCodePreview || "END"
                                    }}</strong>
                                </div>
                            </div>

                            <div
                                v-else
                                class="text-body-2 text-medium-emphasis"
                            >
                                No questions available for simulation.
                            </div>

                            <div class="d-flex align-center ga-2 mt-4">
                                <v-btn
                                    size="small"
                                    variant="outlined"
                                    :disabled="simHistory.length === 0"
                                    @click="simBack"
                                >
                                    Back
                                </v-btn>
                                <v-btn
                                    size="small"
                                    color="primary"
                                    variant="tonal"
                                    :disabled="
                                        !simCurrentQuestion && !simCompleted
                                    "
                                    @click="simNext"
                                >
                                    {{ simNextCodePreview ? "Next" : "Finish" }}
                                </v-btn>
                                <v-btn
                                    size="small"
                                    variant="text"
                                    color="primary"
                                    @click="resetSimulator"
                                >
                                    Restart
                                </v-btn>
                            </div>

                            <v-card
                                v-if="simCompleted"
                                class="pa-0 mt-4"
                                variant="flat"
                            >
                                <v-card-title class="text-subtitle-1"
                                    >Summary & Pricing</v-card-title
                                >
                                <v-table density="compact">
                                    <thead>
                                        <tr>
                                            <th>Question</th>
                                            <th>Answer</th>
                                            <th>Price</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr
                                            v-for="row in simSummaryRows"
                                            :key="row.question_id"
                                        >
                                            <td>{{ row.question }}</td>
                                            <td>{{ row.answer }}</td>
                                            <td>{{ row.price }}</td>
                                        </tr>
                                        <tr>
                                            <td colspan="2">
                                                <strong>Total</strong>
                                            </td>
                                            <td>
                                                <strong>{{
                                                    simSummaryTotal
                                                }}</strong>
                                            </td>
                                        </tr>
                                    </tbody>
                                </v-table>
                            </v-card>
                        </div>
                    </v-card>

                    <v-card class="pa-6 mt-6 border" variant="flat">
                        <v-card-title class="text-h6">
                            Interactive Client Fillup Simulator (Complete: Group
                            + Item)
                        </v-card-title>
                        <v-card-subtitle class="pa-0">
                            Full client journey using combined service-group and
                            service-item questions.
                        </v-card-subtitle>

                        <div class="px-2 pb-4 mt-3">
                            <div
                                v-if="isLoading"
                                class="text-body-2 text-medium-emphasis"
                            >
                                Loading flow...
                            </div>

                            <div
                                v-else-if="combinedSimCompleted"
                                class="d-flex align-center ga-2"
                            >
                                <v-chip
                                    size="small"
                                    variant="tonal"
                                    label
                                    color="success"
                                    >Flow Completed</v-chip
                                >
                                <span class="text-body-2 text-medium-emphasis"
                                    >No next question found.</span
                                >
                            </div>

                            <div
                                v-else-if="combinedSimCurrentQuestion"
                                class="d-flex flex-column ga-3"
                            >
                                <div class="d-flex align-center ga-2">
                                    <v-chip
                                        size="small"
                                        variant="tonal"
                                        label
                                        color="primary"
                                    >
                                        Step {{ combinedSimHistory.length + 1 }}
                                    </v-chip>
                                    <span class="text-subtitle-1">{{
                                        combinedSimCurrentQuestion.title
                                    }}</span>
                                </div>

                                <div class="text-caption text-medium-emphasis">
                                    {{ combinedSimCurrentQuestion.code }} |
                                    {{
                                        combinedSimCurrentQuestion.field_type
                                    }}
                                    | {{ combinedSimCurrentQuestion.source }} |
                                    {{
                                        combinedSimCurrentQuestion.is_required
                                            ? "Required"
                                            : "Optional"
                                    }}
                                </div>

                                <v-radio-group
                                    v-if="
                                        combinedSimCurrentQuestion.options
                                            .length > 0
                                    "
                                    v-model="combinedSimSelectedOptionId"
                                    density="compact"
                                    hide-details
                                >
                                    <v-radio
                                        v-for="option in combinedSimCurrentQuestion.options"
                                        :key="`combined-sim-option-${option.id}`"
                                        :label="`${option.label} (${option.value})`"
                                        :value="option.id"
                                    />
                                </v-radio-group>

                                <v-text-field
                                    v-else
                                    v-model="combinedSimInputValue"
                                    density="compact"
                                    variant="outlined"
                                    label="Client input value"
                                    hide-details
                                />

                                <div class="text-caption text-medium-emphasis">
                                    Next question:
                                    <strong>{{
                                        combinedSimNextCodePreview || "END"
                                    }}</strong>
                                </div>
                            </div>

                            <div
                                v-else
                                class="text-body-2 text-medium-emphasis"
                            >
                                No combined questions available for simulation.
                            </div>

                            <div class="d-flex align-center ga-2 mt-4">
                                <v-btn
                                    size="small"
                                    variant="outlined"
                                    :disabled="combinedSimHistory.length === 0"
                                    @click="combinedSimBack"
                                >
                                    Back
                                </v-btn>
                                <v-btn
                                    size="small"
                                    color="primary"
                                    variant="tonal"
                                    :disabled="
                                        !combinedSimCurrentQuestion &&
                                        !combinedSimCompleted
                                    "
                                    @click="combinedSimNext"
                                >
                                    {{
                                        combinedSimNextCodePreview
                                            ? "Next"
                                            : "Finish"
                                    }}
                                </v-btn>
                                <v-btn
                                    size="small"
                                    variant="text"
                                    color="primary"
                                    @click="resetCombinedSimulator"
                                >
                                    Restart
                                </v-btn>
                            </div>

                            <v-card
                                v-if="combinedSimCompleted"
                                class="pa-0 mt-4"
                                variant="flat"
                            >
                                <v-card-title class="text-subtitle-1"
                                    >Summary & Pricing (Complete)</v-card-title
                                >
                                <v-table density="compact">
                                    <thead>
                                        <tr>
                                            <th>Question</th>
                                            <th>Answer</th>
                                            <th>Price</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr
                                            v-for="row in combinedSimSummaryRows"
                                            :key="row.question_id"
                                        >
                                            <td>{{ row.question }}</td>
                                            <td>{{ row.answer }}</td>
                                            <td>{{ row.price }}</td>
                                        </tr>
                                        <tr>
                                            <td colspan="2">
                                                <strong>Total</strong>
                                            </td>
                                            <td>
                                                <strong>{{
                                                    combinedSimSummaryTotal
                                                }}</strong>
                                            </td>
                                        </tr>
                                    </tbody>
                                </v-table>
                            </v-card>
                        </div>
                    </v-card>
                </div>
            </v-col>
        </v-row>
    </div>
</template>

<script setup lang="ts">
import { computed, onMounted, ref, watch } from "vue";
import { getServiceItemQuestionsFlow } from "../../../services/services.api";

type FlowOption = {
    id: number;
    label: string;
    value: string;
    price_adjustment: string | number;
    sort_order: number;
    next_question_id: number | null;
    effective_next_question_id: number | null;
};

type FlowQuestion = {
    id: number;
    code: string;
    title: string;
    field_type: string;
    is_required: boolean;
    is_start: boolean;
    is_active: boolean;
    source: string;
    sort_order: number | null;
    previous_question_id: number | null;
    next_question_id: number | null;
    options: FlowOption[];
};

type Answer = {
    label: string;
    price: number | null;
    optionId: number | null;
    inputValue: string;
};

const props = defineProps<{
    service: { name: string; slug: string; id: number } | null;
    version?: string | number;
}>();

const errorMessage = ref("");
const isLoading = ref(false);
const hasLoaded = ref(false);
const lastSlug = ref<string | null>(null);

const flowQuestions = ref<FlowQuestion[]>([]);
const startQuestionId = ref<number | null>(null);

const combinedQuestions = computed(() =>
    flowQuestions.value.filter((q) => q.code !== "service_items"),
);
const simpleQuestions = computed(() =>
    combinedQuestions.value.filter((q) => q.source !== "service_group"),
);

const questionById = computed(() => {
    const map = new Map<number, FlowQuestion>();
    for (const q of flowQuestions.value) {
        map.set(q.id, q);
    }
    return map;
});

const getCodeById = (id: number | null): string | null => {
    if (!id) return null;
    return questionById.value.get(id)?.code ?? null;
};

const loadFlow = async (force = false): Promise<void> => {
    const slug = (props.service?.slug ?? "").trim();
    if (!slug) {
        return;
    }

    if (!force && hasLoaded.value && lastSlug.value === slug) {
        return;
    }

    errorMessage.value = "";
    isLoading.value = true;
    try {
        const response = await getServiceItemQuestionsFlow<{
            data: {
                start_question_id: number | null;
                questions: FlowQuestion[];
            };
        }>(slug);

        flowQuestions.value = response.data.questions ?? [];
        startQuestionId.value = response.data.start_question_id ?? null;
        hasLoaded.value = true;
        lastSlug.value = slug;
        resetSimulator();
        resetCombinedSimulator();
    } catch (error) {
        errorMessage.value =
            error instanceof Error
                ? error.message
                : "Failed to load client flow.";
    } finally {
        isLoading.value = false;
    }
};

const pickStart = (
    list: FlowQuestion[],
    preferredId: number | null,
): number | null => {
    if (preferredId && list.some((q) => q.id === preferredId)) {
        return preferredId;
    }
    return list.find((q) => q.is_start)?.id ?? list[0]?.id ?? null;
};

// Simple simulator state
const simCurrentQuestionId = ref<number | null>(null);
const simHistory = ref<number[]>([]);
const simSelectedOptionId = ref<number | null>(null);
const simInputValue = ref("");
const simCompleted = ref(false);
const simAnswers = ref<Record<number, Answer>>({});

const simCurrentQuestion = computed(
    () =>
        simpleQuestions.value.find(
            (q) => q.id === simCurrentQuestionId.value,
        ) ?? null,
);

const simNextQuestionId = computed((): number | null => {
    if (simCompleted.value || !simCurrentQuestion.value) return null;

    const list = simpleQuestions.value;
    const current = simCurrentQuestion.value;

    const selected = current.options.find(
        (o) => o.id === simSelectedOptionId.value,
    );
    if (selected?.next_question_id) return selected.next_question_id;
    if (current.next_question_id) return current.next_question_id;

    const idx = list.findIndex((q) => q.id === current.id);
    return idx >= 0 ? (list[idx + 1]?.id ?? null) : null;
});

const simNextCodePreview = computed(() => getCodeById(simNextQuestionId.value));
const simSummaryRows = computed(() =>
    simpleQuestions.value.map((q) => {
        const a = simAnswers.value[q.id];
        return {
            question_id: q.id,
            question: `${q.code} - ${q.title}`,
            answer: a?.label || "-",
            price:
                a?.price !== null && a?.price !== undefined
                    ? Number(a.price).toFixed(2)
                    : "-",
        };
    }),
);
const simSummaryTotal = computed(() => {
    const total = Object.values(simAnswers.value).reduce((sum, a) => {
        if (a.price === null || a.price === undefined) return sum;
        return sum + Number(a.price);
    }, 0);
    return total.toFixed(2);
});

const resetSimulator = (): void => {
    const firstId = pickStart(simpleQuestions.value, null);
    simHistory.value = [];
    simSelectedOptionId.value = null;
    simInputValue.value = "";
    simCompleted.value = false;
    simAnswers.value = {};
    simCurrentQuestionId.value = firstId;
};

const captureCurrentAnswer = (): void => {
    const current = simCurrentQuestion.value;
    if (!current) return;

    if (current.options.length > 0) {
        const selected = current.options.find(
            (o) => o.id === simSelectedOptionId.value,
        );
        simAnswers.value[current.id] = {
            label: selected?.label ?? "-",
            price: selected ? Number(selected.price_adjustment || 0) : null,
            optionId: selected?.id ?? null,
            inputValue: "",
        };
        return;
    }

    const text = simInputValue.value.trim();
    simAnswers.value[current.id] = {
        label: text || "-",
        price: null,
        optionId: null,
        inputValue: text,
    };
};

const loadCurrentAnswer = (): void => {
    const current = simCurrentQuestion.value;
    if (!current) return;

    const answer = simAnswers.value[current.id];
    if (!answer) {
        simSelectedOptionId.value = null;
        simInputValue.value = "";
        return;
    }

    simSelectedOptionId.value = answer.optionId;
    simInputValue.value = answer.inputValue;
};

const simNext = (): void => {
    if (simCompleted.value) return;
    if (!simCurrentQuestion.value) {
        simCompleted.value = true;
        return;
    }

    captureCurrentAnswer();

    const nextId = simNextQuestionId.value;
    if (!nextId) {
        simCompleted.value = true;
        simCurrentQuestionId.value = null;
        return;
    }

    simHistory.value.push(simCurrentQuestion.value.id);
    simCurrentQuestionId.value = nextId;
    loadCurrentAnswer();
};

const simBack = (): void => {
    const previousId = simHistory.value.pop();
    if (!previousId) return;

    simCompleted.value = false;
    simCurrentQuestionId.value = previousId;
    loadCurrentAnswer();
};

// Combined simulator state
const combinedSimCurrentQuestionId = ref<number | null>(null);
const combinedSimHistory = ref<number[]>([]);
const combinedSimSelectedOptionId = ref<number | null>(null);
const combinedSimInputValue = ref("");
const combinedSimCompleted = ref(false);
const combinedSimAnswers = ref<Record<number, Answer>>({});

const combinedSimCurrentQuestion = computed(
    () =>
        combinedQuestions.value.find(
            (q) => q.id === combinedSimCurrentQuestionId.value,
        ) ?? null,
);

const combinedSimNextQuestionId = computed((): number | null => {
    if (combinedSimCompleted.value || !combinedSimCurrentQuestion.value)
        return null;

    const list = combinedQuestions.value;
    const current = combinedSimCurrentQuestion.value;

    const selected = current.options.find(
        (o) => o.id === combinedSimSelectedOptionId.value,
    );
    if (selected?.next_question_id) return selected.next_question_id;
    if (current.next_question_id) return current.next_question_id;

    const idx = list.findIndex((q) => q.id === current.id);
    return idx >= 0 ? (list[idx + 1]?.id ?? null) : null;
});

const combinedSimNextCodePreview = computed(() =>
    getCodeById(combinedSimNextQuestionId.value),
);
const combinedSimSummaryRows = computed(() => [
    {
        question_id: -1,
        question: "service_items - Which service do you need?",
        answer: props.service?.name || props.service?.slug || "-",
        price: "-",
    },
    ...combinedQuestions.value.map((q) => {
        const a = combinedSimAnswers.value[q.id];
        return {
            question_id: q.id,
            question: `${q.code} - ${q.title}`,
            answer: a?.label || "-",
            price:
                a?.price !== null && a?.price !== undefined
                    ? Number(a.price).toFixed(2)
                    : "-",
        };
    }),
]);
const combinedSimSummaryTotal = computed(() => {
    const total = Object.values(combinedSimAnswers.value).reduce((sum, a) => {
        if (a.price === null || a.price === undefined) return sum;
        return sum + Number(a.price);
    }, 0);
    return total.toFixed(2);
});

const resetCombinedSimulator = (): void => {
    const preferred = startQuestionId.value;
    const firstId = pickStart(combinedQuestions.value, preferred);
    combinedSimHistory.value = [];
    combinedSimSelectedOptionId.value = null;
    combinedSimInputValue.value = "";
    combinedSimCompleted.value = false;
    combinedSimAnswers.value = {};
    combinedSimCurrentQuestionId.value = firstId;
};

const captureCombinedCurrentAnswer = (): void => {
    const current = combinedSimCurrentQuestion.value;
    if (!current) return;

    if (current.options.length > 0) {
        const selected = current.options.find(
            (o) => o.id === combinedSimSelectedOptionId.value,
        );
        combinedSimAnswers.value[current.id] = {
            label: selected?.label ?? "-",
            price: selected ? Number(selected.price_adjustment || 0) : null,
            optionId: selected?.id ?? null,
            inputValue: "",
        };
        return;
    }

    const text = combinedSimInputValue.value.trim();
    combinedSimAnswers.value[current.id] = {
        label: text || "-",
        price: null,
        optionId: null,
        inputValue: text,
    };
};

const loadCombinedCurrentAnswer = (): void => {
    const current = combinedSimCurrentQuestion.value;
    if (!current) return;

    const answer = combinedSimAnswers.value[current.id];
    if (!answer) {
        combinedSimSelectedOptionId.value = null;
        combinedSimInputValue.value = "";
        return;
    }

    combinedSimSelectedOptionId.value = answer.optionId;
    combinedSimInputValue.value = answer.inputValue;
};

const combinedSimNext = (): void => {
    if (combinedSimCompleted.value) return;
    if (!combinedSimCurrentQuestion.value) {
        combinedSimCompleted.value = true;
        return;
    }

    captureCombinedCurrentAnswer();

    const nextId = combinedSimNextQuestionId.value;
    if (!nextId) {
        combinedSimCompleted.value = true;
        combinedSimCurrentQuestionId.value = null;
        return;
    }

    combinedSimHistory.value.push(combinedSimCurrentQuestion.value.id);
    combinedSimCurrentQuestionId.value = nextId;
    loadCombinedCurrentAnswer();
};

const combinedSimBack = (): void => {
    const previousId = combinedSimHistory.value.pop();
    if (!previousId) return;

    combinedSimCompleted.value = false;
    combinedSimCurrentQuestionId.value = previousId;
    loadCombinedCurrentAnswer();
};

const resolvedSlug = computed(() => (props.service?.slug ?? "").trim());

watch(
    () => resolvedSlug.value,
    (slug) => {
        if (slug) {
            loadFlow(true);
        }
    },
    { immediate: true },
);

watch(
    () => props.service?.id,
    () => {
        if (resolvedSlug.value) {
            loadFlow(true);
        }
    },
);

onMounted(() => {
    if (resolvedSlug.value) {
        loadFlow();
    }
});
</script>
