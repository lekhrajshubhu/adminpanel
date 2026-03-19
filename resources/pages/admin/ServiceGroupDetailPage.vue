<template>
    <v-container class="py-6 px-14" fluid>
    <v-btn
      variant="text"
      color="primary"
      prepend-icon="mdi-arrow-left"
      class="mb-4"
      :to="{ name: 'admin.service-groups' }"
    >
      Back to Service Groups
    </v-btn>

    <v-alert v-if="errorMessage" class="mt-4" type="error" variant="tonal">
      {{ errorMessage }}
    </v-alert>

    <template v-else-if="detail">
      <v-card class="pa-0" variant="flat">
        <v-card-title class="text-h5 pa-0 d-flex align-center ga-3">
          <v-avatar size="44" color="primary" variant="tonal">
            <v-icon :icon="detail.meta?.icon_md || detail.meta?.icon_mdi || 'mdi-shape-outline'" size="24" />
          </v-avatar>
          <div class="d-flex flex-column">
            <span class="text-h5">{{ detail.name }}</span>
            <span class="text-body-2 text-medium-emphasis">Slug: {{ detail.slug }}</span>
            <span class="text-body-2 text-medium-emphasis">Category: {{ detail.category_name || "-" }}</span>
          </div>
        </v-card-title>
      </v-card>

      <v-tabs v-model="activeTab" class="mt-6" density="comfortable">
        <v-tab value="services">Services</v-tab>
        <v-tab value="questions">Questions</v-tab>
        <v-tab value="client-question-flow">Client Question Flow</v-tab>
        <v-tab value="tenants">Tenants</v-tab>
      </v-tabs>
      <v-divider></v-divider>

      <v-window v-model="activeTab" class="mt-4">
        <v-window-item value="services">
          <v-card class="pa-0" variant="flat">
            <v-card-title class="text-h6">Services</v-card-title>
            <v-data-table
              class="mt-3"
              :headers="serviceHeaders"
              :items="detail.service_items"
              :items-per-page="15"
              :hide-default-footer="detail.service_items.length <= 15"
              item-value="id"
            >
              <template #item.is_active="{ item }">
                <v-chip size="small" variant="tonal" label :color="item.is_active ? 'success' : 'grey-darken-1'">
                  {{ item.is_active ? 'Active' : 'Inactive' }}
                </v-chip>
              </template>
              <template #item.actions="{ item }">
                <v-btn
                  size="x-small"
                  variant="text"
                  color="primary"
                  :to="{ name: 'admin.service-detail', params: { id: item.id } }"
                >
                  View
                </v-btn>
              </template>
            </v-data-table>
          </v-card>
        </v-window-item>

        <v-window-item value="questions">
          <v-card class="pa-0" variant="flat">
            <v-card-title class="text-h6">Manage Group Questions</v-card-title>
            <v-card-subtitle class="pa-0">
              Questions added here appear for all services in this group.
            </v-card-subtitle>

            <div class="mt-4 d-flex flex-wrap ga-3 align-center">
              <v-autocomplete
                v-model="selectedQuestionId"
                :items="questionOptions"
                item-title="label"
                item-value="id"
                density="compact"
                variant="outlined"
                label="Select question"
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

              <v-checkbox v-model="newIsStart" density="compact" label="Start" hide-details />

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

            <v-data-table
              class="mt-4"
              :headers="questionHeaders"
              :items="editableRows"
              :items-per-page="15"
              :hide-default-footer="editableRows.length <= 15"
              item-value="id"
              v-model:expanded="expandedQuestionIds"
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

              <template #item.options_count="{ item }">
                <div v-if="item.options_count > 0" class="d-flex align-center ga-2">
                  <span>{{ item.options_count }} options</span>
                  <v-btn
                    size="x-small"
                    variant="text"
                    icon
                    @click.stop="toggleQuestionExpand(item.question_id)"
                  >
                    <v-icon :icon="isQuestionExpanded(item.question_id) ? 'mdi-chevron-up' : 'mdi-chevron-down'" size="16" />
                  </v-btn>
                </div>
                <span v-else>-</span>
              </template>

              <template #expanded-row="{ columns, item }">
                <tr>
                  <td :colspan="columns.length" class="bg-grey-lighten-5">
                    <div class="py-3 px-2">
                      <v-container>
                        <v-row>
                          <v-col cols="12" lg="8" offset-lg="2">
                            <div>
                              <v-table density="compact">
                                <thead>
                                  <tr>
                                    <th>Label</th>
                                    <th>Price</th>
                                  </tr>
                                </thead>
                                <tbody>
                                  <tr v-if="!item.options?.length">
                                    <td colspan="2">-</td>
                                  </tr>
                                  <tr v-for="option in item.options" :key="option.id">
                                    <td>{{ option.label }}</td>
                                    <td>{{ Number(option.price_adjustment || 0).toFixed(2) }}</td>
                                  </tr>
                                </tbody>
                              </v-table>
                            </div>
                          </v-col>
                        </v-row>
                      </v-container>
                      <div class="text-caption text-medium-emphasis mb-2">Answer options</div>
                    </div>
                  </td>
                </tr>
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
                  <v-btn size="small" variant="tonal" color="primary" :loading="isMutating" @click="saveRow(item)">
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
            </v-data-table>
          </v-card>
        </v-window-item>

        <v-window-item value="tenants">
          <v-card class="pa-0" variant="flat">
            <v-card-title class="text-h6">Tenants</v-card-title>
            <v-data-table
              class="mt-3"
              :headers="tenantHeaders"
              :items="detail.tenants"
              :items-per-page="15"
              :hide-default-footer="detail.tenants.length <= 15"
              item-value="id"
            >
              <template #item.name="{ item }">
                <div class="d-flex align-center ga-2">
                  <v-avatar size="24" color="grey-lighten-3">
                    <v-img v-if="item.logo_url" :src="item.logo_url" cover />
                    <v-icon v-else icon="mdi-storefront-outline" size="16" />
                  </v-avatar>
                  <span>{{ item.name }}</span>
                </div>
              </template>
              <template #item.status="{ item }: { item: TenantRow }">
                <v-chip size="small" variant="tonal" label :color="item.status === 'active' ? 'success' : 'grey-darken-1'">
                  {{ item.status === 'active' ? 'Active' : 'Inactive' }}
                </v-chip>
              </template>
              <template #item.actions="{ item }">
                <v-btn
                  size="x-small"
                  variant="text"
                  color="primary"
                  :to="{ name: 'admin.tenant-detail', params: { id: item.id } }"
                >
                  View
                </v-btn>
              </template>
              <template #item.address_line="{ item }">
                <span v-if="item.address_line">
                  {{ item.address_line.line_1 || '-' }}<span v-if="item.address_line.city">, {{ item.address_line.city }}</span><span v-if="item.address_line.state">, {{ item.address_line.state }}</span>
                </span>
                <span v-else>-</span>
              </template>
            </v-data-table>
          </v-card>
        </v-window-item>

        <v-window-item value="client-question-flow">
          <v-card class="pa-0" variant="flat">
            <v-card-title class="text-h6">Client Question Flow</v-card-title>
            <v-card-subtitle class="pa-0">
              Step 1 starts with service selection, then client continues question-by-question.
            </v-card-subtitle>

            <div class="px-2 pb-4 mt-4">
              <div class="d-flex flex-wrap align-center ga-2">
                <template v-for="(question, index) in orderedGroupQuestions" :key="`flow-${question.question_id}`">
                  <v-chip size="small" variant="tonal" label color="primary">
                    {{ index + 1 }}. {{ question.title }}
                  </v-chip>
                  <v-icon
                    v-if="index < orderedGroupQuestions.length - 1"
                    icon="mdi-arrow-right"
                    size="16"
                    color="medium-emphasis"
                  />
                </template>
              </div>
            </div>
          </v-card>

          <v-card class="pa-0 mt-4" variant="flat">
            <v-card-title class="text-h6">Interactive Client Simulator</v-card-title>
            <v-card-subtitle class="pa-0">
              Fill each step, move next, and come back previous.
            </v-card-subtitle>

            <v-row class="px-2 pb-4 mt-3" dense>
              <v-col cols="12" md="8">
                <div v-if="!simCurrentQuestion" class="text-body-2 text-medium-emphasis">
                  No questions available.
                </div>

                <div v-else class="d-flex flex-column ga-3">
                  <div class="d-flex align-center ga-2">
                    <v-chip size="small" variant="tonal" label color="primary">
                      Step {{ simQuestionIndex + 1 }} of {{ orderedGroupQuestions.length }}
                    </v-chip>
                    <span class="text-subtitle-1">{{ simCurrentQuestion.title }}</span>
                  </div>

                  <div class="text-caption text-medium-emphasis">
                    {{ simCurrentQuestion.code }} | {{ simCurrentQuestion.field_type }}
                  </div>

                  <v-radio-group
                    v-if="simCurrentQuestion.options?.length"
                    v-model="simSelectedOptionId"
                    density="compact"
                    hide-details
                  >
                    <v-radio
                      v-for="option in simCurrentQuestion.options"
                      :key="option.id"
                      :label="option.label"
                      :value="option.id"
                    />
                  </v-radio-group>

                  <v-text-field
                    v-else-if="simCurrentQuestion.field_type !== 'schedule'"
                    v-model="simInputValue"
                    density="compact"
                    variant="outlined"
                    label="Client input"
                    hide-details
                  />

                  <v-row v-else dense>
                    <v-col cols="12" sm="6">
                      <v-text-field
                        v-model="simScheduleDate"
                        type="date"
                        density="compact"
                        variant="outlined"
                        label="Preferred date"
                        hide-details
                      />
                    </v-col>
                    <v-col cols="12" sm="6">
                      <v-text-field
                        v-model="simScheduleTime"
                        type="time"
                        density="compact"
                        variant="outlined"
                        label="Preferred time"
                        hide-details
                      />
                    </v-col>
                  </v-row>

                  <div class="d-flex align-center ga-2 mt-1">
                    <v-btn
                      size="small"
                      variant="outlined"
                      :disabled="simQuestionIndex === 0 && !simFinished"
                      @click="goPreviousQuestion"
                    >
                      Previous
                    </v-btn>
                    <v-btn
                      size="small"
                      color="primary"
                      variant="tonal"
                      :disabled="orderedGroupQuestions.length === 0"
                      @click="goNextQuestion"
                    >
                      {{ simQuestionIndex >= orderedGroupQuestions.length - 1 ? "Finish" : "Next" }}
                    </v-btn>
                    <v-btn size="small" variant="text" color="primary" @click="resetFlowSimulator">
                      Restart
                    </v-btn>
                  </div>
                </div>
              </v-col>

              <v-col cols="12" md="4">
                <v-card v-if="simFinished" class="pa-0" variant="flat">
                  <v-card-title class="text-subtitle-1">Summary Preview</v-card-title>
                  <v-table density="compact">
                    <thead>
                      <tr>
                        <th>Question</th>
                        <th>Answer</th>
                        <th>Price</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr v-for="row in simSummaryRows" :key="row.question_id">
                        <td>{{ row.code }}</td>
                        <td>{{ row.answer }}</td>
                        <td>{{ row.price }}</td>
                      </tr>
                      <tr>
                        <td colspan="2"><strong>Total</strong></td>
                        <td><strong>{{ simSummaryTotal }}</strong></td>
                      </tr>
                    </tbody>
                  </v-table>
                </v-card>
              </v-col>
            </v-row>
          </v-card>
        </v-window-item>
      </v-window>
    </template>
  </v-container>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from "vue";
