import { type RouteRecordRaw } from "vue-router";

const AppLayout = () => import("../layouts/AppLayout.vue");
const LoginPage = () => import("../pages/admin/LoginPage.vue");
const DashboardPage = () => import("../pages/admin/DashboardPage.vue");
const TenantsPage = () => import("../pages/admin/TenantsPage.vue");
const TenantDetailPage = () => import("../pages/admin/TenantDetailPage.vue");
const SettingsPage = () => import("../pages/admin/SettingsPage.vue");
const ServiceGroupPage = () => import("../pages/admin/ServiceGroupPage.vue");
const ServiceGroupDetailPage = () => import("../pages/admin/ServiceGroupDetailPage.vue");
const ServiceCategoriesPage = () => import("../pages/admin/ServiceCategoriesPage.vue");
const ServiceCategoryDetailPage = () => import("../pages/admin/ServiceCategoryDetailPage.vue");
const ServicesPage = () => import("../pages/admin/ServicesPage.vue");
const ServiceDetailPage = () => import("../pages/admin/ServiceDetailPage.vue");
const QuestionsPage = () => import("../pages/admin/QuestionsPage.vue");
const NotFoundPage = () => import("../pages/shared/NotFoundPage.vue");

export const adminMenuGroups = [
    {
        group: "Overview",
        items: [
            { title: "Dashboard", routeName: "admin.dashboard", icon: "mdi-view-dashboard-outline" },
            { title: "Analytics", routeName: "admin.analytics", icon: "mdi-chart-line" },
            { title: "Reports", routeName: "admin.reports", icon: "mdi-file-chart-outline" },
        ],
    },
    {
        group: "Operations",
        items: [
            { title: "Service Categories", routeName: "admin.service-categories", icon: "mdi-tag-multiple-outline" },
            { title: "Service Groups", routeName: "admin.service-groups", icon: "mdi-shape-outline" },
            { title: "Services", routeName: "admin.services", icon: "mdi-briefcase-outline" },
            { title: "Questions", routeName: "admin.questions", icon: "mdi-chat-question-outline" },
        ],
    },
    {
        group: "Accounts",
        items: [
            { title: "Admins", routeName: "admin.users-admins", icon: "mdi-account-tie-outline" },
            { title: "Tenants", routeName: "admin.tenants", icon: "mdi-storefront-outline" },
            { title: "Customers", routeName: "admin.customers", icon: "mdi-account-group-outline" },
        ],
    },
    {
        group: "System",
        items: [
            { title: "Roles & Permissions", routeName: "admin.users-roles", icon: "mdi-shield-account-outline" },
            { title: "Activity Logs", routeName: "admin.users-activity-logs", icon: "mdi-history" },
            { title: "Settings", routeName: "admin.settings", icon: "mdi-cog-outline" },
            { title: "Notifications", routeName: "admin.settings-notifications", icon: "mdi-bell-outline" },
        ],
    },
];

export const adminRoutes: RouteRecordRaw[] = [
    { 
        path: "", 
        redirect: "dashboard" 
    },
    {
        path: "login",
        name: "admin.login",
        component: LoginPage,
        meta: { breadcrumb: ["Auth", "Login"] }
    },
    {
        path: "",
        component: AppLayout,
        meta: { context: "admin", menu: adminMenuGroups },
        children: [
            {
                path: "dashboard",
                name: "admin.dashboard",
                component: DashboardPage,
                meta: { breadcrumb: ["Overview", "Dashboard"] }
            },
            {
                path: "analytics",
                name: "admin.analytics",
                component: NotFoundPage,
                meta: { breadcrumb: ["Overview", "Analytics"] }
            },
            {
                path: "reports",
                name: "admin.reports",
                component: NotFoundPage,
                meta: { breadcrumb: ["Overview", "Reports"] }
            },
            {
                path: "service-groups",
                name: "admin.service-groups",
                component: ServiceGroupPage,
                meta: { breadcrumb: ["Operations", "Service Groups"] }
            },
            {
                path: "service-groups/:id",
                name: "admin.service-group-detail",
                component: ServiceGroupDetailPage,
                meta: { breadcrumb: ["Operations", "Service Groups", "Detail"] }
            },
            {
                path: "service-categories",
                name: "admin.service-categories",
                component: ServiceCategoriesPage,
                meta: { breadcrumb: ["Operations", "Service Categories"] }
            },
            {
                path: "service-categories/:id",
                name: "admin.service-category-detail",
                component: ServiceCategoryDetailPage,
                meta: { breadcrumb: ["Operations", "Service Categories", "Detail"] }
            },
            {
                path: "services",
                name: "admin.services",
                component: ServicesPage,
                meta: { breadcrumb: ["Operations", "Services"] }
            },
            {
                path: "services/:id",
                name: "admin.service-detail",
                component: ServiceDetailPage,
                meta: { breadcrumb: ["Operations", "Services", "Detail"] }
            },
            {
                path: "questions",
                name: "admin.questions",
                component: QuestionsPage,
                meta: { breadcrumb: ["Operations", "Questions"] }
            },
            {
                path: "tenants",
                name: "admin.tenants",
                component: TenantsPage,
                meta: { breadcrumb: ["Accounts", "Tenants"] }
            },
            {
                path: "tenants/:id",
                name: "admin.tenant-detail",
                component: TenantDetailPage,
                meta: { breadcrumb: ["Accounts", "Tenants", "Detail"] }
            },
            {
                path: "customers",
                name: "admin.customers",
                component: NotFoundPage,
                meta: { breadcrumb: ["Accounts", "Customers"] }
            },
            {
                path: "users/admins",
                name: "admin.users-admins",
                component: NotFoundPage,
                meta: { breadcrumb: ["Users & Access", "Admins"] }
            },
            {
                path: "users/roles",
                name: "admin.users-roles",
                component: NotFoundPage,
                meta: { breadcrumb: ["Users & Access", "Roles"] }
            },
            {
                path: "users/logs",
                name: "admin.users-activity-logs",
                component: NotFoundPage,
                meta: { breadcrumb: ["Users & Access", "Activity Logs"] }
            },
            {
                path: "settings",
                name: "admin.settings",
                component: SettingsPage,
                meta: { breadcrumb: ["System", "Settings"] }
            },
            {
                path: "settings/notifications",
                name: "admin.settings-notifications",
                component: NotFoundPage,
                meta: { breadcrumb: ["System", "Notifications"] }
            },
        ],
    },
];
