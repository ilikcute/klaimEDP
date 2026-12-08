import { createRouter, createWebHistory } from 'vue-router';
import { useAuthStore } from '../stores/auth';

import Login from '../pages/Login.vue';
import AppLayout from '../components/Layout/AppLayout.vue';

const routes = [
    {
        path: '/login',
        name: 'login',
        component: Login,
        meta: { guestOnly: true },
    },
    {
        path: '/',
        component: AppLayout,
        meta: { requiresAuth: true },
        children: [
            {
                path: '',
                name: 'dashboard',
                component: () => import('../pages/Dashboard.vue'),
            },
            {
                path: 'claims',
                name: 'claims.index',
                component: () => import('../pages/ClaimList.vue'),
            },
            {
                path: 'claims/create',
                name: 'claims.create',
                component: () => import('../pages/CreateClaim.vue'),
            },
            {
                path: 'claims/:id',
                name: 'claims.show',
                component: () => import('../pages/ClaimDetail.vue'),
            },
            {
                path: 'claims/:id/print',
                name: 'claims.print',
                component: () => import('../pages/ClaimPrint.vue'),
            },
            {
                path: 'tasks',
                name: 'tasks.index',
                component: () => import('../pages/TaskQueue.vue'),
            },
            {
                path: 'reports',
                name: 'reports.index',
                component: () => import('../pages/reports/ReportHub.vue'),
            },
            {
                path: 'reports/by-type',
                name: 'reports.by-type',
                component: () => import('../pages/reports/ReportByType.vue'),
            },
            {
                path: 'reports/historical',
                name: 'reports.historical',
                component: () => import('../pages/reports/ReportHistorical.vue'),
            },
            {
                path: 'reports/sla',
                name: 'reports.sla',
                component: () => import('../pages/reports/ReportSla.vue'),
            },
            {
                path: 'reports/bbm',
                name: 'reports.bbm',
                component: () => import('../pages/reports/ReportBbm.vue'),
            },
            {
                path: 'reports/health',
                name: 'reports.health',
                component: () => import('../pages/reports/ReportHealth.vue'),
            },
            {
                path: 'reports/approvals',
                name: 'reports.approvals',
                component: () => import('../pages/reports/ReportApprovals.vue'),
            },
            {
                path: 'reports/aging',
                name: 'reports.aging',
                component: () => import('../pages/reports/ReportAging.vue'),
            },
            {
                path: 'reports/duplicates',
                name: 'reports.duplicates',
                component: () => import('../pages/reports/ReportDuplicates.vue'),
            },
            {
                path: 'reports/analytics',
                name: 'reports.analytics',
                component: () => import('../pages/reports/ReportAnalytics.vue'),
            },
            {
                path: 'master/edp-operasional',
                name: 'master.edp-operasional',
                component: () => import('../pages/master/EdpOperasionalList.vue'),
            },
            {
                path: 'master/vehicles',
                name: 'master.vehicles',
                component: () => import('../pages/master/VehicleList.vue'),
            },
            {
                path: 'audit',
                name: 'audit.index',
                component: () => import('../pages/AuditLog.vue'),
                meta: { requiresPermission: 'page.audit' },
            },
            {
                path: 'users',
                name: 'users.index',
                component: () => import('../pages/users/UserList.vue'),
                meta: { requiresPermission: 'page.users' },
            },
            {
                path: 'users/create',
                name: 'users.create',
                component: () => import('../pages/users/UserCreate.vue'),
                meta: { requiresPermission: 'page.users' },
            },
            {
                path: 'users/:id/permissions',
                name: 'users.permissions',
                component: () => import('../pages/users/UserPermissions.vue'),
                meta: { requiresPermission: 'page.users' },
            },
            {
                path: 'users/:id/edit',
                name: 'users.edit',
                component: () => import('../pages/users/UserPermissions.vue'),
                meta: { requiresPermission: 'page.users' },
            },
            {
                path: 'users/roles',
                name: 'users.roles',
                component: () => import('../pages/users/RoleMatrix.vue'),
                meta: { requiresPermission: 'page.users' },
            },
        ],
    },
];

const router = createRouter({
    history: createWebHistory(),
    routes,
    scrollBehavior(to, from, savedPosition) {
        return savedPosition || { top: 0 };
    },
});

router.beforeEach((to, from, next) => {
    const authStore = useAuthStore();

    if (to.meta.requiresAuth && !authStore.isAuthenticated) {
        next({ name: 'login' });
    } else if (to.meta.guestOnly && authStore.isAuthenticated) {
        next({ name: 'dashboard' });
    } else if (to.meta.requiresPermission && !authStore.hasPermission(to.meta.requiresPermission)) {
        next({ name: 'dashboard' });
    } else {
        next();
    }
});

export default router;