import { useRoute } from "vue-router";
import { getQuestions } from "../../services/questions.api";
import {
  attachServiceGroupQuestion,
  getServiceGroupDetail,
  removeServiceGroupQuestion,
  updateServiceGroupQuestion,
} from "../../services/service-groups.api";

type ServiceItemBrief = {
  id: number;
  name: string;
  slug: string;
  outcome_type: string;
  is_active: boolean;
};

type GroupQuestionRow = {
  question_id: number;
  code: string | null;
  title: string | null;
  field_type: string | null;
  options_count: number;
  options: Array<{
    id: number;
    label: string;
    value: string;
    price_adjustment: string | number;
  }>;
  sort_order: number;
  is_start: boolean;
};

type TenantRow = {
  id: number;
  name: string;
  logo_url: string | null;
  status: string;
  address_line: {
    line_1: string | null;
    city: string | null;
    state?: string | null;
  } | null;
  phone: string | null;
  code: string | null;
};

type GroupDetail = {
  id: number;
  name: string;
  slug: string;
  meta: { icon_md?: string; icon_mdi?: string; color?: string } | null;
  category_name: string | null;
  service_items: ServiceItemBrief[];
  group_questions: GroupQuestionRow[];
  tenants: TenantRow[];
};

type QuestionOption = {
  id: number;
  label: string;
};

