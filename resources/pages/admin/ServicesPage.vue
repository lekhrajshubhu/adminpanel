<template>
    <v-container class="py-6 px-14" fluid>
    <v-card class="pa-0" variant="flat">
      <v-card-title class="text-h5 pa-0">Services</v-card-title>
      <v-card-subtitle class="pa-0">Manage service groups and service items.</v-card-subtitle>

      <div class="mt-4 d-flex ga-3 flex-wrap">
        <v-text-field
          v-model="search"
          density="compact"
          variant="outlined"
          prepend-inner-icon="mdi-magnify"
          label="Search services"
          clearable
          hide-details
          style="max-width: 360px"
        />

        <v-select
          v-model="selectedCategoryId"
          :items="categoryOptions"
          item-title="title"
          item-value="value"
          density="compact"
          variant="outlined"
          label="Filter by category"
          hide-details
          clearable
          style="max-width: 280px"
        >
          <template #item="{ props, item }">
            <v-list-item v-bind="props">
              <template #prepend>
                <v-icon v-if="item.raw.icon" :icon="item.raw.icon" size="18" />
              </template>
            </v-list-item>
          </template>
          <template #selection="{ item }">
            <div class="d-flex align-center ga-2">
              <v-icon v-if="item.raw.icon" :icon="item.raw.icon" size="18" />
              <span>{{ item.raw.title }}</span>
            </div>
          </template>
        </v-select>

        <v-select
          v-model="selectedServiceGroupId"
          :items="serviceGroupOptions"
          item-title="title"
          item-value="value"
          density="compact"
          variant="outlined"
          label="Filter by service group"
          hide-details
          clearable
          style="max-width: 320px"
        >
          <template #item="{ props, item }">
            <v-list-item v-bind="props">
              <template #prepend>
                <v-icon v-if="item.raw.icon" :icon="item.raw.icon" size="18" />
              </template>
            </v-list-item>
          </template>
          <template #selection="{ item }">
            <div class="d-flex align-center ga-2">
              <v-icon v-if="item.raw.icon" :icon="item.raw.icon" size="18" />
              <span>{{ item.raw.title }}</span>
            </div>
          </template>
        </v-select>
      </div>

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
         <template #item.name="{ item }">
                    <div class="d-flex align-center ga-2">
                        <v-avatar
                            :color="item.meta?.color || 'primary'"
                            variant="tonal"
                            rounded
                            size="30"
                            class="mr-3"
                        >
                            <!-- <v-icon size="18">{{ item.meta?.icon_md || 'mdi-hammer-wrench' }}</v-icon> -->
                            <v-icon
                                v-if="item.meta?.icon_md"
                                :icon="item.meta.icon_md"
                                size="18"
                                :color="item.meta.color"
                            />
                        </v-avatar>
                        <span>{{ item.name }}</span>
                    </div>
                </template>
        <template #item.tenants_count="{ item }">
          {{ item.tenants_count > 0 ? `${item.tenants_count} tenants` : "-" }}
        </template>
        <template #item.requests_count="{ item }">
          {{ item.requests_count > 0 ? `${item.requests_count} requests` : "-" }}
        </template>
        <template #item.category_name="{ item }">
          <v-chip
            size="small"
            variant="tonal"
            label
            :color="item.category_meta?.color || '#4f46e5'"
          >
            {{ item.category_name || "-" }}
          </v-chip>
        </template>
        <template #item.group_name="{ item }">
          <v-chip
            size="small"
            variant="outlined"
            label
            :color="item.group_meta?.color || '#0f766e'"
          >
            {{ item.group_name || "-" }}
          </v-chip>
        </template>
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
        <template #item.actions="{ item }">
          <v-btn
            size="small"
            variant="text"
            color="primary"
            :to="{ name: 'admin.service-detail', params: { id: item.id } }"
          >
            View
          </v-btn>
        </template>
      </v-data-table-server>
    </v-card>
  </v-container>
</template>

<script setup lang="ts">
import { computed, onMounted, ref, watch } from "vue";
import { getServiceFilters, getServices } from "../../services/services.api";

type ServiceRow = {
  index: number;
  id: number;
  name: string;
  slug: string;
  category_name: string | null;
  category_meta: { color?: string } | null;
  group_name: string | null;
  group_meta: { color?: string } | null;
  outcome_type: string;
  is_active: string;
  meta: { color?: string; icon_md?: string } | null;
  mobile_route_name: string | null;
  attached_questions_count: number;
  requests_count: number;
  tenants_count: number;
  updated_at: string | null;
};

