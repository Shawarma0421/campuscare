// Shared labels, colours and date formatting used by several pages

export const STATUS_LABELS = {
    submitted: 'Submitted',
    acknowledged: 'Acknowledged',
    assigned: 'Assigned',
    in_progress: 'In progress',
    resolved: 'Resolved',
    closed: 'Closed',
};

export const STATUS_CLASSES = {
    submitted: 'bg-soft text-muted ring-1 ring-line',
    acknowledged: 'bg-blue-50 text-brand-blue',
    assigned: 'bg-amber-50 text-amber',
    in_progress: 'bg-amber-50 text-amber',
    resolved: 'bg-mint text-brand-green',
    closed: 'bg-line text-ink',
};

export const PRIORITY_CLASSES = {
    high: 'text-brand-red',
    medium: 'text-amber',
    low: 'text-muted',
};

export function formatDate(value) {
    if (!value) return '–';
    return new Date(value).toLocaleDateString('en-MY', { day: 'numeric', month: 'short', year: 'numeric' });
}

export function formatDateTime(value) {
    if (!value) return '–';
    return new Date(value).toLocaleString('en-MY', {
        day: 'numeric',
        month: 'short',
        hour: 'numeric',
        minute: '2-digit',
    });
}