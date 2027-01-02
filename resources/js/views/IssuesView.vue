<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue';
import StatusBadge from '../components/StatusBadge.vue';
import api from '../lib/api';
import { PRIORITY_CLASSES, STATUS_LABELS, formatDate } from '../lib/format';
import { useAuthStore } from '../stores/auth';

const auth = useAuthStore();

const issues = ref([]);
const meta = ref(null);
const categories = ref([]);
const loading = ref(true);
const error = ref('');

const filters = reactive({
    search: '',
    status: '',
    priority: '',
    category_id: '',
    scope: 'all',
    page: 1,
});

// Tabs above the list. Staff also get "Assigned to me".
const scopes = computed(() => {
    const list = [
        { value: 'all', label: 'All issues' },
        { value: 'mine', label: 'Reported by me' },
    ];
    if (auth.role === 'staff') {
        list.push({ value: 'assigned', label: 'Assigned to me' });
    }
    return list;
});

async function load() {
    loading.value = true;
    error.value = '';

    // Only send filters that have a value
    const params = { page: filters.page, per_page: 10 };
    for (const key of ['search', 'status', 'priority', 'category_id']) {
        if (filters[key]) params[key] = filters[key];
    }
    if (filters.scope === 'mine') params.mine = 1;
    if (filters.scope === 'assigned') params.assigned_to_me = 1;

    try {
        const { data } = await api.get('/issues', { params });
        issues.value = data.data;
        meta.value = data.meta;
    } catch {
        error.value = 'Could not load issues. Please try again.';
    } finally {
        loading.value = false;
    }
}

// Search waits until the user stops typing for 300 ms
let searchTimer;
watch(
    () => filters.search,
    () => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => {
            filters.page = 1;
            load();
        }, 300);
    },
);

// Any other filter change reloads from page 1
watch(
    () => [filters.status, filters.priority, filters.category_id, filters.scope],
    () => {
        filters.page = 1;
        load();
    },
);

function goToPage(page) {
    filters.page = page;
    load();
}

function clearFilters() {
    Object.assign(filters, { search: '', status: '', priority: '', category_id: '' });
}

const hasFilters = computed(() => filters.search || filters.status || filters.priority || filters.category_id);

onMounted(async () => {
    load();
    try {
        categories.value = (await api.get('/categories')).data.data;
    } catch {
        categories.value = [];
    }
});
</script>

<template>
    <div class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold">Issues</h1>
                <p class="mt-1 text-sm text-muted">Browse, search and track campus issues.</p>
            </div>
            <RouterLink to="/issues/new" class="btn-primary">Report an issue</RouterLink>
        </div>

        <!-- Tabs -->
        <div class="flex gap-1 border-b border-line" role="tablist">
            <button
                v-for="scope in scopes"
                :key="scope.value"
                type="button"
                role="tab"
                :aria-selected="filters.scope === scope.value"
                class="-mb-px border-b-2 px-3 py-2 text-sm font-medium"
                :class="filters.scope === scope.value ? 'border-teal text-teal' : 'border-transparent text-muted hover:text-ink'"
                @click="filters.scope = scope.value"
            >
                {{ scope.label }}
            </button>
        </div>

        <!-- Filters -->
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[2fr_1fr_1fr_1fr_auto]">
            <label class="label">
                <span class="sr-only">Search</span>
                <input v-model="filters.search" type="search" placeholder="Search title or description…" class="input mt-0" />
            </label>
            <label class="label">
                <span class="sr-only">Status</span>
                <select v-model="filters.status" class="input mt-0">
                    <option value="">All statuses</option>
                    <option v-for="(label, value) in STATUS_LABELS" :key="value" :value="value">{{ label }}</option>
                </select>
            </label>
            <label class="label">
                <span class="sr-only">Priority</span>
                <select v-model="filters.priority" class="input mt-0">
                    <option value="">All priorities</option>
                    <option value="high">High</option>
                    <option value="medium">Medium</option>
                    <option value="low">Low</option>
                </select>
            </label>
            <label class="label">
                <span class="sr-only">Category</span>
                <select v-model="filters.category_id" class="input mt-0">
                    <option value="">All categories</option>
                    <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
                </select>
            </label>
            <button v-if="hasFilters" type="button" class="btn-secondary" @click="clearFilters">Clear</button>
        </div>

        <!-- States -->
        <p v-if="error" role="alert" class="rounded-lg bg-red-50 px-3 py-2 text-sm text-brand-red">{{ error }}</p>
        <p v-else-if="loading" class="text-sm text-muted">Loading issues…</p>
        <div v-else-if="issues.length === 0" class="card text-center">
            <p class="font-medium">No issues found</p>
            <p class="mt-1 text-sm text-muted">Try different filters, or report a new issue.</p>
        </div>

        <!-- List -->
        <ul v-else class="space-y-2">
            <li v-for="issue in issues" :key="issue.id">
                <RouterLink
                    :to="`/issues/${issue.id}`"
                    class="card flex flex-col gap-2 p-4 hover:border-teal sm:flex-row sm:items-center sm:justify-between"
                >
                    <div class="min-w-0">
                        <p class="truncate font-medium">
                            <span class="text-muted">#{{ issue.id }}</span> {{ issue.title }}
                        </p>
                        <p class="mt-1 text-xs text-muted">
                            {{ issue.category?.name }} · {{ issue.location.building }}
                            <template v-if="issue.location.room"> · {{ issue.location.room }}</template>
                            · Reported by {{ issue.reporter?.name }} on {{ formatDate(issue.created_at) }}
                        </p>
                    </div>
                    <div class="flex shrink-0 items-center gap-3">
                        <span class="text-xs font-semibold capitalize" :class="PRIORITY_CLASSES[issue.priority]">
                            {{ issue.priority }}
                        </span>
                        <StatusBadge :status="issue.status" />
                    </div>
                </RouterLink>
            </li>
        </ul>

        <!-- Pagination -->
        <nav v-if="!loading && meta && meta.last_page > 1" class="flex items-center justify-between" aria-label="Pagination">
            <button type="button" class="btn-secondary" :disabled="meta.current_page === 1" @click="goToPage(meta.current_page - 1)">
                Previous
            </button>
            <p class="text-sm text-muted">Page {{ meta.current_page }} of {{ meta.last_page }} · {{ meta.total }} issues</p>
            <button
                type="button"
                class="btn-secondary"
                :disabled="meta.current_page === meta.last_page"
                @click="goToPage(meta.current_page + 1)"
            >
                Next
            </button>
        </nav>
    </div>
</template>