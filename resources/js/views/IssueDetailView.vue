<script setup>
import { ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import IssueComments from '../components/IssueComments.vue';
import IssueFeedback from '../components/IssueFeedback.vue';
import IssueStaffActions from '../components/IssueStaffActions.vue';
import StatusBadge from '../components/StatusBadge.vue';
import api from '../lib/api';
import { PRIORITY_CLASSES, STATUS_LABELS, formatDate, formatDateTime } from '../lib/format';

const route = useRoute();

const issue = ref(null);
const loading = ref(true);
const error = ref('');
const actionError = ref('');
const followBusy = ref(false);

async function load() {
    loading.value = true;
    error.value = '';
    issue.value = null;
    try {
        issue.value = (await api.get(`/issues/${route.params.id}`)).data.data;
    } catch (e) {
        error.value = e.response?.status === 404 ? "This issue doesn't exist or has been deleted." : 'Could not load this issue. Please try again.';
    } finally {
        loading.value = false;
    }
}

// Reload when moving from one issue to another
watch(
    () => route.params.id,
    (id) => {
        if (id) load();
    },
    { immediate: true },
);

// Staff actions return the updated issue. Keep fields (like photos) that aren't in that response.
function onUpdated(updated) {
    issue.value = { ...issue.value, ...updated };
}

async function toggleFollow() {
    actionError.value = '';
    followBusy.value = true;
    try {
        if (issue.value.is_following) {
            await api.delete(`/issues/${issue.value.id}/bookmark`);
        } else {
            await api.put(`/issues/${issue.value.id}/bookmark`);
        }
        issue.value.is_following = !issue.value.is_following;
    } catch {
        actionError.value = 'Could not update follow status. Please try again.';
    } finally {
        followBusy.value = false;
    }
}
</script>

<template>
    <div class="mx-auto max-w-6xl space-y-5">
        <RouterLink to="/issues" class="text-sm text-teal hover:underline">← Back to issues</RouterLink>

        <p v-if="loading" class="text-sm text-muted">Loading issue…</p>
        <div v-else-if="error" role="alert" class="card text-brand-red">{{ error }}</div>

        <template v-else-if="issue">
            <header class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="text-sm text-muted">#{{ issue.id }} · {{ issue.category?.name }}</p>
                    <h1 class="mt-1 text-2xl font-semibold">{{ issue.title }}</h1>
                    <div class="mt-2 flex items-center gap-3">
                        <StatusBadge :status="issue.status" />
                        <span class="text-sm font-semibold capitalize" :class="PRIORITY_CLASSES[issue.priority]">
                            {{ issue.priority }} priority
                        </span>
                    </div>
                </div>
                <button type="button" class="btn-secondary" :aria-pressed="!!issue.is_following" :disabled="followBusy" @click="toggleFollow">
                    {{ issue.is_following ? 'Following ✓' : 'Follow' }}
                </button>
            </header>

            <p v-if="actionError" role="alert" class="rounded-lg bg-red-50 px-3 py-2 text-sm text-brand-red">{{ actionError }}</p>

            <div class="grid gap-5 lg:grid-cols-[2fr_1fr]">
                <div class="space-y-5">
                    <section class="card space-y-4">
                        <h2 class="font-semibold">Description</h2>
                        <p class="whitespace-pre-line text-sm">{{ issue.description }}</p>

                        <div v-if="issue.attachments?.length">
                            <h3 class="text-sm font-medium">Photos</h3>
                            <ul class="mt-2 grid grid-cols-2 gap-3 sm:grid-cols-3">
                                <li v-for="photo in issue.attachments" :key="photo.id">
                                    <a :href="photo.url" target="_blank" rel="noopener">
                                        <img :src="photo.url" :alt="photo.filename" class="aspect-square w-full rounded-lg object-cover" />
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </section>

                    <IssueComments :issue="issue" />
                </div>

                <aside class="space-y-5">
                    <section class="card">
                        <h2 class="font-semibold">Details</h2>
                        <dl class="mt-3 space-y-2 text-sm">
                            <div class="flex justify-between gap-3">
                                <dt class="text-muted">Location</dt>
                                <dd class="text-right">
                                    {{ issue.location.building }}
                                    <template v-if="issue.location.floor">, floor {{ issue.location.floor }}</template>
                                    <template v-if="issue.location.room">, {{ issue.location.room }}</template>
                                </dd>
                            </div>
                            <div class="flex justify-between gap-3">
                                <dt class="text-muted">Reported by</dt>
                                <dd>{{ issue.reporter?.name }}</dd>
                            </div>
                            <div class="flex justify-between gap-3">
                                <dt class="text-muted">Assigned to</dt>
                                <dd>{{ issue.assignee?.name || 'Unassigned' }}</dd>
                            </div>
                            <div class="flex justify-between gap-3">
                                <dt class="text-muted">Department</dt>
                                <dd>{{ issue.department?.name || '–' }}</dd>
                            </div>
                            <div class="flex justify-between gap-3">
                                <dt class="text-muted">Reported on</dt>
                                <dd>{{ formatDate(issue.created_at) }}</dd>
                            </div>
                            <div v-if="issue.resolved_at" class="flex justify-between gap-3">
                                <dt class="text-muted">Resolved on</dt>
                                <dd>{{ formatDate(issue.resolved_at) }}</dd>
                            </div>
                        </dl>
                    </section>

                    <IssueStaffActions v-if="issue.can.update_status || issue.can.assign" :issue="issue" @updated="onUpdated" />

                    <IssueFeedback v-if="['resolved', 'closed'].includes(issue.status)" :key="issue.status" :issue="issue" />

                    <section class="card">
                        <h2 class="font-semibold">Status history</h2>
                        <ol class="mt-3 space-y-4 border-l border-line pl-4">
                            <li v-for="(entry, index) in issue.history" :key="index" class="relative">
                                <span class="absolute -left-[21px] top-1.5 h-2.5 w-2.5 rounded-full bg-teal"></span>
                                <p class="text-sm font-medium">{{ STATUS_LABELS[entry.new_status] }}</p>
                                <p class="text-xs text-muted">{{ entry.changed_by?.name }} · {{ formatDateTime(entry.created_at) }}</p>
                                <p v-if="entry.note" class="mt-1 text-sm">{{ entry.note }}</p>
                            </li>
                        </ol>
                    </section>
                </aside>
            </div>
        </template>
    </div>
</template>