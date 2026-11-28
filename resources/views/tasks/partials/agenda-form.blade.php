@php
    $fieldClass = 'mt-1 w-full rounded-lg border border-burgundy-200 bg-white px-3 py-2 text-sm text-slate-800 outline-none transition focus:border-burgundy-500 focus:ring-2 focus:ring-burgundy-200 disabled:bg-slate-50 disabled:text-slate-500';
    $labelClass = 'block text-sm font-medium text-slate-700';
@endphp

<div
    x-data="agendaForm(config)"
    @open-agenda-form.window="show($event.detail ?? {})"
    @keydown.escape.window="open && close()"
>
    <div x-show="open" x-cloak x-transition.opacity class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-sm" @click="close()"></div>

    <form
        x-show="open"
        x-cloak
        x-transition:enter="transition duration-200 ease-out"
        x-transition:enter-start="translate-x-full"
        x-transition:leave="transition duration-150 ease-in"
        x-transition:leave-end="translate-x-full"
        @submit.prevent="submit()"
        class="fixed inset-y-0 right-0 z-50 flex w-full max-w-2xl flex-col bg-white shadow-2xl"
        role="dialog"
        aria-modal="true"
        aria-labelledby="agenda-form-title"
        novalidate
    >
        <header class="flex shrink-0 items-center justify-between border-b border-burgundy-100 px-6 py-4">
            <h2 id="agenda-form-title" class="text-lg font-semibold text-burgundy-900" x-text="isEdit ? 'Edit Agenda' : 'Create Agenda'"></h2>
            <button type="button" @click="close()" class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100" aria-label="Tutup">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" class="size-5"><path d="M18 6 6 18M6 6l12 12" /></svg>
            </button>
        </header>

        <div class="min-h-0 flex-1 overflow-y-auto">
            <div x-show="optionsLoading" class="px-6 py-10 text-center text-sm text-slate-500">Memuat data formulir…</div>

            <div x-show="!optionsLoading" class="grid gap-4 px-6 py-5 sm:grid-cols-2">
                <div x-show="generalError" class="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-800 ring-1 ring-red-200 sm:col-span-2" role="alert" x-text="generalError"></div>

                <div class="sm:col-span-2">
                    <label for="agenda-title" class="{{ $labelClass }}">Judul Agenda <span class="text-red-600">*</span></label>
                    <input id="agenda-title" x-ref="agendaTitle" type="text" x-model="form.title" maxlength="150" class="{{ $fieldClass }}" :aria-invalid="!!error('title')">
                    <p x-show="error('title')" x-text="error('title')" class="mt-1 text-xs text-red-600"></p>
                </div>

                <div class="sm:col-span-2">
                    <label for="agenda-description" class="{{ $labelClass }}">Deskripsi</label>
                    <textarea id="agenda-description" x-model="form.description" rows="3" class="{{ $fieldClass }}"></textarea>
                    <p x-show="error('description')" x-text="error('description')" class="mt-1 text-xs text-red-600"></p>
                </div>

                <div>
                    <span class="{{ $labelClass }}">Mulai <span class="text-red-600">*</span></span>
                    <div class="grid grid-cols-[minmax(0,1fr)_7.5rem] gap-2">
                        <div>
                            <label for="agenda-start-date" class="sr-only">Tanggal mulai</label>
                            <input id="agenda-start-date" type="date" x-model="form.start_date" class="{{ $fieldClass }}" :aria-invalid="!!error('start_date')">
                        </div>
                        <div>
                            <label for="agenda-start-time" class="sr-only">Jam mulai</label>
                            <input id="agenda-start-time" type="time" step="60" x-model="form.start_time" class="{{ $fieldClass }}" :aria-invalid="!!error('start_time')">
                        </div>
                    </div>
                    <p x-show="error('start_date')" x-text="error('start_date')" class="mt-1 text-xs text-red-600"></p>
                    <p x-show="error('start_time')" x-text="error('start_time')" class="mt-1 text-xs text-red-600"></p>
                </div>

                <div>
                    <span class="{{ $labelClass }}">Selesai <span x-show="form.end_date" class="text-red-600">*</span></span>
                    <div class="grid grid-cols-[minmax(0,1fr)_7.5rem] gap-2">
                        <div>
                            <label for="agenda-end-date" class="sr-only">Tanggal selesai</label>
                            <input id="agenda-end-date" type="date" x-model="form.end_date" @change="onEndDateChange()" :min="form.start_date || null" class="{{ $fieldClass }}" :aria-invalid="!!error('end_date')">
                        </div>
                        <div>
                            <label for="agenda-end-time" class="sr-only">Jam selesai</label>
                            <input id="agenda-end-time" type="time" step="60" x-model="form.end_time" :disabled="!form.end_date" class="{{ $fieldClass }}" :aria-invalid="!!error('end_time')">
                        </div>
                    </div>
                    <p class="mt-1 text-xs text-slate-500">Kosongkan bila agenda selesai di hari yang sama.</p>
                    <p x-show="error('end_date')" x-text="error('end_date')" class="mt-1 text-xs text-red-600"></p>
                    <p x-show="error('end_time')" x-text="error('end_time')" class="mt-1 text-xs text-red-600"></p>
                </div>

                <div class="sm:col-span-2">
                    <label for="agenda-division" class="{{ $labelClass }}">Divisi Penyelenggara <span class="text-red-600">*</span></label>
                    <select id="agenda-division" x-model="form.division_id" @change="onDivisionChange()" class="{{ $fieldClass }}" :aria-invalid="!!error('division_id')">
                        <option value="">Pilih divisi</option>
                        <template x-for="division in options?.divisions ?? []" :key="division.id">
                            <option :value="String(division.id)" x-text="division.name" :selected="String(division.id) === form.division_id"></option>
                        </template>
                    </select>
                    <p x-show="error('division_id')" x-text="error('division_id')" class="mt-1 text-xs text-red-600"></p>
                </div>

                <fieldset class="sm:col-span-2">
                    <legend class="{{ $labelClass }}">Jenis Agenda</legend>
                    <div class="mt-1 grid gap-2 sm:grid-cols-2">
                        <label class="flex items-start gap-2 rounded-lg p-3 ring-1" :class="[!form.is_shared ? 'bg-burgundy-50 ring-burgundy-400' : 'ring-burgundy-200', 'cursor-pointer']">
                            <input type="radio" :value="false" :checked="!form.is_shared" @change="form.is_shared = false" class="mt-0.5 text-burgundy-600">
                            <span class="text-sm"><span class="font-medium">Internal</span><span class="block text-xs text-slate-500">Hanya terlihat oleh divisi tujuan.</span></span>
                        </label>
                        <label class="flex items-start gap-2 rounded-lg p-3 ring-1" :class="[form.is_shared ? 'bg-burgundy-50 ring-burgundy-400' : 'ring-burgundy-200', canShare ? 'cursor-pointer' : 'cursor-not-allowed opacity-50']">
                            <input type="radio" :value="true" :checked="form.is_shared" :disabled="!canShare" @change="form.is_shared = true" class="mt-0.5 text-burgundy-600">
                            <span class="text-sm"><span class="font-medium">Bersama</span><span class="block text-xs text-slate-500" x-text="canShare ? 'Terlihat oleh semua akun.' : 'Hanya Admin dan Manager.'"></span></span>
                        </label>
                    </div>
                    <p x-show="error('is_shared')" x-text="error('is_shared')" class="mt-1 text-xs text-red-600"></p>
                </fieldset>

                <fieldset x-show="!form.is_shared" class="sm:col-span-2">
                    <legend class="{{ $labelClass }}">Divisi Tujuan <span class="text-red-600">*</span></legend>
                    <p class="text-xs text-slate-500">Divisi yang dapat melihat agenda internal ini.</p>
                    <div class="mt-2 flex flex-wrap gap-2">
                        <template x-for="division in options?.divisions ?? []" :key="division.id">
                            <label
                                class="flex cursor-pointer items-center gap-2 rounded-full px-3 py-1.5 text-xs font-medium ring-1 transition"
                                :class="form.target_division_ids.includes(division.id) ? 'bg-burgundy-50 text-burgundy-800 ring-burgundy-300' : 'text-slate-600 ring-burgundy-200 hover:bg-burgundy-50'"
                            >
                                <input type="checkbox" :checked="form.target_division_ids.includes(division.id)" @change="toggleTarget(division.id)" class="rounded border-burgundy-300 text-burgundy-600">
                                <span x-text="division.name"></span>
                            </label>
                        </template>
                    </div>
                    <p x-show="error('target_division_ids')" x-text="error('target_division_ids')" class="mt-1 text-xs text-red-600"></p>
                </fieldset>
            </div>
        </div>

        <footer class="flex shrink-0 items-center justify-between gap-2 border-t border-burgundy-100 px-6 py-4">
            <div>
                <template x-if="isEdit && event?.can_delete">
                    <div class="flex items-center gap-2">
                        <button x-show="!confirmingDelete" type="button" @click="confirmingDelete = true" :disabled="saving" class="rounded-lg px-3 py-2 text-sm font-semibold text-red-700 ring-1 ring-red-200 hover:bg-red-50 disabled:opacity-50">Hapus</button>
                        <span x-show="confirmingDelete" class="text-xs text-slate-600">Hapus agenda ini?</span>
                        <button x-show="confirmingDelete" type="button" @click="remove()" :disabled="saving" class="rounded-lg bg-red-600 px-3 py-2 text-sm font-semibold text-white hover:bg-red-700 disabled:opacity-50">Ya, hapus</button>
                        <button x-show="confirmingDelete" type="button" @click="confirmingDelete = false" :disabled="saving" class="rounded-lg px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">Tidak</button>
                    </div>
                </template>
            </div>
            <div class="flex gap-2">
                <button type="button" @click="close()" :disabled="saving" class="rounded-lg px-4 py-2 text-sm font-medium text-slate-700 ring-1 ring-slate-200 hover:bg-slate-50 disabled:opacity-50">Batal</button>
                <button type="submit" :disabled="saving || optionsLoading" class="inline-flex items-center gap-2 rounded-lg bg-burgundy-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-burgundy-700 disabled:cursor-not-allowed disabled:opacity-60">
                    <svg x-show="saving" class="size-4 animate-spin" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" class="opacity-25" /><path d="M22 12a10 10 0 0 0-10-10" stroke="currentColor" stroke-width="3" /></svg>
                    <span x-text="saving ? 'Menyimpan…' : (isEdit ? 'Simpan Perubahan' : 'Buat Agenda')"></span>
                </button>
            </div>
        </footer>
    </form>
</div>
