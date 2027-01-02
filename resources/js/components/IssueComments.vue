<script setup>
import { computed, onMounted, ref } from 'vue';
import api from '../lib/api';
import { formatDateTime } from '../lib/format';
import { useAuthStore } from '../stores/auth';

const props = defineProps({
    issue: { type: Object, required: true },
});

const auth = useAuthStore();

const comments = ref([]);
const loading = ref(true);
const loadError = ref('');
const body = ref('');
const isInternal = ref(false);
const posting = ref(false);
const formError = ref('');

const canWriteInternal = computed(() => ['staff', 'admin'].includes(auth.role));
const isAdmin = computed(() => auth.role === 'admin');
const isClosed = computed(() => props.issue.status === 'closed');

async function load() {
    loading.value = true;
    loadError.value = '';
    try {
        comments.value = (await api.get(`/issues/${props.issue.id}/comments`)).data.data;
    } catch {
        loadError.value = 'Could not load comments.';
    } finally {
        loading.value = false;
    }
}

async function post() {
    formError.value = '';
    if (!body.value.trim()) {
        formError.value = 'Write a comment first.';
        return;
    }
    posting.value = true;
    try {
        const { data } = await api.post(`/issues/${props.issue.id}/comments`, {
            body: body.value,
            is_internal: isInternal.value,
        });
        comments.value.push(data.data);
        body.value = '';
        isInternal.value = false;
    } catch (e) {
        formError.value = e.response?.data?.errors?.body?.[0] || e.response?.data?.message || 'Could not post your comment.';
    } finally {
        posting.value = false;
    }
}

async function remove(comment) {
    if (!window.confirm('Delete this comment?')) return;
    try {
        await api.delete(`/comments/${comment.id}`);
        comments.value = comments.value.filter((c) => c.id !== comment.id);
    } catch {
        formError.value = 'Could not delete the comment.';
    }
}

// Admin moderation: hidden comments disappear for everyone except admins
async function toggleHidden(comment) {
    const hidden = !comment.is_hidden;
    try {
        await api.patch(`/comments/${comment.id}/moderation`, { hidden });
        comment.is_hidden = hidden;
    } catch {
        formError.value = 'Could not update the comment.';
    }
}

onMounted(load);
</script>

<template>
    <section class="card space-y-4">
        <h2 class="font-semibold">Comments ({{ comments.length }})</h2>

        <p v-if="loading" class="text-sm text-muted">Loading comments…</p>
        <p v-else-if="loadError" role="alert" class="field-error">{{ loadError }}</p>
        <p v-else-if="comments.length === 0" class="text-sm text-muted">No comments yet.</p>

        <ul v-else class="space-y-3">
            <li
                v-for="comment in comments"
                :key="comment.id"
                class="rounded-lg border p-3"
                :class="[
                    comment.is_internal ? 'border-amber/30 bg-amber-50' : 'border-line',
                    comment.is_hidden ? 'opacity-60' : '',
                ]"
            >
                <div class="flex flex-wrap items-center gap-2 text-xs text-muted">
                    <span class="font-medium text-ink">{{ comment.user?.name }}</span>
                    <span class="capitalize">{{ comment.user?.role }}</span>
                    <span>· {{ formatDateTime(comment.created_at) }}</span>
                    <span v-if="comment.is_internal" class="rounded-full bg-amber/10 px-2 py-0.5 font-medium text-amber">Internal note</span>
                    <span v-if="comment.is_hidden" class="rounded-full bg-line px-2 py-0.5 font-medium">Hidden</span>
                </div>
                <p class="mt-2 whitespace-pre-line text-sm">{{ comment.body }}</p>
                <div v-if="isAdmin || comment.can.delete" class="mt-2 flex gap-3 text-xs">
                    <button v-if="isAdmin" type="button" class="font-medium text-muted hover:text-ink" @click="toggleHidden(comment)">
                        {{ comment.is_hidden ? 'Unhide' : 'Hide' }}
                    </button>
                    <button v-if="comment.can.delete" type="button" class="font-medium text-brand-red hover:underline" @click="remove(comment)">
                        Delete
                    </button>
                </div>
            </li>
        </ul>

        <p v-if="isClosed" class="rounded-lg bg-soft px-3 py-2 text-sm text-muted">This issue is closed, so new comments can't be added.</p>

        <form v-else class="space-y-3 border-t border-line pt-4" @submit.prevent="post">
            <label class="label">
                Add a comment
                <textarea v-model="body" rows="3" maxlength="2000" placeholder="Share an update or ask a question…" class="input"></textarea>
            </label>
            <label v-if="canWriteInternal" class="flex items-center gap-2 text-sm">
                <input v-model="isInternal" type="checkbox" class="h-4 w-4 accent-teal" />
                Internal note (only staff and admins can see it)
            </label>
            <p v-if="formError" role="alert" class="field-error">{{ formError }}</p>
            <div class="flex justify-end">
                <button type="submit" class="btn-primary" :disabled="posting">{{ posting ? 'Posting…' : 'Post comment' }}</button>
            </div>
        </form>
    </section>
</template>