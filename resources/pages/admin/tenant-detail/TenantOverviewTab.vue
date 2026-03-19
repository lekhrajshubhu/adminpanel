<template>
  <v-row>
    <v-col cols="12" md="6">
      <v-card variant="outlined" class="pa-4">
        <v-card-title class="pa-0 mb-4 text-subtitle-1 font-weight-bold">Contact & Business</v-card-title>
        <v-row dense>
          <v-col cols="12" sm="6">
            <div class="text-caption text-medium-emphasis">Phone</div>
            <div>{{ tenant.phone || "-" }}</div>
          </v-col>
          <v-col cols="12" sm="6" class="mt-2">
            <div class="text-caption text-medium-emphasis">Code</div>
            <div>{{ tenant.code || "-" }}</div>
          </v-col>
          <v-col cols="12" sm="6" class="mt-2">
            <div class="text-caption text-medium-emphasis">Status</div>
            <div>{{ tenant.status || "-" }}</div>
          </v-col>
          <v-col cols="12" sm="6" class="mt-2">
            <div class="text-caption text-medium-emphasis">Currency</div>
            <div>{{ tenant.currency || "-" }}</div>
          </v-col>
          <v-col cols="12" sm="6" class="mt-2">
            <div class="text-caption text-medium-emphasis">Timezone</div>
            <div>{{ tenant.timezone || "-" }}</div>
          </v-col>
          <v-col cols="12" class="mt-2">
            <div class="text-caption text-medium-emphasis">Office Address</div>
            <div>{{ tenantAddressLabel }}</div>
          </v-col>
        </v-row>
      </v-card>
    </v-col>
    <v-col cols="12" md="6">
      <v-card variant="outlined" class="pa-4">
        <v-card-title class="pa-0 mb-4 text-subtitle-1 font-weight-bold">Verification & Activity</v-card-title>
        <v-row dense>
          <v-col cols="12" sm="6">
            <div class="text-caption text-medium-emphasis">Verified Status</div>
            <div class="d-flex align-center ga-1">
              <v-icon :icon="tenant.is_verified ? 'mdi-check-decagram' : 'mdi-minus-circle-outline'"
                :color="tenant.is_verified ? 'success' : 'warning'" size="16" />
              {{ tenant.is_verified ? "Verified Provider" : "Pending Verification" }}
            </div>
          </v-col>
          <v-col cols="12" sm="6">
            <div class="text-caption text-medium-emphasis">Active State</div>
            <div class="d-flex align-center ga-1">
              <v-icon :icon="tenant.is_active ? 'mdi-check-circle' : 'mdi-close-circle-outline'"
                :color="tenant.is_active ? 'success' : 'error'" size="16" />
              {{ tenant.is_active ? "Active" : "Inactive" }}
            </div>
          </v-col>
          <v-col cols="12" sm="6" class="mt-2">
            <div class="text-caption text-medium-emphasis">Created At</div>
            <div>{{ formatDateTime(tenant.created_at) }}</div>
          </v-col>
          <v-col cols="12" sm="6" class="mt-2">
            <div class="text-caption text-medium-emphasis">Updated At</div>
            <div>{{ formatDateTime(tenant.updated_at) }}</div>
          </v-col>
        </v-row>
      </v-card>
    </v-col>
  </v-row>
</template>

<script setup lang="ts">
import { computed } from "vue";

const props = defineProps<{
  tenant: {
    code: string | null;
    phone: string | null;
    status: string | null;
    timezone: string | null;
    currency: string | null;
    address: {
      line_1: string | null;
      line_2: string | null;
      city: string | null;
      state: string | null;
      zip: string | null;
      country: string | null;
    } | null;
    is_active: boolean;
    is_verified: boolean;
    created_at: string | null;
    updated_at: string | null;
  };
}>();

const tenantAddressLabel = computed(() => {
  const address = props.tenant.address;
  if (!address) return "-";

  const parts = [address.line_1, address.city, address.state, address.zip, address.country]
    .map((part) => (part ?? "").trim())
    .filter((part) => part !== "");

  return parts.length > 0 ? parts.join(", ") : "-";
});

const formatDateTime = (value: string | null): string => {
  if (!value) return "-";
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return "-";

  return date.toLocaleString();
};
</script>
