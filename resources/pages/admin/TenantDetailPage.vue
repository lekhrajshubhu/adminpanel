<template>
    <v-container class="py-6 px-14" fluid>
    <v-btn variant="text" color="primary" prepend-icon="mdi-arrow-left" class="mb-4" :to="{ name: 'admin.tenants' }">
      Back to Tenants
    </v-btn>

    <v-alert v-if="tenantError" class="mt-4" type="error" variant="tonal">
      {{ tenantError }}
    </v-alert>

    <template v-else-if="tenant">
      <v-container fluid>
        <v-card class="pa-4 mb-6" variant="flat">
          <v-row align="center">
            <v-col cols="12" md="auto">
              <v-avatar size="80" color="primary" variant="tonal" class="rounded-lg">
                <v-img v-if="tenant.logo" :src="tenant.logo" cover />
                <v-icon v-else icon="mdi-storefront-outline" size="40" />
              </v-avatar>
            </v-col>

            <v-col>
              <div class="d-flex align-center ga-3 mb-1">
                <h1 class="text-h4 font-weight-bold mb-0">{{ tenant.name }}</h1>
                <v-chip size="small" variant="tonal" label :color="tenant.is_active ? 'success' : 'grey-darken-1'"
                  class="text-uppercase font-weight-bold">
                  {{ tenant.is_active ? "Active" : "Inactive" }}
                </v-chip>
              </div>
              <div class="d-flex flex-wrap ga-x-6 ga-y-2 text-body-2 text-medium-emphasis">
                <div class="d-flex align-center ga-1">
                  <v-icon icon="mdi-barcode" size="16" />
                  <span>{{ tenant.code }}</span>
                </div>

                <div class="d-flex align-center ga-1">
                  <v-icon icon="mdi-phone-outline" size="16" />
                  <span>{{ tenant.phone || "-" }}</span>
                </div>

                <div class="d-flex align-center ga-1">
                  <v-icon icon="mdi-clock-outline" size="16" />
                  <span>{{ tenant.timezone || "-" }}</span>
                </div>
              </div>

              <div class="mt-2 d-flex align-center ga-1 text-body-2 text-medium-emphasis">
                <v-icon icon="mdi-map-marker-outline" size="16" />
                <span>{{ tenantAddressLabel }}</span>
              </div>
            </v-col>

            <v-col cols="12" md="auto" class="d-flex ga-3">
              <v-divider vertical class="hidden-sm-and-down" />
              <div class="text-center px-4">
                <div class="text-h6 font-weight-bold">{{ tenant.services_count }}</div>
                <div class="text-caption text-medium-emphasis text-uppercase">Services</div>
              </div>
              <v-divider vertical class="hidden-sm-and-down" />
              <div class="text-center px-4">
                <div class="text-h6 font-weight-bold">{{ tenant.quotes_count }}</div>
                <div class="text-caption text-medium-emphasis text-uppercase">Quotes</div>
              </div>
            </v-col>
          </v-row>
        </v-card>

        <v-tabs v-model="activeTab" class="mt-0" density="comfortable">
          <v-tab v-for="tab in tabs" :key="tab.value" :value="tab.value">
            {{ tab.label }}
          </v-tab>
        </v-tabs>
        <v-divider />

        <div class="mt-4">
          <v-fade-transition mode="out-in">
            <component :is="activeComponent" v-bind="activeComponentProps" :key="activeTab" />
          </v-fade-transition>
        </div>
      </v-container>
    </template>
  </v-container>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from "vue";
import { useRoute } from "vue-router";
import { getTenantDetail } from "../../services/tenants.api";
import TenantOverviewTab from "./tenant-detail/TenantOverviewTab.vue";
import TenantServicesTab from "./tenant-detail/TenantServicesTab.vue";
import TenantCustomersTab from "./tenant-detail/TenantCustomersTab.vue";
import TenantMembersTab from "./tenant-detail/TenantMembersTab.vue";

type TenantAddress = {
  type: string | null;
  line_1: string | null;
  line_2: string | null;
  city: string | null;
  state: string | null;
  zip: string | null;
  country: string | null;
  lat: number | null;
  lng: number | null;
  is_primary: boolean;
};

type TenantMember = {
  id: number;
  first_name: string | null;
  last_name: string | null;
  email: string | null;
  phone: string | null;
  mobile: string | null;
  role: string | null;
  status: string | null;
  is_active: boolean;
  joined_at: string | null;
  last_login_at: string | null;
  email_verified_at: string | null;
};

type TenantDetail = {
  id: number;
  name: string;
  code: string;
  logo: string | null;
  phone: string | null;
  status: string | null;
  timezone: string | null;
  currency: string | null;
  address: TenantAddress | null;
  members: TenantMember[];
  is_active: boolean;
  is_verified: boolean;
  services_count: number;
  quotes_count: number;
  members_count: number;
  created_at: string | null;
  updated_at: string | null;
};

const route = useRoute();
const tenantId = Number(route.params.id);

const tenant = ref<TenantDetail | null>(null);
const tenantError = ref("");
const activeTab = ref("overview");

const tabs = [
  { label: "Details", value: "overview" },
  { label: "Services", value: "services" },
  { label: "Members", value: "members" },
  { label: "Customers", value: "customers" },
];

const componentsMap: Record<string, any> = {
  overview: TenantOverviewTab,
  services: TenantServicesTab,
  customers: TenantCustomersTab,
  members: TenantMembersTab,
};

const activeComponent = computed(() => componentsMap[activeTab.value]);
const tenantAddressLabel = computed(() => {
  const address = tenant.value?.address;
  if (!address) return "-";

  const parts = [address.line_1, address.city, address.state, address.zip, address.country]
    .map((part) => (part ?? "").trim())
    .filter((part) => part !== "");

  return parts.length > 0 ? parts.join(", ") : "-";
});

const activeComponentProps = computed(() => {
  if (activeTab.value === "overview") {
    return { tenant: tenant.value };
  }
  if (activeTab.value === "services") {
    return { tenantId: tenantId };
  }
  if (activeTab.value === "members") {
    return {
      members: tenant.value?.members ?? [],
      tenantName: tenant.value?.name ?? "",
    };
  }
  return {};
});

const loadTenant = async () => {
  tenantError.value = "";
  try {
    const response = await getTenantDetail<{ data: TenantDetail }>(tenantId);
    tenant.value = response.data;
  } catch (error) {
    tenantError.value = error instanceof Error ? error.message : "Failed to load tenant detail.";
  }
};

onMounted(() => {
  loadTenant();
});
</script>
