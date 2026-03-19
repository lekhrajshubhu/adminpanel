<template>
  <v-card class="pa-0" variant="flat">
    <v-card-title class="text-h6">Tenants</v-card-title>
    <v-alert v-if="errorMessage" class="mt-3" type="error" variant="tonal" density="compact">
      {{ errorMessage }}
    </v-alert>

    <v-data-table
      class="mt-3"
      :headers="tenantHeaders"
      :items="tenants"
      :items-per-page="15"
      :hide-default-footer="tenants.length <= 15"
      item-value="name"
      :loading="isLoading"
    >
      <template #item.name="{ item }">
        <div class="d-flex align-center ga-2">
          <v-avatar size="24" color="grey-lighten-3">
            <v-img v-if="item.logo_url" :src="item.logo_url" cover />
            <v-icon v-else icon="mdi-storefront-outline" size="16" />
          </v-avatar>
          <div>
            <div>{{ item.name || "-" }}</div>
            <div class="text-caption text-medium-emphasis">
              <template v-if="item.address">
                {{ item.address.line_1 || "" }}
                <template v-if="item.address.city">, {{ item.address.city }}</template>
                <template v-if="item.address.state">, {{ item.address.state }}</template>
              </template>
              <template v-else>-</template>
            </div>
          </div>
        </div>
      </template>
      <template #item.base_price="{ item }">
        <span>
          <template v-if="item.base_price">
            <strong>{{ item.base_price }}</strong>
          </template>
          <template v-else>-</template>
        </span>
      </template>
      <template #item.status="{ item }">
        <v-chip
          size="small"
          variant="tonal"
          label
          :color="item.status === 'active' ? 'success' : 'grey-darken-1'"
        >
          {{ item.status ? item.status.charAt(0).toUpperCase() + item.status.slice(1) : "-" }}
        </v-chip>
      </template>
    </v-data-table>
  </v-card>
</template>

<script setup lang="ts">
import { onMounted, ref, watch } from "vue";
import { getServiceTenants } from "../../../services/services.api";

type ServiceTenant = {
  name: string | null;
  logo_url: string | null;
  base_price: string | number | null;
  currency: string | null;
  lead_time_hours: number | null;
  status: string | null;
  address: {
    line_1: string | null;
    city: string | null;
    state: string | null;
  } | null;
};

const props = defineProps<{ service: { id: number; name: string; slug: string } }>();

const tenants = ref<ServiceTenant[]>([]);
const isLoading = ref(false);
const errorMessage = ref("");
const hasLoaded = ref(false);

const tenantHeaders = [
  { title: "Tenant", key: "name" },
  { title: "Base Price", key: "base_price" },
  { title: "Lead Time (h)", key: "lead_time_hours" },
  { title: "Status", key: "status" },
];

const loadTenants = async (): Promise<void> => {
  if (hasLoaded.value || isLoading.value) return;

  errorMessage.value = "";
  isLoading.value = true;
  try {
    const response = await getServiceTenants<{ data: { tenants: ServiceTenant[] } }>(
      props.service.id,
    );
    tenants.value = response.data.tenants ?? [];
    hasLoaded.value = true;
  } catch (error) {
    errorMessage.value = error instanceof Error ? error.message : "Failed to load tenants.";
  } finally {
    isLoading.value = false;
  }
};

watch(
  () => props.service?.id,
  (id) => {
    if (id) {
      loadTenants();
    }
  },
  { immediate: true },
);

onMounted(loadTenants);
</script>
