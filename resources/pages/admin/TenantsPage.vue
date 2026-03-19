<template>
    <v-container class="py-6 px-14" fluid>
    <v-card class="pa-0" variant="flat">
      <v-card-title class="text-h5 pa-0">Tenants</v-card-title>
      <v-card-subtitle class="pa-0">Manage multi-tenant marketplace providers.</v-card-subtitle>

      <v-text-field v-model="search" class="mt-4" density="compact" variant="outlined" prepend-inner-icon="mdi-magnify"
        label="Search tenants" hide-details />

      <v-alert v-if="errorMessage" class="mt-4" type="error" variant="tonal">
        {{ errorMessage }}
      </v-alert>

      <v-data-table-server class="mt-4" :headers="headers" :items="items" :items-length="totalItems"
        :loading="isLoading" :items-per-page="itemsPerPage" :page="page"
        :hide-default-footer="totalItems <= itemsPerPage" item-value="id" @update:options="onOptionsUpdate">
        <template #item.name="{ item }">
          <div class="d-flex align-center ga-2">
            <v-avatar size="24" color="grey-lighten-3" rounded>
              <v-img v-if="item.logo" :src="item.logo" cover />
              <v-icon v-else icon="mdi-storefront-outline" size="16" />
            </v-avatar>
            <span>{{ item.name }}</span>
          </div>
        </template>

        <template #item.status="{ item }">
          <v-chip size="small" variant="tonal" label :color="item.status === 'active' ? 'success' : 'grey-darken-1'">
            {{ item.status === 'active' ? 'Active' : 'Inactive' }}
          </v-chip>
        </template>

        <template #item.joined_on="{ item }">
          <span>{{ formatDateTime(item.joined_on) }}</span>
        </template>

        <template #item.actions="{ item }">
          <v-btn
            size="small"
            color="primary"
            variant="flat"
            :to="{ name: 'admin.tenant-detail', params: { id: item.id } }"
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
import { getTenants } from "../../services/tenants.api";
import { formatDateTime } from "../../utils";

// Only fields present in the migration
// id, name, code, status, timezone, currency, phone, logo, created_at, updated_at, deleted_at

type TenantRow = {
  id: number;
  name: string;
  code: string;
  status: string;
  timezone: string | null;
  currency: string | null;
  phone: string | null;
  logo: string | null;
  joined_on: string | null;
  members_count?: number;
};

const headers = [
  { title: "Name", key: "name" },
  { title: "Code", key: "code" },
  { title: "Status", key: "status" },
  { title: "Timezone", key: "timezone" },
  { title: "Currency", key: "currency" },
  { title: "Phone", key: "phone" },
  { title: "Joined", key: "joined_on" },
  { title: "Members", key: "members_count" },
  { title: "Services", key: "services_count" },
  { title: "Actions", key: "actions", sortable: false },
];

const search = ref("");
const isLoading = ref(false);
const errorMessage = ref("");
const items = ref<TenantRow[]>([]);
const page = ref(1);
const itemsPerPage = ref(15);
const totalItems = ref(0);
const hasLoadedOnce = ref(false);

const load = async () => {
  if (isLoading.value) return;

  isLoading.value = true;
  errorMessage.value = "";

  try {
    const response = await getTenants<{
      data: TenantRow[];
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
    errorMessage.value = error instanceof Error ? error.message : "Failed to load tenants.";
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