type CategoryFilterRow = {
  id: number;
  name: string;
  meta: { icon_mdi?: string; color?: string } | null;
};

type ServiceGroupFilterRow = {
  id: number;
  category_id: number;
  name: string;
  meta: { icon_mdi?: string; color?: string } | null;
};

type SelectOption = {
  title: string;
  value: number | null;
  icon?: string | null;
};

const headers = [
  { title: "#", key: "index" },
  { title: "Name", key: "name" },
  { title: "Category", key: "category_name" },
  { title: "Group", key: "group_name" },
  { title: "Outcome", key: "outcome_type" },
  { title: "Active", key: "is_active" },
  { title: "Questions", key: "attached_questions_count" },
  { title: "Tenants", key: "tenants_count" },
  { title: "Requests", key: "requests_count" },
  { title: "Actions", key: "actions", sortable: false },
];

const search = ref("");
const selectedCategoryId = ref<number | null>(null);
const selectedServiceGroupId = ref<number | null>(null);
const isLoading = ref(false);
const errorMessage = ref("");
const items = ref<ServiceRow[]>([]);
const page = ref(1);
const itemsPerPage = ref(15);
const totalItems = ref(0);
const hasLoadedOnce = ref(false);
const categories = ref<CategoryFilterRow[]>([]);
const serviceGroups = ref<ServiceGroupFilterRow[]>([]);

const categoryOptions = computed<SelectOption[]>(() => [
  { title: "All Categories", value: null, icon: null },
  ...categories.value.map((category) => ({
    title: category.name,
    value: category.id,
    icon: category.meta?.icon_mdi ?? null,
  })),
]);

const serviceGroupOptions = computed<SelectOption[]>(() => {
  const categoryIconById = new Map<number, string | null>(
    categories.value.map((category) => [category.id, category.meta?.icon_mdi ?? null]),
  );

  const visibleGroups = selectedCategoryId.value
    ? serviceGroups.value.filter((group) => group.category_id === selectedCategoryId.value)
    : serviceGroups.value;

  return [
    { title: "All Service Groups", value: null, icon: null },
    ...visibleGroups.map((group) => ({
      title: group.name,
      value: group.id,
      icon: group.meta?.icon_mdi ?? categoryIconById.get(group.category_id) ?? null,
    })),
  ];
});

const loadFilters = async () => {
  const response = await getServiceFilters<{
    data: {
      categories: CategoryFilterRow[];
      service_groups: ServiceGroupFilterRow[];
    };
  }>();

  categories.value = response.data.categories;
  serviceGroups.value = response.data.service_groups;
};

const load = async () => {
  if (isLoading.value) return;

  isLoading.value = true;
  errorMessage.value = "";

  try {
    const response = await getServices<{
      data: Array<Omit<ServiceRow, "is_active"> & { is_active: boolean }>;
      meta: { total: number; current_page: number; per_page: number };
    }>({
      page: page.value,
      per_page: itemsPerPage.value,
      search: search.value,
      category_id: selectedCategoryId.value ?? undefined,
      service_group_id: selectedServiceGroupId.value ?? undefined,
    });

    items.value = response.data.map((item, idx) => ({
      ...item,
      index: ((response.meta.current_page - 1) * response.meta.per_page) + idx + 1,
      is_active: item.is_active ? "Yes" : "No",
    }));
    totalItems.value = response.meta.total;
    page.value = response.meta.current_page;
    itemsPerPage.value = response.meta.per_page;
  } catch (error) {
    errorMessage.value = error instanceof Error ? error.message : "Failed to load services.";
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

watch(selectedCategoryId, (categoryId) => {
  if (
    categoryId !== null &&
    selectedServiceGroupId.value &&
    !serviceGroups.value.some(
      (group) => group.id === selectedServiceGroupId.value && group.category_id === categoryId,
    )
  ) {
    selectedServiceGroupId.value = null;
    return;
  }

  page.value = 1;
  load();
});

watch(selectedServiceGroupId, () => {
  page.value = 1;
  load();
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

onMounted(async () => {
  await loadFilters();
  await load();
});
</script>
