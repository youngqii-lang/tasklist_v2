import Alpine from 'alpinejs';
import { http } from '../http';

const emptyForm = () => ({
    title: '',
    description: '',
    start_date: '',
    start_time: '',
    end_date: '',
    end_time: '',
    division_id: '',
    is_shared: false,
    target_division_ids: [],
});

const nullable = (value) => (value === '' || value === undefined ? null : value);

/**
 * Create and edit panel for a calendar agenda. Options come from GET /api/calendar-events/options; the API decides
 * who may save what, the panel only offers what the options allow.
 */
export default (config) => ({
    config,
    open: false,
    event: null,
    form: emptyForm(),
    errors: {},
    generalError: null,
    saving: false,
    confirmingDelete: false,
    options: null,
    optionsLoading: false,

    get isEdit() {
        return this.event !== null;
    },

    get canShare() {
        return Boolean(this.options?.can_share);
    },

    async show({ event = null, date = null } = {}) {
        this.event = event;
        this.errors = {};
        this.generalError = null;
        this.saving = false;
        this.confirmingDelete = false;
        this.form = event ? this.fromEvent(event) : { ...emptyForm(), start_date: date ?? '' };
        this.open = true;

        await this.loadOptions();

        if (!event && this.options) {
            if (this.options.divisions.length === 1) {
                this.form.division_id = String(this.options.divisions[0].id);
                this.form.target_division_ids = [this.options.divisions[0].id];
            }
        }

        this.$nextTick(() => this.$refs.agendaTitle?.focus());
    },

    close() {
        if (!this.saving) this.open = false;
    },

    fromEvent(event) {
        return {
            title: event.title ?? '',
            description: event.description ?? '',
            start_date: event.start_date ?? '',
            start_time: event.start_time ?? '',
            end_date: event.end_date ?? '',
            end_time: event.end_time ?? '',
            division_id: event.division?.id ? String(event.division.id) : '',
            is_shared: Boolean(event.is_shared),
            target_division_ids: (event.target_divisions ?? []).map((division) => division.id).filter(Boolean),
        };
    },

    async loadOptions() {
        if (this.options) return;

        this.optionsLoading = true;

        try {
            this.options = (await http(this.config.urls.agenda_options)).data;
        } catch (error) {
            this.generalError = `Data pilihan gagal dimuat: ${error.message}`;
        } finally {
            this.optionsLoading = false;
        }
    },

    /** The organising division is a target of an internal agenda by default. */
    onDivisionChange() {
        const id = Number(this.form.division_id);

        if (id && !this.form.target_division_ids.includes(id)) {
            this.form.target_division_ids = [...this.form.target_division_ids, id];
        }
    },

    toggleTarget(id) {
        const ids = this.form.target_division_ids;
        this.form.target_division_ids = ids.includes(id) ? ids.filter((value) => value !== id) : [...ids, id];
    },

    /** Clearing the end date clears its time too. */
    onEndDateChange() {
        if (!this.form.end_date) this.form.end_time = '';
    },

    payload() {
        return {
            title: this.form.title.trim(),
            description: nullable(this.form.description),
            start_date: nullable(this.form.start_date),
            start_time: nullable(this.form.start_time),
            end_date: nullable(this.form.end_date),
            end_time: this.form.end_date ? nullable(this.form.end_time) : null,
            division_id: this.form.division_id ? Number(this.form.division_id) : null,
            is_shared: this.canShare ? this.form.is_shared : false,
            target_division_ids: this.form.is_shared && this.canShare ? [] : this.form.target_division_ids,
        };
    },

    async submit() {
        if (this.saving) return;

        this.saving = true;
        this.errors = {};
        this.generalError = null;

        try {
            const response = this.isEdit
                ? await http(`${this.config.urls.agendas}/${this.event.id}`, { method: 'PATCH', body: this.payload() })
                : await http(this.config.urls.agendas, { method: 'POST', body: this.payload() });

            Alpine.store('toast').success(response.message);
            this.$dispatch('agendas-changed');
            this.saving = false;
            this.open = false;
        } catch (error) {
            this.errors = error.errors ?? {};
            this.generalError = Object.keys(this.errors).length ? 'Periksa kembali isian yang ditandai.' : error.message;
            Alpine.store('toast').failure(error);
            this.saving = false;
        }
    },

    async remove() {
        if (this.saving || !this.isEdit) return;

        this.saving = true;

        try {
            const response = await http(`${this.config.urls.agendas}/${this.event.id}`, { method: 'DELETE' });

            Alpine.store('toast').success(response.message);
            this.$dispatch('agendas-changed');
            this.saving = false;
            this.open = false;
        } catch (error) {
            this.generalError = error.message;
            Alpine.store('toast').failure(error);
            this.saving = false;
            this.confirmingDelete = false;
        }
    },

    error(field) {
        const key = Object.keys(this.errors).find((name) => name === field || name.startsWith(`${field}.`));

        return key ? this.errors[key][0] : null;
    },
});
