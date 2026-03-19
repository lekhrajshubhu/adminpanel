<template>
    <v-card class="pa-0" variant="flat">
        <v-card-title class="text-h6">Manage Item-Level Questions</v-card-title>
        <v-card-subtitle class="pa-0">
            Use this section for service-specific flow. Shared group questions
            are managed from Service Group Detail.
        </v-card-subtitle>

        <v-alert
            v-if="errorMessage"
            class="mt-4"
            type="error"
            variant="tonal"
            density="compact"
        >
            {{ errorMessage }}
        </v-alert>

        <div class="mt-4 d-flex flex-wrap ga-3 align-center">
            <v-autocomplete
                v-model="selectedQuestionId"
                :items="questionOptions"
                item-title="label"
                item-value="id"
                density="compact"
                variant="outlined"
                label="Attach existing question"
                clearable
                hide-details="auto"
                style="max-width: 420px"
                :loading="isLoadingQuestionOptions"
                @update:search="onQuestionSearch"
            />

            <v-text-field
                v-model.number="newSortOrder"
                density="compact"
                variant="outlined"
                type="number"
                label="Sort order"
                style="max-width: 140px"
                hide-details
            />

            <v-checkbox
                v-model="newIsStart"
                density="compact"
                label="Start"
                hide-details
            />

            <v-btn
                color="primary"
                variant="tonal"
                :loading="isMutating"
                :disabled="!selectedQuestionId"
                @click="attachQuestion"
            >
                Add Question
            </v-btn>
        </div>

        <v-alert
            v-if="directQuestionsCount > 0"
            class="mt-4"
            type="info"
            variant="tonal"
            density="compact"
        >
            {{ directQuestionsCount }} direct question(s) exist on this service
            and are read-only in this section.
        </v-alert>

        <v-data-table
            class="mt-4"
            :headers="managementHeaders"
            :items="editableItemRows"
            :items-per-page="15"
            :hide-default-footer="editableItemRows.length <= 15"
            item-value="question_id"
            :loading="isLoading"
        >
            <template #item.sort_order="{ item }">
                <v-text-field
                    v-model.number="item.sort_order"
                    type="number"
                    density="compact"
                    variant="outlined"
                    hide-details
                    style="max-width: 110px"
                />
            </template>

            <template #item.is_start="{ item }">
                <v-checkbox
                    v-model="item.is_start"
                    density="compact"
                    hide-details
                    @update:model-value="onStartToggle(item.question_id)"
                />
            </template>

            <template #item.actions="{ item }">
                <div class="d-flex align-center ga-2">
                    <v-btn
                        size="small"
                        variant="tonal"
                        color="primary"
                        :loading="isMutating"
                        @click="saveRow(item)"
                    >
                        Save
                    </v-btn>
                    <v-btn
                        size="small"
                        variant="text"
                        color="error"
                        :loading="isMutating"
                        @click="removeRow(item.question_id)"
                    >
                        Remove
                    </v-btn>
                </div>
            </template>
            <template #item.code="{ item }">
                <div class="d-flex align-center ga-2">
                    <v-chip size="small" variant="tonal" label color="primary">
                        {{ item.code }}
                    </v-chip>
                </div>
            </template>
        </v-data-table>
    </v-card>

    <v-card class="pa-0 mt-6" variant="flat">
        <v-card-title class="text-h6">Question Sequence</v-card-title>
        <div class="px-2 pb-4">
            <div class="d-flex flex-wrap align-center ga-2">
                <template
                    v-for="(question, index) in serialQuestionFlow"
                    :key="question.id"
                >
                    <v-chip size="small" variant="tonal" label color="primary">
                        {{ index + 1 }}. {{ question.code }}
                    </v-chip>
                    <v-icon
                        v-if="index < serialQuestionFlow.length - 1"
                        icon="mdi-arrow-right"
                        size="16"
                        color="medium-emphasis"
                    />
                </template>
            </div>
        </div>
    </v-card>

    <v-card class="pa-0 mt-6" variant="flat">
        <v-card-title class="text-h6">Questions</v-card-title>
        <v-expansion-panels class="mt-3" variant="accordion">
            <v-expansion-panel
                v-for="(question, index) in orderedQuestions"
                :key="`question-hierarchy-${question.id}`"
            >
                <v-expansion-panel-title>
                    <div class="d-flex flex-wrap align-center ga-2">
                        <v-chip
                            size="small"
                            variant="tonal"
                            label
                            color="primary"
                        >
                            {{ index + 1 }}
                        </v-chip>
                        <span class="text-body-2 font-weight-medium">{{
                            question.title
                        }}</span>
                        <v-chip size="x-small" variant="outlined" label>{{
                            question.code
                        }}</v-chip>
                        <v-chip size="x-small" variant="outlined" label>{{
                            question.field_type
                        }}</v-chip>
                        <v-chip
                            size="x-small"
                            variant="tonal"
                            label
                            :color="
                                question.is_required
                                    ? 'warning'
                                    : 'grey-darken-1'
                            "
                        >
                            {{ question.is_required ? "Required" : "Optional" }}
                        </v-chip>
                    </div>
                </v-expansion-panel-title>
                <v-expansion-panel-text>
                    <div class="text-caption text-medium-emphasis mb-2">
                        Default next:
                        <strong>{{
                            question.next_question_code || "End Flow"
                        }}</strong>
                    </div>

                    <v-table density="compact">
                        <thead>
                            <tr>
                                <th>Option</th>
                                <th>Price</th>
                                <th>Next Override</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-if="question.options.length === 0">
                                <td colspan="3">
                                    No options. Client enters value directly.
                                </td>
                            </tr>
                            <tr
                                v-for="option in question.options"
                                :key="`question-option-${option.id}`"
                            >
                                <td>{{ option.label }} ({{ option.value }})</td>
                                <td>
                                    {{
                                        Number(
                                            option.price_adjustment || 0,
                                        ).toFixed(2)
                                    }}
                                </td>
                                <td>
                                    {{
                                        option.next_question_id
                                            ? getQuestionCodeById(
                                                  option.next_question_id,
                                              ) ||
                                              `Question #${option.next_question_id}`
                                            : "-"
                                    }}
                                </td>
                            </tr>
                        </tbody>
                    </v-table>
                </v-expansion-panel-text>
            </v-expansion-panel>
        </v-expansion-panels>
    </v-card>

    <v-card class="pa-0 mt-6" variant="flat">
        <v-card-title class="text-h6">Question Flow</v-card-title>
        <v-data-table
            class="mt-3"
            :headers="flowHeaders"
            :items="[]"
            :items-per-page="15"
            hide-default-footer
            item-value="id"
        />
    </v-card>
