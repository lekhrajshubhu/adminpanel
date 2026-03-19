<template>
  <v-card class="pa-0" variant="flat">
    <v-card-title class="text-h6 pa-0">Tenant Services</v-card-title>

    <div style="max-width: 400px;">
      <v-text-field v-model="search" class="mt-3" density="compact" variant="outlined" prepend-inner-icon="mdi-magnify"
        label="Search tenant services" hide-details="auto" />
    </div>


    <v-alert v-if="servicesError" class="mt-4" type="error" variant="tonal">
      {{ servicesError }}
    </v-alert>

    <v-data-table-server class="mt-4 border" :headers="headers" :items="items" :items-length="totalItems" :loading="isLoading"
      :items-per-page="itemsPerPage" :page="page" :hide-default-footer="totalItems <= itemsPerPage"
      :item-value="(row: any) => String(row.id)" :expanded="expandedServiceIds" @update:expanded="onExpandedUpdate"
      @update:options="onOptionsUpdate">
      <template #item.question_count="{ item }">
        <div v-if="item.question_count > 0" class="d-flex align-center ga-2">
          <span>{{ item.question_count }} questions</span>
          <v-btn size="x-small" variant="text" icon @click.stop="toggleServiceExpand(item.id)">
            <v-icon :icon="isServiceExpanded(item.id) ? 'mdi-chevron-up' : 'mdi-chevron-down'" size="16" />
          </v-btn>
        </div>
        <span v-else>-</span>
      </template>
      <template #item.is_active="{ item }">
        <v-chip size="small" variant="tonal" label :color="item.is_active === 'Yes' ? 'success' : 'grey-darken-1'">
          {{ item.is_active === "Yes" ? "Active" : "Inactive" }}
        </v-chip>
      </template>
      <template #expanded-row="{ columns, item }">
        <tr>
          <td :colspan="columns.length" class="bg-grey-lighten-5">
            <div class="py-3 px-2">
              <v-container fluid>
                <v-row>
                  <v-col cols="12" lg="6">
                    <div>
                      <div class="text-subtitle-2 mb-2">Question Hierarchy</div>
                      <div v-if="orderedServiceFlow(item).length > 0" class="d-flex flex-column ga-3 pa-4">
                        <div v-for="(question, index) in orderedServiceFlow(item)"
                          :key="`${item.id}-flow-question-${question.id}`" class="pa-3 rounded bg-grey-lighten-5">
                          <div class="d-flex flex-wrap align-center ga-2 mb-2">
                            <v-chip size="small" variant="tonal" label color="primary">
                              {{ index + 1 }}
                            </v-chip>
                            <span class="text-body-2 font-weight-medium">{{ question.title || "-" }}</span>
                            <v-chip size="x-small" variant="outlined" label>{{ question.code || "-"
                            }}</v-chip>
                            <v-chip size="x-small" variant="outlined" label>{{ question.field_type || "-"
                            }}</v-chip>
                            <v-chip size="x-small" variant="outlined" label>{{ question.source }}</v-chip>
                          </div>

                          <div class="text-caption text-medium-emphasis mb-2">
                            Default next:
                            <strong>
                              {{
                                question.next_question_id
                                  ? (flowQuestionCodeById(item, question.next_question_id) || `Question
                              #${question.next_question_id}`)
                                  : "End Flow"
                              }}
                            </strong>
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
                              <tr v-if="(question.options?.length ?? 0) === 0">
                                <td colspan="3">No options. Client enters value directly.</td>
                              </tr>
                              <tr v-for="option in question.options || []" :key="`flow-option-${option.id}`">
                                <td>{{ option.label }} ({{ option.value }})</td>
                                <td>{{ Number(option.price_adjustment || 0).toFixed(2) }}</td>
                                <td>
                                  {{
                                    option.next_question_id
                                      ? (flowQuestionCodeById(item, option.next_question_id) || `Question
                                  #${option.next_question_id}`)
                                      : "-"
                                  }}
                                </td>
                              </tr>
                            </tbody>
                          </v-table>
                        </div>
                      </div>
                      <div v-else class="text-body-2 text-medium-emphasis">-</div>
                    </div>
                  </v-col>
                  <v-col cols="12" lg="6">
                    <div>
                      <div class="text-subtitle-2 mb-2">Client Form Simulation</div>
                      <div v-if="orderedServiceFlow(item).length === 0" class="text-body-2 text-medium-emphasis">
                        No questions available for simulation.
                      </div>
                      <div v-else>
                        <v-card v-if="!isSimulationCompleted(item.id)" class="pa-4" variant="flat">
                          <div class="d-flex align-center ga-2 mb-2">
                            <v-chip size="small" variant="tonal" label color="primary">
                              Step {{ simulationStepLabel(item) }}
                            </v-chip>
                            <span class="text-body-2">{{ currentFlowQuestion(item)?.title || "-" }}</span>
                          </div>
                          <div class="text-caption text-medium-emphasis mb-3">
                            {{ currentFlowQuestion(item)?.code || "-" }} | {{
                              currentFlowQuestion(item)?.field_type || "-" }}
                          </div>

                          <v-radio-group v-if="(currentFlowQuestion(item)?.options?.length ?? 0) > 0"
                            v-model="simState(item).selectedOptionId" density="compact" hide-details>
                            <v-radio v-for="option in currentFlowQuestion(item)?.options || []" :key="option.id"
                              :label="option.label" :value="option.id" />
                          </v-radio-group>

                          <v-row v-else-if="currentFlowQuestion(item)?.field_type === 'schedule'" dense>
                            <v-col cols="12" sm="6">
                              <v-text-field v-model="simState(item).scheduleDate" type="date" density="compact"
                                variant="outlined" label="Preferred date" hide-details />
                            </v-col>
                            <v-col cols="12" sm="6">
                              <v-text-field v-model="simState(item).scheduleTime" type="time" density="compact"
                                variant="outlined" label="Preferred time" hide-details />
                            </v-col>
                          </v-row>

                          <v-text-field v-else v-model="simState(item).inputValue" density="compact" variant="outlined"
                            label="Client answer" hide-details />

                          <div class="d-flex align-center ga-2 mt-3">
                            <v-btn size="small" variant="outlined" :disabled="!canGoPrevious(item.id)"
                              @click="goPrevious(item)">
                              Previous
                            </v-btn>
                            <v-btn size="small" color="primary" variant="tonal" @click="goNext(item)">
                              {{ isLastStep(item) ? "Complete" : "Next" }}
                            </v-btn>
                            <v-btn size="small" variant="text" @click="resetSimulation(item)">
                              Restart
                            </v-btn>
                          </div>
                        </v-card>

                        <v-card v-else class="pa-0" variant="flat">
                          <div class="text-subtitle-2 mb-2">Review Detail</div>
                          <v-table density="compact">
                            <thead>
                              <tr>
                                <th>Question</th>
                                <th>Answer</th>
                                <th>Price</th>
                              </tr>
                            </thead>
                            <tbody>
                              <tr v-for="row in simulationReviewRows(item)" :key="`${item.id}-review-${row.question_id}`">
                                <td>{{ row.question }}</td>
                                <td>{{ row.answer }}</td>
                                <td>{{ row.price }}</td>
                              </tr>
                              <tr>
                                <td colspan="2"><strong>Total</strong></td>
                                <td><strong>{{ simulationTotal(item) }}</strong></td>
                              </tr>
                            </tbody>
                          </v-table>
                          <div class="mt-3">
                            <v-btn size="small" variant="tonal" color="primary" @click="resetSimulation(item)">
                              Start Again
                            </v-btn>
                          </div>
                        </v-card>
                      </div>
                    </div>
                  </v-col>
                </v-row>
              </v-container>
            </div>
          </td>
        </tr>
      </template>
    </v-data-table-server>
  </v-card>
