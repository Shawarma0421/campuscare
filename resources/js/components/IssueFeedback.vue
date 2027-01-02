<script setup>
import { onMounted, ref } from 'vue';
import api from '../lib/api';

const props = defineProps({
    issue: { type: Object, required: true },
});

const feedback = ref(null);
const loaded = ref(false);
const rating = ref(0);
const hover = ref(0);
const comment = ref('');
const submitting = ref(false);
const error = ref('');

onMounted(async () => {
    try {
        feedback.value = (await api.get(`/issues/${props.issue.id}/feedback`)).data.data;
    } catch {
        feedback.value = null; // no rating yet, or this user isn't allowed to see it
    } finally {
        loaded.value = true;
    }
});

async function submit() {
    error.value = '';
    if (!rating.value) {
        error.value = 'Choose a rating from 1 to 5 stars.';
        return;
    }
    submitting.value = true;
    try {
        const { data } = await api.post(`/issues/${props.issue.id}/feedback`, {
            rating: rating.value,
            comment: comment.value || null,
        });
        feedback.value = data.data;
    } catch (e) {
        error.value = e.response?.data?.message || 'Could not save your rating.';
    } finally {
        submitting.value = false;
    }
}
</script>

<template>
    <section v-if="loaded && (feedback || issue.can_rate)" class="card space-y-3">
        <h2 class="font-semibold">Feedback</h2>

        <div v-if="feedback">
            <p class="text-2xl text-amber" :aria-label="`Rated ${feedback.rating} out of 5`">
                <span v-for="n in 5" :key="n" :class="n <= feedback.rating ? 'text-amber' : 'text-line'">★</span>
            </p>
            <p v-if="feedback.comment" class="mt-2 whitespace-pre-line text-sm">{{ feedback.comment }}</p>
        </div>

        <form v-else class="space-y-3" @submit.prevent="submit">
            <fieldset>
                <legend class="text-sm text-muted">How happy are you with how this was handled?</legend>
                <div class="mt-1 flex gap-1" @mouseleave="hover = 0">
                    <button
                        v-for="n in 5"
                        :key="n"
                        type="button"
                        class="text-3xl leading-none"
                        :class="n <= (hover || rating) ? 'text-amber' : 'text-line'"
                        :aria-label="`${n} star${n > 1 ? 's' : ''}`"
                        :aria-pressed="rating === n"
                        @mouseenter="hover = n"
                        @click="rating = n"
                    >
                        ★
                    </button>
                </div>
            </fieldset>
            <label class="label">
                Comment (optional)
                <textarea v-model="comment" rows="2" maxlength="500" class="input"></textarea>
            </label>
            <p v-if="error" role="alert" class="field-error">{{ error }}</p>
            <button type="submit" class="btn-primary w-full" :disabled="submitting">{{ submitting ? 'Saving…' : 'Submit rating' }}</button>
        </form>
    </section>
</template>