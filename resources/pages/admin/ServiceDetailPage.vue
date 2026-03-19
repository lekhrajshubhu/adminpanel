<template>
    <v-container class="py-6 px-14" fluid>
        <v-btn
            variant="text"
            color="primary"
            prepend-icon="mdi-arrow-left"
            class="mb-4"
            :to="{ name: 'admin.services' }"
        >
            Back to Services
        </v-btn>

        <v-alert v-if="errorMessage" class="mt-4" type="error" variant="tonal">
            {{ errorMessage }}
        </v-alert>

        <template v-else-if="overview">
            <v-card variant="flat">
                <v-card-title class="text-h5 pa-0 d-flex align-center ga-3">
                    <v-avatar
                        size="64"
                        :color="overview.meta?.color || 'primary'"
                        variant="tonal"
                        rounded
                    >
                        <v-icon
                            :icon="
                                overview.meta?.icon_md ||
                                overview.meta?.icon_mdi ||
                                'mdi-briefcase-outline'
                            "
                            size="34"
                        />
                    </v-avatar>

                    <div class="d-flex flex-column">
                        <h3>{{ overview.name }}</h3>
                        <span class="text-body-2 text-medium-emphasis">
                            Slug: {{ overview.slug }}
                        </span>
                        <span class="text-body-2 text-medium-emphasis">
                            Category: {{ overview.category_name || "-" }}
                        </span>
                    </div>
                </v-card-title>
            </v-card>

            <v-tabs v-model="activeTab" class="mt-6" density="comfortable">
                <v-tab
                    v-for="tab in tabs"
                    :key="tab.value"
                    :value="tab.value"
                >
                    {{ tab.label }}
                </v-tab>
            </v-tabs>

            <v-divider />

            <div class="mt-4">
                <transition name="fade" mode="out-in">
                    <component
                        :is="activeComponent"
                        :overview="overview"
                        :service="{
                            name: overview.name,
                            slug: overview.slug,
                            id: overview.id
                        }"
                        :key="activeTab"
                    />
                </transition>
            </div>
        </template>
    </v-container>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from "vue";
import { useRoute } from "vue-router";
import ServiceClientQuestionFlowTab from "./service-detail/ServiceClientQuestionFlowTab.vue";
import ServiceManageQuestionsTab from "./service-detail/ServiceManageQuestionsTab.vue";
import ServiceOverviewTab from "./service-detail/ServiceOverviewTab.vue";
import ServiceTenantsTab from "./service-detail/ServiceTenantsTab.vue";
import { getServiceOverview } from "../../services/services.api";

type ServiceOverview = {
    id: number;
    name: string;
    slug: string;
    meta: { icon_md?: string; icon_mdi?: string; color?: string } | null;
    mobile_route_name: string | null;
    outcome_type: string;
    is_active: boolean;
    category_name: string | null;
    group_name: string | null;
    attached_questions_count: number;
    transitions_count: number;
    tenants_count: number;
};

type TabKey =
    | "overview"
    | "manage-questions"
    | "client-question-flow"
    | "tenants";

const route = useRoute();
const serviceId = Number(route.params.id);

const overview = ref<ServiceOverview | null>(null);
const errorMessage = ref("");
const activeTab = ref<TabKey>("overview");

const tabs = [
    { label: "Overview", value: "overview", component: ServiceOverviewTab },
    {
        label: "Manage Questions",
        value: "manage-questions",
        component: ServiceManageQuestionsTab,
    },
    {
        label: "Client Question Flow",
        value: "client-question-flow",
        component: ServiceClientQuestionFlowTab,
    },
    { label: "Tenants", value: "tenants", component: ServiceTenantsTab },
];

const activeComponent = computed(() => {
    return tabs.find((tab) => tab.value === activeTab.value)?.component || ServiceOverviewTab;
});

const loadOverview = async () => {
    errorMessage.value = "";

    try {
        const response = await getServiceOverview<{ data: ServiceOverview }>(serviceId);
        overview.value = response.data;
    } catch (error) {
        errorMessage.value =
            error instanceof Error
                ? error.message
                : "Failed to load service overview.";
    }
};

onMounted(() => {
    loadOverview();
});
</script>

<style scoped>
.fade-enter-active, .fade-leave-active {
  transition: opacity 0.3s;
}
.fade-enter-from, .fade-leave-to {
  opacity: 0;
}
</style>