</template>

<script setup lang="ts">
import { onMounted, ref, watch } from "vue";
import { getTenantServices } from "../../../services/tenants.api";

const props = defineProps<{
  tenantId: number;
}>();

type TenantServiceRow = {
  id: number;
  service_item_id: number;
  service_name: string | null;
  service_slug: string | null;
  category_name: string | null;
  group_name: string | null;
  is_active: string;
  base_price: string | number | null;
  currency: string;
  lead_time_hours: number | null;
  question_count: number;
  question_flow: Array<{
    id: number;
    code: string | null;
    title: string | null;
    source: string;
    field_type: string | null;
    is_required: boolean;
    is_active: boolean;
    previous_question_id: number | null;
    next_question_id: number | null;
    sort_order: number | null;
    is_start: boolean;
    options: Array<{
      id: number;
      label: string;
      value: string;
      price_adjustment: string | number;
      next_question_id: number | null;
    }>;
  }>;
  updated_at: string | null;
};

type SimulationAnswer = {
  optionId: number | null;
  inputValue: string;
  scheduleDate: string;
  scheduleTime: string;
  label: string;
  price: number | null;
};

type SimulationState = {
  currentQuestionId: number | null;
  history: number[];
  selectedOptionId: number | null;
  inputValue: string;
  scheduleDate: string;
  scheduleTime: string;
  answers: Record<number, SimulationAnswer>;
  completed: boolean;
};

const search = ref("");
const items = ref<TenantServiceRow[]>([]);
const expandedServiceIds = ref<string[]>([]);
const simulationStates = ref<Record<number, SimulationState>>({});
const page = ref(1);
const itemsPerPage = ref(15);
const totalItems = ref(0);
const hasLoadedServicesOnce = ref(false);
const isLoading = ref(false);
const servicesError = ref("");