</template>

<script setup lang="ts">
import { computed, onMounted, ref, watch } from "vue";
import { getQuestions } from "../../../services/questions.api";
import {
    attachServiceQuestion,
    getServiceQuestions,
    removeServiceQuestion,
    updateServiceQuestion,
} from "../../../services/services.api";

type ServiceQuestionOption = {
    id: number;
    label: string;
    value: string;
    price_adjustment: string | number;
    next_question_id: number | null;
};

type ServiceQuestion = {
    source: "pivot" | "direct";
    sort_order: number | null;
    is_start: boolean;
    id: number;
    code: string;
    title: string;
    field_type: string;
    is_required: boolean;
    is_active: boolean;
    previous_question_code: string | null;
    next_question_code: string | null;
    options: ServiceQuestionOption[];
};

type QuestionLookupRow = {
    id: number;
    code: string;
    title: string;
};

type QuestionOption = {
    id: number;
    label: string;
};

const props = defineProps<{
    service: { id: number; name: string; slug: string };
}>();
const emit = defineEmits<{ (e: "changed"): void }>();

const errorMessage = ref("");
const isLoading = ref(false);
const isMutating = ref(false);
const hasLoaded = ref(false);

const questions = ref<ServiceQuestion[]>([]);
const editableItemRows = ref<Array<ServiceQuestion & { question_id: number }>>(
    [],
);

const selectedQuestionId = ref<number | null>(null);
const newSortOrder = ref(0);
const newIsStart = ref(false);

const questionOptions = ref<QuestionOption[]>([]);
const isLoadingQuestionOptions = ref(false);
let questionSearchDebounce: ReturnType<typeof setTimeout> | null = null;

const managementHeaders = [
    { title: "Code", key: "code" },
    { title: "Title", key: "title" },
    { title: "Sort", key: "sort_order" },
    { title: "Start", key: "is_start" },
    { title: "Actions", key: "actions", sortable: false },
];

const flowHeaders = [
    { title: "Priority", key: "priority" },
    { title: "From", key: "from_question_code" },
    { title: "Option", key: "question_option_value" },
    { title: "To", key: "to_question_code" },
    { title: "Action", key: "action_type" },
];