type QuestionListRow = {
  id: number;
  code: string;
  title: string;
  field_type: string;
};

const route = useRoute();
const groupId = Number(route.params.id);

const detail = ref<GroupDetail | null>(null);
const editableRows = ref<GroupQuestionRow[]>([]);
const expandedQuestionIds = ref<string[]>([]);
const errorMessage = ref("");
const isMutating = ref(false);
const activeTab = ref("services");

const selectedQuestionId = ref<number | null>(null);
const newSortOrder = ref(0);
const newIsStart = ref(false);

const questionOptions = ref<QuestionOption[]>([]);
const isLoadingQuestionOptions = ref(false);
let questionSearchDebounce: ReturnType<typeof setTimeout> | null = null;
const simQuestionIndex = ref(0);
const simSelectedOptionId = ref<number | null>(null);
const simInputValue = ref("");
const simScheduleDate = ref("");
const simScheduleTime = ref("");
const simFinished = ref(false);
const simAnswers = ref<Record<number, { optionId: number | null; inputValue: string; scheduleDate: string; scheduleTime: string; label: string; price: number | null }>>({});

const serviceHeaders = [
  { title: "Name", key: "name" },
  { title: "Slug", key: "slug" },
  { title: "Outcome", key: "outcome_type" },
  { title: "Active", key: "is_active" },
  { title: "Actions", key: "actions", sortable: false },
];