const headers = [
  { title: "ID", key: "id" },
  { title: "Service", key: "service_name" },
  { title: "Category", key: "category_name" },
  { title: "Group", key: "group_name" },
  { title: "Active", key: "is_active" },
  { title: "Questions", key: "question_count" },
  { title: "Base Price", key: "base_price" },
  { title: "Currency", key: "currency" },
  { title: "Lead Time (h)", key: "lead_time_hours" },
  { title: "Updated", key: "updated_at" },
];

const isServiceExpanded = (id: number): boolean => expandedServiceIds.value.includes(String(id));

const toggleServiceExpand = (id: number): void => {
  const idStr = String(id);
  if (isServiceExpanded(id)) {
    expandedServiceIds.value = expandedServiceIds.value.filter((rowId) => rowId !== idStr);
    return;
  }

  expandedServiceIds.value = [...expandedServiceIds.value, idStr];
};

const onExpandedUpdate = (value: unknown): void => {
  expandedServiceIds.value = Array.isArray(value) ? value.map(String) : [];
};

const orderedServiceFlow = (row: TenantServiceRow) => {
  return [...(row.question_flow || [])].sort((a, b) => {
    if (a.sort_order === null && b.sort_order !== null) return 1;
    if (a.sort_order !== null && b.sort_order === null) return -1;
    if ((a.sort_order ?? 0) !== (b.sort_order ?? 0)) return (a.sort_order ?? 0) - (b.sort_order ?? 0);
    return a.id - b.id;
  });
};

const flowQuestionCodeById = (row: TenantServiceRow, questionId: number | null): string | null => {
  if (!questionId) return null;
  return row.question_flow.find((question) => question.id === questionId)?.code ?? null;
};

const initSimulationState = (row: TenantServiceRow): SimulationState => {
  const flow = orderedServiceFlow(row);
  const start = flow.find((question) => question.is_start) ?? flow[0] ?? null;

  return {
    currentQuestionId: start?.id ?? null,
    history: [],
    selectedOptionId: null,
    inputValue: "",
    scheduleDate: "",
    scheduleTime: "",
    answers: {},
    completed: false,
  };
};

const simState = (row: TenantServiceRow): SimulationState => {
  if (!simulationStates.value[row.id]) {
    simulationStates.value[row.id] = initSimulationState(row);
  }

  return simulationStates.value[row.id];
};

const currentFlowQuestion = (row: TenantServiceRow) => {
  const state = simState(row);
  if (!state.currentQuestionId) return null;
  return orderedServiceFlow(row).find((question) => question.id === state.currentQuestionId) ?? null;
};

const simulationStepLabel = (row: TenantServiceRow): string => {
  const flow = orderedServiceFlow(row);
  const current = currentFlowQuestion(row);
  if (!current) return `${flow.length}`;
  const idx = flow.findIndex((question) => question.id === current.id);
  return `${idx + 1} of ${flow.length}`;
};

const hydrateDraftFromSavedAnswer = (row: TenantServiceRow): void => {
  const state = simState(row);
  const current = currentFlowQuestion(row);
  if (!current) return;

  const saved = state.answers[current.id];
  if (!saved) {
    state.selectedOptionId = null;
    state.inputValue = "";
    state.scheduleDate = "";
    state.scheduleTime = "";
    return;
  }

  state.selectedOptionId = saved.optionId;
  state.inputValue = saved.inputValue;
  state.scheduleDate = saved.scheduleDate;
  state.scheduleTime = saved.scheduleTime;
};

const captureCurrentAnswer = (row: TenantServiceRow): void => {
  const state = simState(row);
  const current = currentFlowQuestion(row);
  if (!current) return;

  if ((current.options?.length ?? 0) > 0) {
    const selected = current.options.find((option) => option.id === state.selectedOptionId);
    state.answers[current.id] = {
      optionId: state.selectedOptionId,
      inputValue: "",
      scheduleDate: "",
      scheduleTime: "",
      label: selected?.label ?? "-",
      price: selected ? Number(selected.price_adjustment || 0) : null,
    };
    return;
  }

  if (current.field_type === "schedule") {
    const date = state.scheduleDate.trim();
    const time = state.scheduleTime.trim();
    const label = date && time ? `${date} ${time}` : date || time || "-";
    state.answers[current.id] = {
      optionId: null,
      inputValue: "",
      scheduleDate: date,
      scheduleTime: time,
      label,
      price: null,
    };
    return;
  }

  const text = state.inputValue.trim();
  state.answers[current.id] = {
    optionId: null,
    inputValue: text,
    scheduleDate: "",
    scheduleTime: "",
    label: text || "-",
    price: null,
  };
};

