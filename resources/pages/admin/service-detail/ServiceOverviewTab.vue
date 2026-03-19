<template>
  <v-card class="pa-0" variant="flat">
    <v-card-title class="text-h6">Service Information</v-card-title>

    <v-row class="mt-2" dense>
      <v-col cols="12" md="3"><strong>Category:</strong> {{ overview.category_name || "-" }}</v-col>
      <v-col cols="12" md="3"><strong>Group:</strong> {{ overview.group_name || "-" }}</v-col>
      <v-col cols="12" md="2"><strong>Outcome:</strong> {{ overview.outcome_type }}</v-col>
      <v-col cols="12" md="2">
        <strong>Status:</strong>
        <v-chip
          class="ml-2"
          size="small"
          variant="tonal"
          label
          :color="overview.is_active ? 'success' : 'grey-darken-1'"
        >
          {{ overview.is_active ? "Active" : "Inactive" }}
        </v-chip>
      </v-col>
      <v-col cols="12" md="2"><strong>Tenants:</strong> {{ overview.tenants_count }}</v-col>
      <v-col cols="12" md="6"><strong>Mobile Route:</strong> {{ overview.mobile_route_name || "-" }}</v-col>
      <v-col cols="12" md="3"><strong>Questions:</strong> {{ overview.attached_questions_count }}</v-col>
      <v-col cols="12" md="3"><strong>Flow Rules:</strong> {{ overview.transitions_count }}</v-col>
    </v-row>
  </v-card>
</template>

<script setup lang="ts">
defineProps<{ overview: any }>();
</script>
