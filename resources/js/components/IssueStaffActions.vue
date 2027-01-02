<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue';
import api from '../lib/api';
import { STATUS_LABELS } from '../lib/format';

const props = defineProps({
    issue: { type: Object, required: true },
});
const emit = defineEmits(['updated']);

const statusForm = reactive({ status: props.issue.status, note: '' });
const assignForm = reactive({
    department_id: props.issue.department?.id ?? '',
    assigned_to: props.issue.assignee?.id ?? '',
});

const departments = ref([]);
const savingStatus = ref(false);
const savingAssign = ref(false);
const statusMessage = ref('');
const statusError = ref('');
const assignMessage = ref('');
const assignError = ref('');

// Keep the dropdown in sync if the status changes elsewhere
watch(
    () => props.issue.status,
    (status) => {
        statusForm.status = status;
    },
);

// Staff in the chosen department, or all staff if no department is chosen
const staffOptions = computed(() => {
    const department = departments.value.find((d) => d.id === Number(assignForm.department_id));
    return department ? department.staff || [] : departments.value.flatMap((d) => d.staff || []);
});

// If the chosen staff member isn't in the newly chosen department, clear them
watch(
    () => assignForm.department_id,
    () => {
        if (assignForm.assigned_to && !staffOptions.value.some((s) => s.id === Number(assignForm.assigned_to))) {
            assignForm.assigned_to = '';
        }
    },
);

onMounted(async () => {
    if (!props.issue.can.assign) return;
    try {
        departments.value = (await api.get('/departments', { params: { with_staff: 1 } })).data.data;
    } catch {
        assignError.value = 'Could not load departments and staff.';
    }
});

async function saveStatus() {
    statusMessage.value = '';
    statusError.value = '';
    savingStatus.value = true;
    try {
        const { data } = await api.patch(`/issues/${props.issue.id}/status`, {
            status: statusForm.status,
            note: statusForm.note || null,
        });
        emit('updated', data.data);
        statusForm.note = '';
        statusMessage.value = 'Status updated.';
    } catch (e) {
        statusError.value = e.response?.data?.message || 'Could not update the status.';
    } finally {
        savingStatus.value = false;
    }
}

async function saveAssignment() {
    assignMessage.value = '';
    assignError.value = '';
    savingAssign.value = true;
    try {
        const { data } = await api.patch(`/issues/${props.issue.id}/assign`, {
            department_id: assignForm.department_id || null,
            assigned_to: assignForm.assigned_to || null,
        });
        emit('updated', data.data);
        assignMessage.value = 'Assignment saved.';
    } catch (e) {
        assignError.value = e.response?.data?.message || 'Could not save the assignment.';
    } finally {
        savingAssign.value = false;
    }
}
</script>

<template>
    <section class="card space-y-5">
        <h2 class="font-semibold">Manage issue</h2>

        <form v-if="issue.can.update_status" class="space-y-3" @submit.prevent="saveStatus">
            <label class="label">
                Status
                <select v-model="statusForm.status" class="input">
                    <option v-for="(label, value) in STATUS_LABELS" :key="value" :value="value">{{ label }}</option>
                </select>
            </label>
            <label class="label">
                Note (optional)
                <textarea
                    v-model="statusForm.note"
                    rows="2"
                    maxlength="1000"
                    placeholder="e.g. Technician booked for tomorrow morning"
                    class="input"
                ></textarea>
            </label>
            <p v-if="statusMessage" class="text-sm text-brand-green">{{ statusMessage }}</p>
            <p v-if="statusError" role="alert" class="field-error">{{ statusError }}</p>
            <button
                type="submit"
                class="btn-primary w-full"
                :disabled="savingStatus || (statusForm.status === issue.status && !statusForm.note)"
            >
                {{ savingStatus ? 'Saving…' : 'Update status' }}
            </button>
        </form>

        <form v-if="issue.can.assign" class="space-y-3 border-t border-line pt-5" @submit.prevent="saveAssignment">
            <label class="label">
                Department
                <select v-model="assignForm.department_id" class="input">
                    <option value="">No department</option>
                    <option v-for="d in departments" :key="d.id" :value="d.id">{{ d.name }}</option>
                </select>
            </label>
            <label class="label">
                Assign to
                <select v-model="assignForm.assigned_to" class="input">
                    <option value="">Unassigned</option>
                    <option v-for="s in staffOptions" :key="s.id" :value="s.id">{{ s.name }}</option>
                </select>
            </label>
            <p v-if="assignMessage" class="text-sm text-brand-green">{{ assignMessage }}</p>
            <p v-if="assignError" role="alert" class="field-error">{{ assignError }}</p>
            <button type="submit" class="btn-secondary w-full" :disabled="savingAssign">
                {{ savingAssign ? 'Saving…' : 'Save assignment' }}
            </button>
        </form>
    </section>
</template>