const nextQuestionId = (row: TenantServiceRow): number | null => {
  const flow = orderedServiceFlow(row);
  const state = simState(row);
  const current = currentFlowQuestion(row);
  if (!current) return null;

  if ((current.options?.length ?? 0) > 0) {
    const selected = current.options.find((option) => option.id === state.selectedOptionId);
    if (selected?.next_question_id) {
      return selected.next_question_id;
    }
  }

  if (current.next_question_id) {
    return current.next_question_id;
  }

  const idx = flow.findIndex((question) => question.id === current.id);
  if (idx === -1 || idx >= flow.length - 1) {
    return null;
  }

  return flow[idx + 1].id;
};

const isLastStep = (row: TenantServiceRow): boolean => {
  return nextQuestionId(row) === null;
};

const goNext = (row: TenantServiceRow): void => {
  const state = simState(row);
  const current = currentFlowQuestion(row);
  if (!current) return;

  captureCurrentAnswer(row);
  const nextId = nextQuestionId(row);
  if (!nextId) {
    state.completed = true;
    state.currentQuestionId = null;
    return;
  }

  state.history.push(current.id);
  state.currentQuestionId = nextId;
  state.completed = false;
  hydrateDraftFromSavedAnswer(row);
};

const canGoPrevious = (rowId: number): boolean => {
  const state = simulationStates.value[rowId];
  if (!state) return false;
  if (state.completed) return true;
  return state.history.length > 0;
};

const goPrevious = (row: TenantServiceRow): void => {
  const state = simState(row);
  if (state.completed) {
    const lastAnsweredQuestionId = Object.keys(state.answers).map(Number).sort((a, b) => a - b).pop() ?? null;
    state.completed = false;
    state.currentQuestionId = lastAnsweredQuestionId;
    hydrateDraftFromSavedAnswer(row);
    return;
  }

  const prevId = state.history.pop();
  if (!prevId) return;

  state.currentQuestionId = prevId;
  hydrateDraftFromSavedAnswer(row);
};

const resetSimulation = (row: TenantServiceRow): void => {
  simulationStates.value[row.id] = initSimulationState(row);
};

const isSimulationCompleted = (rowId: number): boolean => {
  return simulationStates.value[rowId]?.completed ?? false;
};

const simulationReviewRows = (row: TenantServiceRow) => {
  const flow = orderedServiceFlow(row);
  const state = simState(row);

  return flow.map((question) => {
    const answer = state.answers[question.id];

    return {
      question_id: question.id,
      question: question.title || question.code || "-",
      answer: answer?.label || "-",
      price: answer?.price !== null && answer?.price !== undefined ? Number(answer.price).toFixed(2) : "-",
    };
  });
};

const simulationTotal = (row: TenantServiceRow): string => {
  const state = simState(row);
  const total = Object.values(state.answers).reduce((carry, answer) => {
    if (answer.price === null || answer.price === undefined) return carry;
    return carry + Number(answer.price);
  }, 0);

  return total.toFixed(2);
};

const loadServices = async () => {
  if (isLoading.value) return;

  isLoading.value = true;
  servicesError.value = "";

  try {
    const response = await getTenantServices<{
      data: Array<Omit<TenantServiceRow, "is_active"> & { is_active: boolean }>;
      meta: { total: number; current_page: number; per_page: number };
    }>(props.tenantId, {
      page: page.value,
      per_page: itemsPerPage.value,
      search: search.value,
    });

    items.value = response.data.map((item) => ({
      ...item,
      is_active: item.is_active ? "Yes" : "No",
    }));
    expandedServiceIds.value = [];
    simulationStates.value = {};
    totalItems.value = response.meta.total;
    page.value = response.meta.current_page;
    itemsPerPage.value = response.meta.per_page;
  } catch (error) {
    servicesError.value = error instanceof Error ? error.message : "Failed to load tenant services.";
  } finally {
    isLoading.value = false;
    hasLoadedServicesOnce.value = true;
  }
};

let searchDebounce: ReturnType<typeof setTimeout> | null = null;
watch(search, () => {
  if (searchDebounce) {
    clearTimeout(searchDebounce);
  }

  searchDebounce = setTimeout(() => {
    page.value = 1;
    loadServices();
  }, 250);
});

const onOptionsUpdate = (options: { page: number; itemsPerPage: number }) => {
  if (
    hasLoadedServicesOnce.value &&
    options.page === page.value &&
    options.itemsPerPage === itemsPerPage.value
  ) {
    return;
  }

  page.value = options.page;
  itemsPerPage.value = options.itemsPerPage;
  loadServices();
};

onMounted(async () => {
  await loadServices();
});
</script>