const serialQuestionFlow = computed(() => {
    if (questions.value.length === 0) {
        return [];
    }

    const all = [...questions.value];
    const byCode = new Map<string, ServiceQuestion>(
        all.map((q) => [q.code, q] as const),
    );
    const visited = new Set<number>();

    const fallbackSorted = [...all].sort((a, b) => {
        const aOrder = a.sort_order ?? Number.MAX_SAFE_INTEGER;
        const bOrder = b.sort_order ?? Number.MAX_SAFE_INTEGER;
        if (aOrder !== bOrder) return aOrder - bOrder;
        return a.id - b.id;
    });

    const start = all.find((q) => q.is_start) ?? fallbackSorted[0];
    const ordered: ServiceQuestion[] = [];
    let current: ServiceQuestion | undefined = start;

    while (current && !visited.has(current.id)) {
        ordered.push(current);
        visited.add(current.id);

        const nextByLink: ServiceQuestion | undefined =
            current.next_question_code
                ? byCode.get(current.next_question_code)
                : undefined;

        if (nextByLink && !visited.has(nextByLink.id)) {
            current = nextByLink;
            continue;
        }

        current = fallbackSorted.find((q) => !visited.has(q.id));
    }

    return ordered;
});

const orderedQuestions = computed(() => serialQuestionFlow.value);
const pivotQuestions = computed(() =>
    orderedQuestions.value.filter((q) => q.source === "pivot"),
);
const directQuestionsCount = computed(
    () => orderedQuestions.value.filter((q) => q.source !== "pivot").length,
);

const getQuestionCodeById = (questionId: number | null): string | null => {
    if (!questionId) return null;
    const question = questions.value.find((q) => q.id === questionId);
    return question?.code ?? null;
};

const hydrateRows = (): void => {
    editableItemRows.value = pivotQuestions.value.map((row) => ({
        ...row,
        question_id: row.id,
        sort_order: row.sort_order ?? 0,
    }));
};

const loadServiceQuestions = async (force = false): Promise<void> => {
    if (!force && hasLoaded.value) return;
    if (isLoading.value) return;

    errorMessage.value = "";
    isLoading.value = true;
    try {
        const response = await getServiceQuestions<{
            data: { questions: ServiceQuestion[] };
        }>(props.service.id);
        questions.value = response.data.questions ?? [];
        hasLoaded.value = true;
        hydrateRows();
    } catch (error) {
        errorMessage.value =
            error instanceof Error
                ? error.message
                : "Failed to load questions.";
    } finally {
        isLoading.value = false;
    }
};

const loadQuestionOptions = async (search = ""): Promise<void> => {
    isLoadingQuestionOptions.value = true;
    try {
        const response = await getQuestions<{ data: QuestionLookupRow[] }>({
            per_page: 50,
            search,
        });

        questionOptions.value = response.data.map((item) => ({
            id: item.id,
            label: `${item.code} | ${item.title}`,
        }));
    } catch {
        // keep existing options
    } finally {
        isLoadingQuestionOptions.value = false;
    }
};

const onQuestionSearch = (value: string): void => {
    if (questionSearchDebounce) {
        clearTimeout(questionSearchDebounce);
    }

    questionSearchDebounce = setTimeout(() => {
        loadQuestionOptions(value || "");
    }, 250);
};

const onStartToggle = (questionId: number): void => {
    editableItemRows.value = editableItemRows.value.map((row) => ({
        ...row,
        is_start: row.question_id === questionId,
    }));
};

const attachQuestion = async (): Promise<void> => {
    if (!selectedQuestionId.value) return;

    isMutating.value = true;
    try {
        await attachServiceQuestion(props.service.id, {
            question_id: selectedQuestionId.value,
            sort_order: Number(newSortOrder.value) || 0,
            is_start: newIsStart.value,
        });

        await loadServiceQuestions(true);
        selectedQuestionId.value = null;
        newSortOrder.value = 0;
        newIsStart.value = false;
        emit("changed");
    } catch (error) {
        errorMessage.value =
            error instanceof Error
                ? error.message
                : "Failed to attach question.";
    } finally {
        isMutating.value = false;
    }
};

const saveRow = async (row: {
    question_id: number;
    sort_order: number | null;
    is_start: boolean;
}): Promise<void> => {
    isMutating.value = true;
    try {
        await updateServiceQuestion(props.service.id, row.question_id, {
            sort_order: Number(row.sort_order) || 0,
            is_start: !!row.is_start,
        });

        await loadServiceQuestions(true);
        emit("changed");
    } catch (error) {
        errorMessage.value =
            error instanceof Error
                ? error.message
                : "Failed to update question.";
    } finally {
        isMutating.value = false;
    }
};

const removeRow = async (questionId: number): Promise<void> => {
    isMutating.value = true;
    try {
        await removeServiceQuestion(props.service.id, questionId);
        await loadServiceQuestions(true);
        emit("changed");
    } catch (error) {
        errorMessage.value =
            error instanceof Error
                ? error.message
                : "Failed to remove question.";
    } finally {
        isMutating.value = false;
    }
};

watch(
    () => props.service?.id,
    (id) => {
        if (id) {
            loadServiceQuestions(true);
        }
    },
    { immediate: true },
);

onMounted(async () => {
    await Promise.all([loadServiceQuestions(), loadQuestionOptions()]);
});
</script>
