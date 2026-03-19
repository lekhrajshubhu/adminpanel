<template>
    <v-container class="py-6 px-14" fluid>
        <v-card class="pa-0" variant="flat">
            <v-card-title class="text-h5 pa-0">Service Groups</v-card-title>
            <v-card-subtitle class="pa-0"
                >Configure and manage service group
                definitions.</v-card-subtitle
            >

            <div class="mt-4 d-flex ga-3 flex-wrap">
                <v-text-field
                    v-model="search"
                    density="compact"
                    variant="outlined"
                    prepend-inner-icon="mdi-magnify"
                    label="Search service groups"
                    hide-details
                    style="max-width: 360px"
                />

                <v-select
                    v-model="selectedCategory"
                    :items="categoryOptions"
                    density="compact"
                    variant="outlined"
                    label="Filter by category"
                    hide-details
                    style="max-width: 280px"
                />
            </div>

            <v-alert
                v-if="errorMessage"
                class="mt-4"
                type="error"
                variant="tonal"
            >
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
                <template #item.category="{ item }">
                    <div class="d-flex align-center ga-2">
                        <v-chip size="small" label :color="item.category?.color ?? undefined">{{ item.category?.name }}</v-chip>
                    </div>
                </template>
                <template #item.attached_questions_count="{ item }">
                    <div class="d-flex align-center ga-2">
                        <span>{{ item.attached_questions_count > 0 ? item.attached_questions_count + ' questions' : '-' }}</span>
                    </div>
                </template>
                <template #item.service_items_count="{ item }">
                    <div class="d-flex align-center ga-2">
                        <span>{{ item.service_items_count > 0 ? item.service_items_count + ' services' : '-' }}</span>
                    </div>
                </template>
                <template #item.actions="{ item }">
                    <v-btn
                        variant="tonal"
                        color="primary"
                        :to="{
                            name: 'admin.service-group-detail',
                            params: { id: item.id },
                        }"
                    >
                    <v-icon>mdi-eye</v-icon>
                        View
                    </v-btn>
                </template>
            </v-data-table-server>
        </v-card>
    </v-container>
</template>

<script setup lang="ts">
import { computed, onMounted, ref, watch } from "vue";
import { getServiceGroups } from "../../services/service-groups.api";

type ServiceGroupRow = {
    id: number;
    name: string;
    meta: { icon_md?: string; color?: string } | null;
    slug: string;
    category: {
        name: string;
        color?: string | null;
        icon?: string | null;
    };
    service_items_count: number;
    attached_questions_count: number;
    updated_at: string | null;
};

const headers = [
    { title: "ID", key: "id" },
    { title: "Name", key: "name" },
    // { title: "Slug", key: "slug" },
    { title: "Category", key: "category" },
    { title: "Services", key: "service_items_count" },
    { title: "Questions", key: "attached_questions_count" },
    { title: "Updated", key: "updated_at" },
    { title: "Actions", key: "actions", sortable: false },
];

const search = ref("");
const selectedCategory = ref("All");
const isLoading = ref(false);
const errorMessage = ref("");
const items = ref<ServiceGroupRow[]>([]);
const page = ref(1);
const itemsPerPage = ref(15);
const totalItems = ref(0);
const hasLoadedOnce = ref(false);

const categoryOptions = computed(() => {
    const names = new Set<string>();
    items.value.forEach((item) => {
        const name = item.category?.name;
        if (name) {
            names.add(name);
        }
    });

    return ["All", ...Array.from(names).sort((a, b) => a.localeCompare(b))];
});

const load = async () => {
    if (isLoading.value) return;

    isLoading.value = true;
    errorMessage.value = "";

    try {
        const response = await getServiceGroups<{
            data: ServiceGroupRow[];
            meta: { total: number; current_page: number; per_page: number };
        }>({
            page: page.value,
            per_page: itemsPerPage.value,
            search: search.value,
            category:
                selectedCategory.value === "All"
                    ? undefined
                    : selectedCategory.value,
        });

        items.value = response.data;
        totalItems.value = response.meta.total;
        page.value = response.meta.current_page;
        itemsPerPage.value = response.meta.per_page;
    } catch (error) {
        errorMessage.value =
            error instanceof Error
                ? error.message
                : "Failed to load service groups.";
    } finally {
        isLoading.value = false;
        hasLoadedOnce.value = true;
    }
};

let searchDebounce: ReturnType<typeof setTimeout> | null = null;
const queueReload = () => {
    if (searchDebounce) {
        clearTimeout(searchDebounce);
    }

    searchDebounce = setTimeout(() => {
        page.value = 1;
        load();
    }, 250);
};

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

watch(search, queueReload);
watch(selectedCategory, queueReload);

onMounted(load);
</script>
