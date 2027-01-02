import { createRouter, createWebHistory } from 'vue-router';
import { useAuthStore } from '../stores/auth';

const routes = [
    {
        path: '/',
        redirect: '/login',
    },
    {
        path: '/login',
        name: 'Login',
        component: () => import('../views/auth/AuthView.vue'),
        meta: { guestOnly: true },
    },
    {
        path: '/register',
        name: 'Register',
        component: () => import('../views/auth/AuthView.vue'),
        meta: { guestOnly: true },
    },
    {
        path: '/student',
        name: 'StudentDashboard',
        component: () => import('../views/student/StudentDashboardView.vue'),
        meta: { requiresAuth: true, role: 'student' },
    },
    {
        path: '/staff',
        name: 'StaffDashboard',
        component: () => import('../views/staff/StaffDashboardView.vue'),
        meta: { requiresAuth: true, role: 'staff' },
    },
    {
        path: '/admin',
        name: 'AdminDashboard',
        component: () => import('../views/admin/AdminDashboardView.vue'),
        meta: { requiresAuth: true, role: 'admin' },
    },
];

const router = createRouter({
    history: createWebHistory(),
    routes,
});

// Protect pages based on authentication and user role.
router.beforeEach(async (to) => {
    const auth = useAuthStore();

    if (to.meta.requiresAuth) {
        if (!auth.user) {
            await auth.fetchUser();
        }

        if (!auth.user) {
            return '/login';
        }

        if (to.meta.role && auth.user.role !== to.meta.role) {
            if (auth.user.role === 'admin') return '/admin';
            if (auth.user.role === 'staff') return '/staff';

            return '/student';
        }
    }

    if (to.meta.guestOnly && auth.user) {
        if (auth.user.role === 'admin') return '/admin';
        if (auth.user.role === 'staff') return '/staff';

        return '/student';
    }

    return true;
});

export default router;
