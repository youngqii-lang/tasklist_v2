import Alpine from 'alpinejs';
import { http } from '../http';
import { STATUS_LABELS } from './contract';
import { newRequestId } from './request-id';

const AVATAR_COLORS = ['bg-rose-500', 'bg-amber-500', 'bg-emerald-600', 'bg-sky-600', 'bg-violet-600', 'bg-teal-600', 'bg-fuchsia-600', 'bg-orange-600'];
const NAME_COLORS = ['text-rose-600', 'text-amber-600', 'text-emerald-700', 'text-sky-700', 'text-violet-700', 'text-teal-700', 'text-fuchsia-700', 'text-orange-700'];
const timeFormatter = new Intl.DateTimeFormat('id-ID', { hour: '2-digit', minute: '2-digit' });
const dayFormatter = new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
const longDayFormatter = new Intl.DateTimeFormat('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });

const dayKey = (date) => `${date.getFullYear()}-${date.getMonth()}-${date.getDate()}`;

/** Initials of a name, at most two letters. */
export function initials(name) {
    return (name ?? '?').split(/\s+/).filter(Boolean).slice(0, 2).map((part) => part[0].toUpperCase()).join('') || '?';
}

/** The same colour for an account every time, so two people with the same name still look different. */
export function avatarColor(id) {
    return AVATAR_COLORS[Math.abs(Number(id) || 0) % AVATAR_COLORS.length];
}

/** The text colour that matches the account's avatar. */
export function nameColor(id) {
    return NAME_COLORS[Math.abs(Number(id) || 0) % NAME_COLORS.length];
}

/**
 * The Chat page: one conversation per task discussion the account may read, like WhatsApp Web. The list and the open
 * conversation are refreshed every few seconds; opening a conversation marks it as read.
 */
export default (config) => ({
    config,
    conversations: [],
    listLoading: true,
    listError: null,
    search: '',
    active: null,
    messages: [],
    messagesLoading: false,
    messagesError: null,
    draft: '',
    replyTo: null,
    sending: false,
    sendError: null,
    pending: null,
    timer: null,
    initials,
    avatarColor,
    nameColor,

    init() {
        const taskId = Number(new URLSearchParams(window.location.search).get('task'));

        this.loadList().then(() => {
            if (taskId) this.open(taskId);
        });

        this.timer = setInterval(() => this.poll(), (this.config.poll_seconds ?? 10) * 1000);
    },

    destroy() {
        clearInterval(this.timer);
    },

    get totalUnread() {
        return this.conversations.reduce((sum, conversation) => sum + conversation.unread_count, 0);
    },

    /** Messages grouped by day, each group with its label, for the date separators. */
    get days() {
        const today = dayKey(new Date());
        const yesterday = dayKey(new Date(Date.now() - 86400000));
        const groups = [];

        this.messages.forEach((message) => {
            const date = new Date(message.created_at);
            const key = dayKey(date);
            let group = groups[groups.length - 1];

            if (!group || group.key !== key) {
                const label = key === today ? 'Hari ini' : (key === yesterday ? 'Kemarin' : longDayFormatter.format(date));
                group = { key, label, messages: [] };
                groups.push(group);
            }

            group.messages.push(message);
        });

        return groups;
    },

    async loadList({ silent = false } = {}) {
        if (!silent) this.listLoading = true;

        try {
            const { data } = await http(this.config.urls.chats, { query: { search: this.search.trim() } });
            this.conversations = data;
            this.listError = null;

            if (this.active) {
                const current = data.find((conversation) => conversation.task.id === this.active.task.id);
                if (current) this.active = { ...this.active, can_comment: current.can_comment, task: current.task };
            }
        } catch (error) {
            this.listError = error.message;
        } finally {
            this.listLoading = false;
        }
    },

    /** Open a task's conversation; a task without messages yet is looked up so it can still be started. */
    async open(taskId) {
        const conversation = this.conversations.find((item) => item.task.id === taskId);

        this.replyTo = null;
        this.draft = '';
        this.sendError = null;
        this.pending = null;
        this.messages = [];

        if (conversation) {
            this.active = { task: conversation.task, can_comment: conversation.can_comment };
        } else {
            try {
                const { data } = await http(`${this.config.urls.tasks}/${taskId}`);

                if (!data.can_view_comments) {
                    Alpine.store('toast').error('Anda tidak termasuk dalam percakapan tugas ini.');

                    return;
                }

                this.active = {
                    task: { id: data.id, title: data.title, status: data.status, status_label: STATUS_LABELS[data.status] ?? data.status, division: data.division?.name },
                    can_comment: data.can_comment,
                };
            } catch (error) {
                Alpine.store('toast').error(error.message);

                return;
            }
        }

        window.history.replaceState({}, '', `?task=${taskId}`);
        await this.loadMessages();
        this.$nextTick(() => this.$refs.composer?.focus());
    },

    close() {
        this.active = null;
        this.messages = [];
        window.history.replaceState({}, '', window.location.pathname);
    },

    async loadMessages({ silent = false } = {}) {
        if (!this.active) return;

        const taskId = this.active.task.id;
        const wasAtBottom = this.isAtBottom();
        const lastId = this.messages[this.messages.length - 1]?.id;

        if (!silent) this.messagesLoading = true;

        try {
            const { data } = await http(`${this.config.urls.tasks}/${taskId}/comments`);

            if (this.active?.task.id !== taskId) return;

            this.messages = data;
            this.messagesError = null;

            const newest = data[data.length - 1]?.id;

            if (!silent || newest !== lastId) {
                if (!silent || wasAtBottom) this.$nextTick(() => this.scrollToBottom());
                this.markRead(taskId);
            }
        } catch (error) {
            if (!silent) this.messagesError = error.message;
        } finally {
            this.messagesLoading = false;
        }
    },

    async markRead(taskId) {
        if (document.visibilityState !== 'visible') return;

        try {
            await http(`${this.config.urls.tasks}/${taskId}/comments/read`, { method: 'POST' });
            const conversation = this.conversations.find((item) => item.task.id === taskId);
            if (conversation) conversation.unread_count = 0;
            window.dispatchEvent(new CustomEvent('chat-read', { detail: { taskId } }));
        } catch {
            // Reading again on the next refresh is enough.
        }
    },

    poll() {
        if (document.visibilityState !== 'visible') return;

        this.loadList({ silent: true });
        this.loadMessages({ silent: true });
    },

    /** Enter sends, Shift+Enter starts a new line. */
    onComposerKeydown(event) {
        if (event.key === 'Enter' && !event.shiftKey) {
            event.preventDefault();
            this.send();
        }
    },

    async send() {
        const content = this.draft.trim();

        if (!content || this.sending || !this.active?.can_comment) return;

        const parentId = this.replyTo?.id ?? null;

        // A retry of the same text and reply keeps its id, so a lost answer never posts it twice.
        if (!this.pending || this.pending.content !== content || this.pending.parentId !== parentId) {
            this.pending = { content, parentId, requestId: newRequestId() };
        }

        this.sending = true;
        this.sendError = null;

        try {
            await http(`${this.config.urls.tasks}/${this.active.task.id}/comments`, {
                method: 'POST',
                body: { content, parent_comment_id: parentId, client_request_id: this.pending.requestId },
            });

            this.draft = '';
            this.replyTo = null;
            this.pending = null;
            await this.loadMessages({ silent: true });
            this.$nextTick(() => this.scrollToBottom());
            this.loadList({ silent: true });
        } catch (error) {
            this.sendError = error.errors?.content?.[0] ?? error.message;
            Alpine.store('toast').failure(error);
        } finally {
            this.sending = false;
        }
    },

    reply(message) {
        this.replyTo = message;
        this.$nextTick(() => this.$refs.composer?.focus());
    },

    /** The text of the message a reply answers, when it is loaded. */
    quoted(message) {
        return this.messages.find((item) => item.id === message.reply_to?.id)?.content ?? '';
    },

    isMine(message) {
        return message.author?.id === this.config.user.id;
    },

    /** The author's name is shown above the first of their consecutive messages from someone else. */
    showsAuthor(group, index) {
        const message = group.messages[index];

        return !this.isMine(message) && group.messages[index - 1]?.author?.id !== message.author?.id;
    },

    isAtBottom() {
        const pane = this.$refs.messages;

        return !pane || pane.scrollHeight - pane.scrollTop - pane.clientHeight < 80;
    },

    scrollToBottom() {
        const pane = this.$refs.messages;
        if (pane) pane.scrollTop = pane.scrollHeight;
    },

    time(value) {
        return value ? timeFormatter.format(new Date(value)) : '';
    },

    /** Like WhatsApp: the time for today, "Kemarin", or the date. */
    listTime(value) {
        if (!value) return '';

        const date = new Date(value);
        const key = dayKey(date);

        if (key === dayKey(new Date())) return timeFormatter.format(date);
        if (key === dayKey(new Date(Date.now() - 86400000))) return 'Kemarin';

        return dayFormatter.format(date);
    },
});

/**
 * The unread count next to the Chat menu, refreshed every few seconds and whenever a conversation is read.
 */
export function chatBadge(url, seconds = 10) {
    return {
        total: 0,
        timer: null,

        init() {
            this.load();
            this.timer = setInterval(() => document.visibilityState === 'visible' && this.load(), seconds * 1000);
            window.addEventListener('chat-read', () => this.load());
        },

        destroy() {
            clearInterval(this.timer);
        },

        async load() {
            try {
                this.total = (await http(url)).data.total;
            } catch {
                // Keep the last known count.
            }
        },
    };
}
