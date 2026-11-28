<section class="mt-6" aria-label="Board View">
    <div x-show="board.error" x-cloak class="flex flex-col items-center gap-3 rounded-2xl bg-white px-6 py-12 text-center shadow-sm ring-1 ring-red-200" role="alert">
        <p class="font-semibold text-red-700">Data tugas gagal dimuat.</p>
        <p class="text-sm text-slate-500" x-text="board.error"></p>
        <button type="button" @click="loadBoard()" class="rounded-lg bg-burgundy-600 px-4 py-2 text-sm font-semibold text-white hover:bg-burgundy-700">Coba lagi</button>
    </div>

    <div x-show="!board.error && !board.loading && board.total === 0" x-cloak class="rounded-2xl bg-white px-6 py-12 text-center text-sm text-slate-500 shadow-sm ring-1 ring-burgundy-100" x-text="emptyMessage"></div>

    <p x-show="!board.error && board.total > 0" class="mb-3 flex items-center gap-2 text-xs text-slate-500">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="size-4 shrink-0 text-slate-400"><circle cx="9" cy="6" r="1.5" /><circle cx="15" cy="6" r="1.5" /><circle cx="9" cy="12" r="1.5" /><circle cx="15" cy="12" r="1.5" /><circle cx="9" cy="18" r="1.5" /><circle cx="15" cy="18" r="1.5" /></svg>
        <span class="hidden sm:inline">Seret kartu bertanda titik ke kolom yang menyala hijau, atau gunakan tombol <strong class="font-semibold">Pindahkan</strong> pada kartu. Tekan Esc untuk membatalkan.</span>
        <span class="sm:hidden">Pilih tahap di bawah, lalu gunakan tombol <strong class="font-semibold">Pindahkan</strong> pada kartu untuk memindahkan tugas.</span>
    </p>

    <nav x-show="!board.error && board.total > 0" class="-mx-4 mb-3 flex snap-x scroll-px-4 gap-2 overflow-x-auto px-4 pb-1 sm:hidden" aria-label="Pilih tahap tugas">
        <template x-for="status in config.statuses" :key="'tab-' + status.value">
            <button
                type="button"
                @click="boardColumn = status.value"
                :aria-pressed="boardColumn === status.value"
                class="flex shrink-0 snap-start items-center gap-1.5 rounded-full px-3 py-1.5 text-xs font-semibold whitespace-nowrap ring-1 transition"
                :class="boardColumn === status.value ? 'bg-burgundy-600 text-white ring-burgundy-600' : 'bg-white text-slate-600 ring-burgundy-100'"
            >
                <span class="size-2 rounded-full" :class="statusDot(status.value)"></span>
                <span x-text="status.label"></span>
                <span class="rounded-full px-1.5 text-[10px]" :class="boardColumn === status.value ? 'bg-white/20' : 'bg-slate-100'" x-text="board.counts[status.value] ?? 0"></span>
            </button>
        </template>
    </nav>

    <div
        x-show="!board.error && (board.loading || board.total > 0)"
        class="grid grid-cols-1 gap-4 pb-4 sm:grid-cols-2 lg:grid-cols-3"
        :aria-busy="board.loading"
    >
        <template x-for="status in config.statuses" :key="status.value">
            <div
                :data-board-column="status.value"
                class="relative flex min-w-0 flex-col rounded-2xl ring-1 transition duration-150"
                :class="{
                    'bg-burgundy-50/60 ring-burgundy-100': !drag.active || columnDropState(status.value) === 'origin',
                    'bg-emerald-50/70 ring-2 ring-emerald-300': columnDropState(status.value) === 'allowed' && drag.over !== status.value,
                    'bg-emerald-100 ring-4 ring-emerald-500 scale-[1.01] shadow-lg': columnDropState(status.value) === 'allowed' && drag.over === status.value,
                    'bg-slate-100/70 ring-slate-200 opacity-50': columnDropState(status.value) === 'refused' && drag.over !== status.value,
                    'bg-red-50 ring-2 ring-red-300 opacity-80': columnDropState(status.value) === 'refused' && drag.over === status.value,
                    'max-sm:hidden': boardColumn !== status.value,
                }"
            >
                <header class="flex items-center justify-between gap-2 px-4 pt-4 pb-2">
                    <h3 class="flex items-center gap-2 text-sm font-semibold text-slate-800">
                        <span class="size-2.5 rounded-full" :class="statusDot(status.value)"></span>
                        <span x-text="status.label"></span>
                    </h3>
                    <span x-show="!drag.active" class="rounded-full bg-white px-2 py-0.5 text-xs font-semibold text-slate-600 ring-1 ring-burgundy-100" x-text="board.counts[status.value] ?? 0" :aria-label="`${board.counts[status.value] ?? 0} tugas`"></span>
                    <span x-show="columnDropState(status.value) === 'origin'" x-cloak class="text-[11px] font-medium text-slate-500">Posisi saat ini</span>
                    <span x-show="columnDropState(status.value) === 'refused'" x-cloak class="flex items-center gap-1 text-[11px] font-medium text-slate-500">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-3.5"><rect x="4" y="11" width="16" height="10" rx="2" /><path d="M8 11V7a4 4 0 0 1 8 0v4" /></svg>
                        <span x-text="refusedLabel(status.value)"></span>
                    </span>
                </header>

                <ul class="flex min-h-24 flex-1 flex-col gap-2 px-3 pb-3">
                    <li
                        x-show="columnDropState(status.value) === 'allowed'"
                        x-cloak
                        class="flex items-center justify-center gap-2 rounded-xl border-2 border-dashed px-3 py-4 text-center text-sm font-semibold transition"
                        :class="drag.over === status.value ? 'border-emerald-600 bg-white text-emerald-800' : 'border-emerald-400 text-emerald-700'"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-4 shrink-0"><path d="M12 5v14M5 12l7 7 7-7" /></svg>
                        <span x-text="'Lepas di sini: ' + dropHint(status.value)"></span>
                    </li>

                    <template x-if="board.loading && board.tasks.length === 0">
                        <li class="h-24 animate-pulse rounded-xl bg-white/70"></li>
                    </template>

                    <li x-show="!board.loading && column(status.value).length === 0 && !drag.active" class="rounded-xl border border-dashed border-burgundy-200 px-3 py-6 text-center text-xs text-slate-400">Belum ada tugas di tahap ini.</li>

                    <template x-for="task in column(status.value)" :key="task.id">
                        <li
                            :id="'task-card-' + task.id"
                            class="relative"
                            :class="{
                                'opacity-40': drag.task?.id === task.id,
                                'opacity-60': movingIds[task.id],
                            }"
                        >
                            <div
                                role="button"
                                tabindex="0"
                                @pointerdown="onCardPointerDown($event, task)"
                                @click="onCardClick(task)"
                                @keydown.enter.prevent="openTask(task.id)"
                                @keydown.space.prevent="openTask(task.id)"
                                @contextmenu="(pendingDrag || drag.active) && $event.preventDefault()"
                                :aria-label="task.title"
                                :title="canDrag(task) ? 'Klik untuk detail, seret untuk memindahkan status' : 'Klik untuk melihat detail'"
                                class="block w-full rounded-xl bg-white p-3 text-left shadow-sm transition select-none [-webkit-touch-callout:none] hover:ring-burgundy-300 focus:outline-none focus:ring-2 focus:ring-burgundy-400"
                                :class="[
                                    highlightId === task.id ? 'ring-2 ring-amber-400 bg-amber-50' : 'ring-1 ring-burgundy-100',
                                    canDrag(task) ? 'cursor-grab active:cursor-grabbing' : 'cursor-pointer',
                                    drag.task?.id === task.id && 'border-2 border-dashed border-burgundy-300 shadow-none',
                                ]"
                            >
                                <div class="flex items-start gap-1.5">
                                    <svg x-show="canDrag(task)" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="mt-0.5 size-4 shrink-0 text-slate-300" aria-hidden="true"><circle cx="9" cy="6" r="1.5" /><circle cx="15" cy="6" r="1.5" /><circle cx="9" cy="12" r="1.5" /><circle cx="15" cy="12" r="1.5" /><circle cx="9" cy="18" r="1.5" /><circle cx="15" cy="18" r="1.5" /></svg>
                                    <p class="line-clamp-2 flex-1 text-sm font-semibold text-slate-900" x-text="task.title"></p>
                                    <span
                                        x-show="task.unread_comments_count"
                                        class="inline-flex shrink-0 items-center gap-0.5 rounded-full bg-burgundy-600 px-1.5 py-0.5 text-[10px] font-bold text-white"
                                        :title="task.unread_comments_count + ' komentar baru belum dibaca'"
                                        :aria-label="task.unread_comments_count + ' komentar baru belum dibaca'"
                                    >
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="size-3" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" /></svg>
                                        <span x-text="task.unread_comments_count > 99 ? '99+' : task.unread_comments_count"></span>
                                    </span>
                                    <span class="shrink-0 rounded-md px-1.5 py-0.5 text-[11px] font-semibold ring-1" :class="priorityBadge(task.priority)" x-text="task.priority_label"></span>
                                </div>
                                <p class="mt-1 flex min-w-0 items-center gap-1.5 text-xs text-slate-500" :title="divisionNames(task)">
                                    <span class="truncate" x-text="task.division?.name"></span>
                                    <span x-show="collaboratorBadge(task)" class="shrink-0 rounded bg-slate-100 px-1.5 py-px text-[10px] font-medium text-slate-600" x-text="collaboratorBadge(task)"></span>
                                </p>
                                <p class="mt-2 flex items-center gap-1.5 truncate text-xs text-slate-600">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-3.5 shrink-0 text-slate-400"><circle cx="12" cy="8" r="4" /><path d="M4 21v-1a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v1" /></svg>
                                    <span class="truncate" x-text="picNames(task)"></span>
                                </p>
                                <div class="mt-2 flex flex-wrap items-center justify-between gap-2">
                                    <span class="flex items-center gap-1.5">
                                        <span class="rounded-md px-1.5 py-0.5 text-[11px] font-medium ring-1" :class="statusBadge(task.status)" x-text="task.status_label"></span>
                                        <span x-show="task.evidences_count > 0" class="flex items-center gap-0.5 text-[11px] text-slate-500" :title="task.evidences_count + ' evidence'">
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-3.5"><path d="m21.4 11.1-9.2 9.2a6 6 0 0 1-8.5-8.5l9.2-9.2a4 4 0 0 1 5.7 5.7l-9.2 9.2a2 2 0 0 1-2.8-2.8l8.5-8.5" /></svg>
                                            <span x-text="task.evidences_count"></span>
                                        </span>
                                    </span>
                                    <span
                                        x-show="task.deadline"
                                        class="flex items-center gap-1 text-xs"
                                        :class="task.is_overdue ? 'font-semibold text-red-600' : 'text-slate-500'"
                                    >
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-3.5"><rect x="3" y="4" width="18" height="18" rx="2" /><path d="M16 2v4M8 2v4M3 10h18" /></svg>
                                        <span x-text="formatDeadline(task)"></span>
                                        <span x-show="task.is_overdue">· Terlambat</span>
                                    </span>
                                </div>

                                <div x-show="canDrag(task) || movingIds[task.id]" class="mt-2 flex justify-end border-t border-burgundy-50 pt-2" data-no-drag>
                                    <span x-show="movingIds[task.id]" class="flex items-center gap-1.5 text-xs text-slate-500">
                                        <svg class="size-3.5 animate-spin" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" class="opacity-25" /><path d="M22 12a10 10 0 0 0-10-10" stroke="currentColor" stroke-width="3" /></svg>
                                        Menyimpan…
                                    </span>
                                    <button
                                        x-show="!movingIds[task.id]"
                                        type="button"
                                        @click.stop="toggleMoveMenu(task)"
                                        @keydown.enter.stop
                                        @keydown.space.stop
                                        :aria-expanded="moveMenuTaskId === task.id"
                                        aria-haspopup="menu"
                                        class="inline-flex items-center gap-1 rounded-md px-2 py-1 text-xs font-semibold text-burgundy-700 ring-1 ring-burgundy-200 hover:bg-burgundy-50 focus:outline-none focus:ring-2 focus:ring-burgundy-400"
                                    >
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-3.5"><path d="M5 12h14M13 6l6 6-6 6" /></svg>
                                        Pindahkan
                                    </button>
                                </div>
                            </div>

                            <div
                                x-show="moveMenuTaskId === task.id"
                                x-cloak
                                x-transition.origin.top.right
                                @click.outside="moveMenuTaskId = null"
                                @keydown.escape.stop="moveMenuTaskId = null"
                                class="absolute right-2 z-20 mt-1 w-60 overflow-hidden rounded-xl bg-white py-1 shadow-xl ring-1 ring-burgundy-100"
                                role="menu"
                                :aria-label="'Pindahkan ' + task.title"
                                data-no-drag
                            >
                                <p class="px-3 pt-1.5 pb-1 text-[11px] font-semibold tracking-wide text-slate-400 uppercase">Pindahkan ke</p>
                                <template x-for="option in moveOptions(task)" :key="option.status">
                                    <button
                                        type="button"
                                        role="menuitem"
                                        @click="chooseMove(task, option.status)"
                                        class="flex w-full items-center gap-2 px-3 py-2 text-left text-sm hover:bg-burgundy-50 focus:bg-burgundy-50 focus:outline-none"
                                    >
                                        <span class="size-2 shrink-0 rounded-full" :class="statusDot(option.status)"></span>
                                        <span class="flex-1">
                                            <span class="block font-medium text-slate-800" x-text="option.label"></span>
                                            <span class="block text-xs text-slate-500" x-text="'→ ' + option.target"></span>
                                            <span x-show="option.hint" class="block text-xs font-medium text-amber-700" x-text="option.hint"></span>
                                        </span>
                                    </button>
                                </template>
                            </div>
                        </li>
                    </template>
                </ul>
            </div>
        </template>
    </div>

    {{-- The card that follows the pointer while dragging --}}
    <div
        x-show="drag.active"
        x-cloak
        class="pointer-events-none fixed top-0 left-0 z-[70]"
        :style="`width: ${drag.width}px; transform: translate(${drag.x - drag.offsetX}px, ${drag.y - drag.offsetY}px) rotate(2deg);`"
        aria-hidden="true"
    >
        <div
            class="rounded-xl bg-white p-3 shadow-2xl ring-2"
            :class="!drag.over || drag.over === drag.task?.status ? 'ring-burgundy-300' : (isDropAllowed(drag.over) ? 'ring-emerald-500' : 'ring-red-400')"
        >
            <p class="line-clamp-2 text-sm font-semibold text-slate-900" x-text="drag.task?.title"></p>
            <p class="mt-2 text-xs font-semibold"
               :class="!drag.over || drag.over === drag.task?.status ? 'text-slate-500' : (isDropAllowed(drag.over) ? 'text-emerald-700' : 'text-red-600')"
               x-text="!drag.over || drag.over === drag.task?.status
                   ? (drag.task?.status_label + ' · geser ke kolom hijau')
                   : (isDropAllowed(drag.over) ? '→ ' + statusLabel(drag.over) : refusedLabel(drag.over) + ' · ' + statusLabel(drag.over))"></p>
        </div>
    </div>
</section>