const questionHeaders = [
  { title: "Code", key: "code" },
  { title: "Title", key: "title" },
  { title: "Field", key: "field_type" },
  { title: "Options", key: "options_count" },
  { title: "Sort", key: "sort_order" },
  { title: "Start", key: "is_start" },
  { title: "Actions", key: "actions", sortable: false },
];

const tenantHeaders = [
  { title: "Tenant", key: "name" },
  { title: "Code", key: "code" },
  { title: "Phone", key: "phone" },
  { title: "Address", key: "address_line" },
  { title: "Status", key: "status" },
];

const orderedGroupQuestions = computed(() =>
  [...(detail.value?.group_questions ?? [])].sort((a, b) => {
    if (a.sort_order !== b.sort_order) {
      return a.sort_order - b.sort_order;
    }

    return a.question_id - b.question_id;
  }),
);

const simCurrentQuestion = computed(() => orderedGroupQuestions.value[simQuestionIndex.value] ?? null);
const simSummaryRows = computed(() =>
  orderedGroupQuestions.value.map((question) => {
    const answer = simAnswers.value[question.question_id];
    return {
      question_id: question.question_id,
      code: question.code ?? "-",
      answer: answer?.label || "-",
      price: answer?.price !== null && answer?.price !== undefined ? Number(answer.price).toFixed(2) : "-",
    };
  }),
);
const simSummaryTotal = computed(() => {
  const total = Object.values(simAnswers.value).reduce((carry, answer) => {
    if (answer.price === null || answer.price === undefined) {
      return carry;
    }
    return carry + Number(answer.price);
  }, 0);
  return total.toFixed(2);
});

const hydrateRows = (): void => {
  editableRows.value = (detail.value?.group_questions ?? []).map((row) => ({ ...row }));
  expandedQuestionIds.value = [];
  resetFlowSimulator();
};

const isQuestionExpanded = (questionId: number): boolean =>
  expandedQuestionIds.value.includes(String(questionId));

const toggleQuestionExpand = (questionId: number): void => {
  const idStr = String(questionId);
  if (isQuestionExpanded(questionId)) {
    expandedQuestionIds.value = expandedQuestionIds.value.filter((id) => id !== idStr);
    return;
  }

  expandedQuestionIds.value = [...expandedQuestionIds.value, idStr];
};

const resetFlowSimulator = (): void => {
  simQuestionIndex.value = 0;
  simSelectedOptionId.value = null;
  simInputValue.value = "";
  simScheduleDate.value = "";
  simScheduleTime.value = "";
  simFinished.value = false;
  simAnswers.value = {};
};

const goPreviousQuestion = (): void => {
  if (simFinished.value) {
    simFinished.value = false;
    return;
  }

  if (simQuestionIndex.value <= 0) {
    return;
  }

  simQuestionIndex.value -= 1;
  loadCurrentAnswer();
};

const goNextQuestion = (): void => {
  captureCurrentAnswer();

  if (simQuestionIndex.value >= orderedGroupQuestions.value.length - 1) {
    simFinished.value = true;
    return;
  }

  simQuestionIndex.value += 1;
  simFinished.value = false;
  loadCurrentAnswer();
};

