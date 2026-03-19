<template>
  <v-card class="pa-0" variant="flat">
    <v-card-title class="text-h6 pa-0">Team Members</v-card-title>
    <v-card-subtitle class="pa-0">
      {{ members.length }} member{{ members.length === 1 ? "" : "s" }} linked to {{ tenantName || "this tenant" }}.
    </v-card-subtitle>

    <v-alert v-if="members.length === 0" class="mt-4" type="info" variant="tonal">
      No members are connected to this tenant.
    </v-alert>

    <v-table v-else class="mt-4 border rounded" density="comfortable">
      <thead>
        <tr>
          <th>Name</th>
          <th>Role</th>
          <th>Email</th>
          <th>Phone</th>
          <th>Status</th>
          <th>Joined</th>
          <th>Last Login</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="member in members" :key="member.id">
          <td>{{ fullName(member) }}</td>
          <td>{{ member.role || "-" }}</td>
          <td>{{ member.email || "-" }}</td>
          <td>{{ member.phone || member.mobile || "-" }}</td>
          <td>
            <div class="d-flex flex-wrap ga-1">
              <v-chip size="x-small" variant="tonal" label>
                {{ member.status || "-" }}
              </v-chip>
              <v-chip size="x-small" variant="tonal" :color="member.is_active ? 'success' : 'grey-darken-1'" label>
                {{ member.is_active ? "Active" : "Inactive" }}
              </v-chip>
            </div>
          </td>
          <td>{{ formatDateTime(member.joined_at) }}</td>
          <td>{{ formatDateTime(member.last_login_at) }}</td>
        </tr>
      </tbody>
    </v-table>
  </v-card>
</template>

<script setup lang="ts">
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
};

defineProps<{
  members: TenantMember[];
  tenantName?: string;
}>();

const fullName = (member: TenantMember): string => {
  const name = [member.first_name, member.last_name]
    .map((part) => (part ?? "").trim())
    .filter((part) => part !== "")
    .join(" ");

  return name || "-";
};

const formatDateTime = (value: string | null): string => {
  if (!value) return "-";
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return "-";

  return date.toLocaleString();
};
</script>
