import { createRouter, createWebHistory } from 'vue-router';
import { useAuthStore } from '../stores/auth';

const routes = [
    { path: '/login', name: 'login', component: () => import('../views/LoginView.vue'), meta: { guest: true } },
    { path: '/register', name: 'register', component: () => import('../views/RegisterView.vue'), meta: { guest: true } },
    {
        path: '/',
        component: () => import('../layouts/AppLayout.vue'),
        meta: { auth: true },
        children: [
            { path: '', name: 'dashboard', component: () => import('../views/DashboardView.vue') },
            { path: 'issues', name: 'issues', component: () => import('../views/IssuesView.vue') },
            { path: 'issues/new', name: 'report', component: () => import('../views/ReportIssueView.vue') },
            { path: 'issues/:id', name: 'issue-detail', component: () => import('../views/IssueDetailView.vue') },
        ],
    },
    { path: '/:pathMatch(.*)*', redirect: '/' },
];

const router = createRouter({
    history: createWebHistory(),
    routes,
});

router.beforeEach(async (to) => {
    const auth = useAuthStore();
    await auth.fetchMe();

    if (to.matched.some((record) => record.meta.auth) && !auth.isLoggedIn) {
        return { name: 'login', query: { redirect: to.fullPath } };
    }
    if (to.meta.guest && auth.isLoggedIn) {
        return { name: 'dashboard' };
    }
    if (to.meta.roles && !to.meta.roles.includes(auth.role)) {
        return { name: 'dashboard' };
    }
});

export default router;