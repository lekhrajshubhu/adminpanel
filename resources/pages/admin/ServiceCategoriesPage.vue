<template>
    <v-container class="py-6 px-14" fluid>
    <v-card class="pa-0" variant="flat">
      <v-card-title class="text-h5 pa-0">Service Categories</v-card-title>
      <v-card-subtitle class="pa-0">Manage service category taxonomy for the marketplace.</v-card-subtitle>

      <v-text-field
        v-model="search"
        style="max-width: 300px;"
        class="mt-4"
        density="compact"
        variant="outlined"
        prepend-inner-icon="mdi-magnify"
        label="Search categories"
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
        <template #item.index="{ index }">
          {{ (page - 1) * itemsPerPage + index + 1 }}
        </template>
        <template #item.name="{ item }">
          <div class="d-flex align-center ga-2">
            <v-icon
              v-if="item.meta?.icon_md || item.meta?.icon_mdi"
              :icon="item.meta?.icon_md || item.meta?.icon_mdi"
              size="18"
              :style="{ color: item.meta?.color || '#64748b' }"
            />
            <span>{{ item.name }}</span>
          </div>
        </template>
        <template #item.service_groups_count="{ item }">
          {{ item.service_groups_count }} groups
        </template>
        <template #item.service_items_count="{ item }">
          {{ item.service_items_count }} services
        </template>
        <template #item.actions="{ item }">
          <v-btn
            size="small"
            variant="outlined"
            color="primary"
            prepend-icon="mdi-eye-outline"
            :to="{ name: 'admin.service-category-detail', params: { id: item.id } }"
          >
            View
          </v-btn>
        </template>
      </v-data-table-server>
    </v-card>
  </v-container>
</template>

<script setup lang="ts">
import { onMounted, ref, watch } from "vue";
import { getServiceCategories } from "../../services/service-categories.api";

type ServiceCategoryRow = {
  id: number;
  name: string;
  slug: string;
  meta: { icon_md?: string; icon_mdi?: string; color?: string } | null;
  service_groups_count: number;
  service_items_count: number;
  updated_at: string | null;
};

const headers = [
  { title: "#", key: "index", sortable: false },
  { title: "Name", key: "name" },
  { title: "Slug", key: "slug" },
  { title: "Groups", key: "service_groups_count" },
  { title: "Services", key: "service_items_count" },
  { title: "Actions", key: "actions", sortable: false },
];

const search = ref("");
const isLoading = ref(false);
const errorMessage = ref("");
const items = ref<ServiceCategoryRow[]>([]);
const page = ref(1);
const itemsPerPage = ref(15);
const totalItems = ref(0);
const hasLoadedOnce = ref(false);

const load = async () => {
  if (isLoading.value) return;

  isLoading.value = true;
  errorMessage.value = "";

  try {
    const response = await getServiceCategories<{
      data: ServiceCategoryRow[];
      meta: { total: number; current_page: number; per_page: number };
    }>({
      page: page.value,
      per_page: itemsPerPage.value,
      search: search.value,
    });

    items.value = response.data;
    totalItems.value = response.meta.total;
    page.value = response.meta.current_page;
    itemsPerPage.value = response.meta.per_page;
  } catch (error) {
    errorMessage.value = error instanceof Error ? error.message : "Failed to load categories.";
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
