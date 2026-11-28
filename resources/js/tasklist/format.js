/**
 * Display helpers shared by the Tasklist views. Class strings are written out in full so Tailwind can find them.
 */
export const STATUS_BADGES = {
    backlog: 'bg-slate-100 text-slate-700 ring-slate-200',
    todo: 'bg-indigo-50 text-indigo-700 ring-indigo-200',
    in_progress: 'bg-amber-50 text-amber-800 ring-amber-200',
    ready_review: 'bg-violet-50 text-violet-700 ring-violet-200',
    on_review: 'bg-fuchsia-50 text-fuchsia-700 ring-fuchsia-200',
    done: 'bg-emerald-50 text-emerald-700 ring-emerald-200',
};

export const STATUS_DOTS = {
    backlog: 'bg-slate-400',
    todo: 'bg-indigo-500',
    in_progress: 'bg-amber-500',
    ready_review: 'bg-violet-500',
    on_review: 'bg-fuchsia-500',
    done: 'bg-emerald-500',
};

export const STATUS_BARS = {
    backlog: 'bg-slate-100 text-slate-800 ring-slate-300 hover:bg-slate-200',
    todo: 'bg-indigo-100 text-indigo-900 ring-indigo-300 hover:bg-indigo-200',
    in_progress: 'bg-amber-100 text-amber-900 ring-amber-300 hover:bg-amber-200',
    ready_review: 'bg-violet-100 text-violet-900 ring-violet-300 hover:bg-violet-200',
    on_review: 'bg-fuchsia-100 text-fuchsia-900 ring-fuchsia-300 hover:bg-fuchsia-200',
    done: 'bg-emerald-100 text-emerald-900 ring-emerald-300 hover:bg-emerald-200',
};

export const PRIORITY_BADGES = {
    low: 'bg-slate-100 text-slate-700 ring-slate-200',
    medium: 'bg-sky-50 text-sky-700 ring-sky-200',
    high: 'bg-orange-50 text-orange-700 ring-orange-200',
    urgent: 'bg-red-50 text-red-700 ring-red-200',
};

const dateFormatter = new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
const dateTimeFormatter = new Intl.DateTimeFormat('id-ID', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
});

/** Parse a YYYY-MM-DD string as a local date (not UTC). */
export function parseDate(value) {
    if (!value) return null;
    const [year, month, day] = value.slice(0, 10).split('-').map(Number);

    return new Date(year, month - 1, day);
}

/** Format a local date as YYYY-MM-DD. */
export function toDateString(date) {
    const pad = (number) => String(number).padStart(2, '0');

    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
}

export function addDays(date, days) {
    const copy = new Date(date);
    copy.setDate(copy.getDate() + days);

    return copy;
}

/** Monday of the week the date falls in. */
export function startOfWeek(date) {
    const copy = new Date(date.getFullYear(), date.getMonth(), date.getDate());
    const offset = (copy.getDay() + 6) % 7;

    return addDays(copy, -offset);
}

export function formatDate(value) {
    if (!value) return '—';
    const date = value.length <= 10 ? parseDate(value) : new Date(value);

    return dateFormatter.format(date);
}

export function formatDateTime(value) {
    return value ? dateTimeFormatter.format(new Date(value)) : '—';
}

/** A task's deadline as "5 Des 2026, 17.30", or only the date when it has no time. */
export function formatDeadline(task) {
    if (!task?.deadline) return '—';

    const date = formatDate(task.deadline);

    return task.deadline_time ? `${date}, ${task.deadline_time.replace(':', '.')}` : date;
}

/** When an agenda takes place: "3 Des 2026, 09.00–11.30", or with both dates when it spans several days. */
export function formatAgendaRange(event) {
    if (!event?.start_date) return '—';

    const time = (value) => (value ? value.replace(':', '.') : '');
    const start = `${formatDate(event.start_date)}${event.start_time ? `, ${time(event.start_time)}` : ''}`;

    if (!event.end_date) return start;
    if (event.end_date === event.start_date) return event.end_time ? `${start}–${time(event.end_time)}` : start;

    return `${start} – ${formatDate(event.end_date)}${event.end_time ? `, ${time(event.end_time)}` : ''}`;
}

/** The divisions a task belongs to besides its owner, as "+2 divisi"; empty when there are none. */
export function collaboratorBadge(task) {
    const count = task?.collaborating_divisions?.length ?? 0;

    return count ? `+${count} divisi` : '';
}

/** Every division a task belongs to, owner first, for titles and the detail panel. */
export function divisionNames(task) {
    return [task?.division?.name, ...(task?.collaborating_divisions ?? []).map((division) => division.name)].filter(Boolean).join(', ');
}

export function formatFileSize(bytes) {
    if (!bytes) return '';
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(0)} KB`;

    return `${(bytes / 1024 / 1024).toFixed(1)} MB`;
}

export function picNames(task) {
    return task.pics?.length ? task.pics.map((pic) => pic.fullname).join(', ') : 'Belum ada PIC';
}

/**
 * Helpers exposed on every Tasklist component so Blade templates can use them.
 */
export const formatting = {
    statusBadge: (status) => STATUS_BADGES[status] ?? STATUS_BADGES.backlog,
    statusDot: (status) => STATUS_DOTS[status] ?? STATUS_DOTS.backlog,
    statusBar: (status) => STATUS_BARS[status] ?? STATUS_BARS.backlog,
    priorityBadge: (priority) => PRIORITY_BADGES[priority] ?? PRIORITY_BADGES.medium,
    formatDate,
    formatDateTime,
    formatDeadline,
    formatAgendaRange,
    formatFileSize,
    picNames,
    collaboratorBadge,
    divisionNames,
};

/** Action labels for moving a task to a status, shared by the Board move menu and the detail panel. */
export const TRANSITION_LABELS = {
    todo: 'Siap Dikerjakan (To Do)',
    in_progress: 'Mulai Kerjakan',
    ready_review: 'Kirim untuk Review',
    on_review: 'Mulai Review',
    done: 'Selesaikan Tugas',
    backlog: 'Kembalikan ke Back Log',
};

export function transitionLabel(fromStatus, toStatus) {
    if (toStatus === 'done' && fromStatus === 'in_progress') return 'Selesaikan (tanpa QA)';
    if (toStatus === 'done' && fromStatus === 'on_review') return 'Approve (Done)';
    if (toStatus === 'backlog' && fromStatus === 'on_review') return 'Minta Revisi';
    if (toStatus === 'in_progress' && fromStatus === 'ready_review') return 'Tarik Kembali untuk Diperbaiki';

    return TRANSITION_LABELS[toStatus] ?? toStatus;
}