const captureCurrentAnswer = (): void => {
  const current = simCurrentQuestion.value;
  if (!current) return;

  if (current.options?.length) {
    const selected = current.options.find((option) => option.id === simSelectedOptionId.value);
    simAnswers.value[current.question_id] = {
      optionId: simSelectedOptionId.value,
      inputValue: "",
      scheduleDate: "",
      scheduleTime: "",
      label: selected?.label ?? "-",
      price: selected ? Number(selected.price_adjustment || 0) : null,
    };
    return;
  }

  if (current.field_type === "schedule") {
    const date = simScheduleDate.value.trim();
    const time = simScheduleTime.value.trim();
    const label = date && time ? `${date} ${time}` : date || time || "-";
    simAnswers.value[current.question_id] = {
      optionId: null,
      inputValue: "",
      scheduleDate: date,
      scheduleTime: time,
      label,
      price: null,
    };
    return;
  }

  const text = simInputValue.value.trim();
  simAnswers.value[current.question_id] = {
    optionId: null,
    inputValue: text,
    scheduleDate: "",
    scheduleTime: "",
    label: text || "-",
    price: null,
  };
};

const loadCurrentAnswer = (): void => {
  const current = simCurrentQuestion.value;
  if (!current) return;

  const saved = simAnswers.value[current.question_id];
  if (!saved) {
    simSelectedOptionId.value = null;
    simInputValue.value = "";
    simScheduleDate.value = "";
    simScheduleTime.value = "";
    return;
  }

  simSelectedOptionId.value = saved.optionId;
  simInputValue.value = saved.inputValue;
  simScheduleDate.value = saved.scheduleDate;
  simScheduleTime.value = saved.scheduleTime;
};

const loadDetail = async (): Promise<void> => {
  errorMessage.value = "";

  if (!Number.isFinite(groupId) || groupId < 1) {
    errorMessage.value = "Invalid service group id.";
    return;
  }

  try {
    const response = await getServiceGroupDetail<{ data: GroupDetail }>(groupId);
    detail.value = response.data;
    hydrateRows();
  } catch (error) {
    errorMessage.value = error instanceof Error ? error.message : "Failed to load service group detail.";
  }
};

const loadQuestionOptions = async (search = ""): Promise<void> => {
  isLoadingQuestionOptions.value = true;

  try {
    const response = await getQuestions<{ data: QuestionListRow[] }>({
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
  editableRows.value = editableRows.value.map((row) => ({
    ...row,
    is_start: row.question_id === questionId,
  }));
};

const attachQuestion = async (): Promise<void> => {
  if (!selectedQuestionId.value) return;

  isMutating.value = true;
  try {
    const response = await attachServiceGroupQuestion<{ data: GroupDetail }>(groupId, {
      question_id: selectedQuestionId.value,
      sort_order: Number(newSortOrder.value) || 0,
      is_start: newIsStart.value,
    });

    detail.value = response.data;
    hydrateRows();
    selectedQuestionId.value = null;
    newSortOrder.value = 0;
    newIsStart.value = false;
  } catch (error) {
    errorMessage.value = error instanceof Error ? error.message : "Failed to attach question.";
  } finally {
    isMutating.value = false;
  }
};

const saveRow = async (row: GroupQuestionRow): Promise<void> => {
  isMutating.value = true;
  try {
    const response = await updateServiceGroupQuestion<{ data: GroupDetail }>(
      groupId,
      row.question_id,
      {
        sort_order: Number(row.sort_order) || 0,
        is_start: !!row.is_start,
      },
    );

    detail.value = response.data;
    hydrateRows();
  } catch (error) {
    errorMessage.value = error instanceof Error ? error.message : "Failed to update question settings.";
  } finally {
    isMutating.value = false;
  }
};

const removeRow = async (questionId: number): Promise<void> => {
  isMutating.value = true;
  try {
    const response = await removeServiceGroupQuestion<{ data: GroupDetail }>(groupId, questionId);
    detail.value = response.data;
    hydrateRows();
  } catch (error) {
    errorMessage.value = error instanceof Error ? error.message : "Failed to remove question.";
  } finally {
    isMutating.value = false;
  }
};

onMounted(async () => {
  await Promise.all([loadDetail(), loadQuestionOptions()]);
});
</script>
