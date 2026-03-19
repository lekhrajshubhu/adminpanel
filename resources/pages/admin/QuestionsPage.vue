<template>
    <v-container class="py-6 px-14" fluid>
    <v-card class="pa-0" variant="flat">
      <v-card-title class="text-h5 pa-0">Questions</v-card-title>
      <v-card-subtitle class="pa-0">Manage dynamic service questions.</v-card-subtitle>

      <v-text-field
        v-model="search"
        class="mt-4"
        density="compact"
        variant="outlined"
        prepend-inner-icon="mdi-magnify"
        label="Search questions"
        hide-details
      />

      <v-alert v-if="errorMessage" class="mt-4" type="error" variant="tonal">
        {{ errorMessage }}
      </v-alert>

      <v-data-table-server
        class="mt-4"
        :headers="headers"
        :items="items"
        :items-length="totalItems"
        :loading="isLoading"
        :items-per-page="itemsPerPage"
        :page="page"
        :hide-default-footer="totalItems <= itemsPerPage"
        item-value="id"
        @update:options="onOptionsUpdate"
      >
        <template #item.is_active="{ item }">
          <v-chip
            size="small"
            variant="tonal"
            label
            :color="item.is_active === 'Yes' ? 'success' : 'grey-darken-1'"
          >
            {{ item.is_active === "Yes" ? "Active" : "Inactive" }}
          </v-chip>
        </template>
      </v-data-table-server>
    </v-card>
  </v-container>
</template>

<script setup lang="ts">
import { onMounted, ref, watch } from "vue";
import { getQuestions } from "../../services/questions.api";

type QuestionRow = {
  id: number;
  code: string;
  title: string;
  field_type: string;
  is_required: string;
  is_start: string;
  is_active: string;
  category_name: string | null;
  group_name: string | null;
  service_item_name: string | null;
  options_count: number;
  previous_question_code: string | null;
  next_question_code: string | null;
  updated_at: string | null;
};

const headers = [
  { title: "#", key: "index" },
  { title: "Code", key: "code" },
  { title: "Title", key: "title" },
  { title: "Field", key: "field_type" },
  { title: "Required", key: "is_required" },
  // { title: "Start", key: "is_start" },
  // { title: "Active", key: "is_active" },
  // { title: "Service", key: "service_item_name" },
  // { title: "Options", key: "options_count" },
  // { title: "Prev", key: "previous_question_code" },
  // { title: "Next", key: "next_question_code" },
];

const search = ref("");
const isLoading = ref(false);
const errorMessage = ref("");
const items = ref<QuestionRow[]>([]);
const page = ref(1);
const itemsPerPage = ref(15);
const totalItems = ref(0);
const hasLoadedOnce = ref(false);

const load = async () => {
  if (isLoading.value) return;

  isLoading.value = true;
  errorMessage.value = "";

  try {
    const response = await getQuestions<{
      data: Array<Omit<QuestionRow, "is_required" | "is_start" | "is_active"> & {
        is_required: boolean;
        is_start: boolean;
        is_active: boolean;
      }>;
      meta: { total: number; current_page: number; per_page: number };
    }>({
      page: page.value,
      per_page: itemsPerPage.value,
      search: search.value,
    });

    items.value = response.data.map((item, idx) => ({
      ...item,
      is_required: item.is_required ? "Yes" : "No",
      is_start: item.is_start ? "Yes" : "No",
      is_active: item.is_active ? "Yes" : "No",
      index: (page.value - 1) * itemsPerPage.value + idx + 1,
    }));
    totalItems.value = response.meta.total;
    page.value = response.meta.current_page;
    itemsPerPage.value = response.meta.per_page;
  } catch (error) {
    errorMessage.value = error instanceof Error ? error.message : "Failed to load questions.";
  } finally {
    isLoading.value = false;
    hasLoadedOnce.value = true;
  }
};

let searchDebounce: ReturnType<typeof setTimeout> | null = null;
watch(search, () => {
  if (searchDebounce) {
    clearTimeout(searchDebounce);
  }

  searchDebounce = setTimeout(() => {
    page.value = 1;
    load();
  }, 250);
});

const onOptionsUpdate = (options: { page: number; itemsPerPage: number }) => {
  if (
    hasLoadedOnce.value &&
    options.page === page.value &&
    options.itemsPerPage === itemsPerPage.value
  ) {
    return;
  }

  page.value = options.page;
  itemsPerPage.value = options.itemsPerPage;
  load();
};

onMounted(load);
</script>
