<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import api from '../lib/api';

const router = useRouter();

const MAX_PHOTOS = 3;
const MAX_SIZE_MB = 5;
const ALLOWED_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

const form = reactive({
    title: '',
    description: '',
    category_id: '',
    priority: '',
    location_building: '',
    location_floor: '',
    location_room: '',
});

const photos = ref([]); // [{ file, url }]
const categories = ref([]);
const errors = ref({});
const message = ref('');
const photoError = ref('');
const submitting = ref(false);

onMounted(async () => {
    try {
        categories.value = (await api.get('/categories')).data.data;
    } catch {
        message.value = 'Could not load categories. Please refresh the page.';
    }
});

// Shows which priority will be used if the user doesn't choose one
const selectedCategory = computed(() => categories.value.find((c) => c.id === Number(form.category_id)));

// Errors for photos come back as "photos", "photos.0", "photos.1"...
const serverPhotoErrors = computed(() =>
    Object.entries(errors.value)
        .filter(([key]) => key.startsWith('photos'))
        .flatMap(([, messages]) => messages),
);

function addPhotos(event) {
    photoError.value = '';
    for (const file of event.target.files) {
        if (photos.value.length >= MAX_PHOTOS) {
            photoError.value = `You can attach up to ${MAX_PHOTOS} photos.`;
            break;
        }
        if (!ALLOWED_TYPES.includes(file.type)) {
            photoError.value = `${file.name} is not a JPG, PNG or WebP image.`;
            continue;
        }
        if (file.size > MAX_SIZE_MB * 1024 * 1024) {
            photoError.value = `${file.name} is larger than ${MAX_SIZE_MB} MB.`;
            continue;
        }
        photos.value.push({ file, url: URL.createObjectURL(file) });
    }
    event.target.value = ''; // lets the same file be picked again after removing it
}

function removePhoto(index) {
    URL.revokeObjectURL(photos.value[index].url);
    photos.value.splice(index, 1);
}

onBeforeUnmount(() => photos.value.forEach((p) => URL.revokeObjectURL(p.url)));

async function submit() {
    errors.value = {};
    message.value = '';
    submitting.value = true;

    // Files need multipart/form-data, so build a FormData instead of sending JSON
    const data = new FormData();
    for (const [key, value] of Object.entries(form)) {
        if (value !== '') data.append(key, value);
    }
    photos.value.forEach((p) => data.append('photos[]', p.file));

    try {
        const response = await api.post('/issues', data);
        router.push(`/issues/${response.data.data.id}`);
    } catch (e) {
        errors.value = e.response?.data?.errors || {};
        message.value = e.response?.data?.message || 'Could not submit the issue. Please try again.';
    } finally {
        submitting.value = false;
    }
}
</script>

<template>
    <div class="mx-auto max-w-2xl space-y-5">
        <div>
            <RouterLink to="/issues" class="text-sm text-teal hover:underline">← Back to issues</RouterLink>
            <h1 class="mt-2 text-2xl font-semibold">Report an issue</h1>
            <p class="mt-1 text-sm text-muted">Tell us what's wrong and where. Photos help staff fix it faster.</p>
        </div>

        <form class="card space-y-4" novalidate @submit.prevent="submit">
            <p v-if="message" role="alert" class="rounded-lg bg-red-50 px-3 py-2 text-sm text-brand-red">{{ message }}</p>

            <label class="label">
                Title
                <input v-model="form.title" type="text" maxlength="255" placeholder="e.g. Wi-Fi keeps disconnecting" class="input" />
                <span v-if="errors.title" class="field-error">{{ errors.title[0] }}</span>
            </label>

            <label class="label">
                Description
                <textarea
                    v-model="form.description"
                    rows="4"
                    maxlength="5000"
                    placeholder="What happened, when did it start, and how does it affect you?"
                    class="input"
                ></textarea>
                <span v-if="errors.description" class="field-error">{{ errors.description[0] }}</span>
            </label>

            <div class="grid gap-4 sm:grid-cols-2">
                <label class="label">
                    Category
                    <select v-model="form.category_id" class="input">
                        <option value="" disabled>Choose a category</option>
                        <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
                    </select>
                    <span v-if="errors.category_id" class="field-error">{{ errors.category_id[0] }}</span>
                </label>

                <label class="label">
                    Priority (optional)
                    <select v-model="form.priority" class="input">
                        <option value="">Use category default</option>
                        <option value="high">High</option>
                        <option value="medium">Medium</option>
                        <option value="low">Low</option>
                    </select>
                    <span v-if="!form.priority && selectedCategory" class="mt-1 block text-xs text-muted">
                        Default for {{ selectedCategory.name }}: <span class="capitalize">{{ selectedCategory.default_priority }}</span>
                    </span>
                    <span v-if="errors.priority" class="field-error">{{ errors.priority[0] }}</span>
                </label>
            </div>

            <fieldset class="space-y-3">
                <legend class="label">Location</legend>
                <div class="grid gap-4 sm:grid-cols-3">
                    <label class="label font-normal text-muted">
                        Building
                        <input v-model="form.location_building" type="text" placeholder="e.g. Block A" class="input" />
                        <span v-if="errors.location_building" class="field-error">{{ errors.location_building[0] }}</span>
                    </label>
                    <label class="label font-normal text-muted">
                        Floor (optional)
                        <input v-model="form.location_floor" type="text" placeholder="e.g. 2" class="input" />
                        <span v-if="errors.location_floor" class="field-error">{{ errors.location_floor[0] }}</span>
                    </label>
                    <label class="label font-normal text-muted">
                        Room / area (optional)
                        <input v-model="form.location_room" type="text" placeholder="e.g. Lab 3" class="input" />
                        <span v-if="errors.location_room" class="field-error">{{ errors.location_room[0] }}</span>
                    </label>
                </div>
            </fieldset>

            <div class="space-y-2">
                <p class="label">Photos (optional)</p>
                <p class="text-xs text-muted">Up to {{ MAX_PHOTOS }} photos · JPG, PNG or WebP · max {{ MAX_SIZE_MB }} MB each</p>

                <ul v-if="photos.length" class="grid grid-cols-3 gap-3">
                    <li v-for="(photo, index) in photos" :key="photo.url" class="relative">
                        <img :src="photo.url" :alt="`Photo ${index + 1}: ${photo.file.name}`" class="aspect-square w-full rounded-lg object-cover" />
                        <button
                            type="button"
                            class="absolute right-1 top-1 rounded-md bg-white/90 px-2 py-0.5 text-xs font-medium text-brand-red shadow"
                            @click="removePhoto(index)"
                        >
                            Remove
                        </button>
                    </li>
                </ul>

                <label v-if="photos.length < MAX_PHOTOS" class="btn-secondary cursor-pointer">
                    Add photos
                    <input type="file" accept="image/jpeg,image/png,image/webp" multiple class="sr-only" @change="addPhotos" />
                </label>

                <p v-if="photoError" class="field-error">{{ photoError }}</p>
                <p v-for="err in serverPhotoErrors" :key="err" class="field-error">{{ err }}</p>
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <RouterLink to="/issues" class="btn-secondary">Cancel</RouterLink>
                <button type="submit" class="btn-primary" :disabled="submitting">
                    {{ submitting ? 'Submitting…' : 'Submit issue' }}
                </button>
            </div>
        </form>
    </div>
</template>