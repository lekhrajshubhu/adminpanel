<template>
    <v-container class="py-6 px-14" fluid>
    <v-btn
      variant="text"
      color="primary"
      prepend-icon="mdi-arrow-left"
      class="mb-4"
      :to="{ name: 'admin.service-categories' }"
    >
      Back to Service Categories
    </v-btn>

    <v-alert v-if="errorMessage" class="mt-4" type="error" variant="tonal">
      {{ errorMessage }}
    </v-alert>

    <template v-else-if="detail">
      <v-card class="pa-0" variant="flat">
        <v-card-title class="text-h5 pa-0 d-flex align-center ga-3">
          <v-avatar size="44" color="primary" variant="tonal">
            <v-icon :icon="detail.meta?.icon_mdi || 'mdi-tag-multiple-outline'" size="24" />
          </v-avatar>
          <div class="d-flex flex-column">
            <span class="text-h5">{{ detail.name }}</span>
            <span class="text-body-2 text-medium-emphasis">Slug: {{ detail.slug }}</span>
            <span class="text-body-2 text-medium-emphasis">
              Groups: {{ detail.service_groups_count }} | Services: {{ detail.service_items_count }} | Tenants:
              {{ detail.tenants_count }}
            </span>
          </div>
        </v-card-title>
      </v-card>

      <v-tabs v-model="activeTab" class="mt-6" density="comfortable">
        <v-tab value="groups">Group List</v-tab>
        <v-tab value="tenants">Tenant List</v-tab>
      </v-tabs>
      <v-divider />

      <v-window v-model="activeTab" class="mt-4">
        <v-window-item value="groups">
          <v-card class="pa-0" variant="flat">
            <v-card-title class="text-h6">Service Groups</v-card-title>
            <v-data-table
              class="mt-3"
              :headers="groupHeaders"
              :items="detail.groups"
              :items-per-page="15"
              :hide-default-footer="detail.groups.length <= 15"
              item-value="id"
            >
              <template #item.name="{ item }">
                <div class="d-flex align-center ga-2">
                  <v-icon v-if="item.meta?.icon_mdi" :icon="item.meta.icon_mdi" size="18" />
                  <span>{{ item.name }}</span>
                </div>
              </template>
              <template #item.actions="{ item }">
                <v-btn
                  size="x-small"
                  variant="text"
                  color="primary"
                  :to="{ name: 'admin.service-group-detail', params: { id: item.id } }"
                >
                  View
                </v-btn>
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
              <template #item.is_active="{ item }">
                <v-chip size="small" variant="tonal" label :color="item.is_active ? 'success' : 'grey-darken-1'">
                  {{ item.is_active ? "Active" : "Inactive" }}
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
            </v-data-table>
          </v-card>
        </v-window-item>
      </v-window>
    </template>
  </v-container>
</template>

<script setup lang="ts">
import { onMounted, ref } from "vue";
import { useRoute } from "vue-router";
import { getServiceCategoryDetail } from "../../services/service-categories.api";

type GroupRow = {
  id: number;
  name: string;
  slug: string;
  meta: { icon_mdi?: string; color?: string } | null;
  service_items_count: number;
  tenants_count: number;
  updated_at: string | null;
};

type TenantRow = {
  id: number;
  name: string;
  slug: string;
  email: string | null;
  phone: string | null;
  logo_url: string | null;
  is_active: boolean;
  services_in_category_count: number;
};

type CategoryDetail = {
  id: number;
  name: string;
  slug: string;
  meta: { icon_mdi?: string; color?: string } | null;
  service_groups_count: number;
  service_items_count: number;
  tenants_count: number;
  groups: GroupRow[];
  tenants: TenantRow[];
};

const route = useRoute();
const categoryId = Number(route.params.id);

const detail = ref<CategoryDetail | null>(null);
const errorMessage = ref("");
const activeTab = ref("groups");

const groupHeaders = [
  { title: "Name", key: "name" },
  { title: "Slug", key: "slug" },
  { title: "Services", key: "service_items_count" },
  { title: "Tenants", key: "tenants_count" },
  { title: "Updated", key: "updated_at" },
  { title: "Actions", key: "actions", sortable: false },
];

const tenantHeaders = [
  { title: "Tenant", key: "name" },
  { title: "Slug", key: "slug" },
  { title: "Email", key: "email" },
  { title: "Phone", key: "phone" },
  { title: "Services", key: "services_in_category_count" },
  { title: "Active", key: "is_active" },
  { title: "Actions", key: "actions", sortable: false },
];

const load = async (): Promise<void> => {
  errorMessage.value = "";

  if (!Number.isFinite(categoryId) || categoryId < 1) {
    errorMessage.value = "Invalid category id.";
    return;
  }

  try {
    const response = await getServiceCategoryDetail<{ data: CategoryDetail }>(categoryId);
    detail.value = response.data;
  } catch (error) {
    errorMessage.value = error instanceof Error ? error.message : "Failed to load category detail.";
  }
};

onMounted(load);
</script>
