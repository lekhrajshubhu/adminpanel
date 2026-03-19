import { createRouter, createWebHistory } from "vue-router";
import { adminRoutes } from "./route-admin";
import { getAccessToken, ADMINPANEL_USER_KEY } from "../services/adminAuth";
import { useAppContextStore } from "../stores/appContext";
import NotFoundPage from "../pages/shared/NotFoundPage.vue";

export const router = createRouter({
    history: createWebHistory("/"),
    routes: [
        {
            path: "/admin-panel",
            children: adminRoutes,
            beforeEnter: (to) => {
                const token = getAccessToken();
                const isLoginRoute = to.name === "admin.login";

                if (!token && !isLoginRoute) {
                    return { name: "admin.login" };
                }

                if (token && isLoginRoute) {
                    return { name: "admin.dashboard" };
                }

                return true;
            },
        },
        {
            path: "/:pathMatch(.*)*",
            name: "not-found",
            component: NotFoundPage,
        },
    ],
});

router.beforeEach((to) => {
    const store = useAppContextStore();
    const context = to.meta.context as "admin" | undefined;

    if (context) {
        const storedUser = localStorage.getItem(ADMINPANEL_USER_KEY);
        let userData: any = { id: "", name: "Guest User", email: "" };

        if (storedUser) {
            try {
                const parsed = JSON.parse(storedUser);
                userData = {
                    id: parsed.id || "",
                    name: parsed.name || "Guest User",
                    email: parsed.email || "",
                };
            } catch (e) {}
        }

        const menu = (to.meta.menu as any[]) || [];
        store.setContext("admin", userData, menu);
    }
});
