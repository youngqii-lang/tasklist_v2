@extends('layouts.dashboard', ['title' => 'Chat'])

@section('page')
    <div
        x-data="chatPage(@js($config))"
        class="mx-auto flex h-[calc(100vh-8.5rem)] max-w-7xl overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-burgundy-100 lg:h-[calc(100vh-5rem)]"
    >
        {{-- Conversation list --}}
        <aside class="w-full shrink-0 flex-col border-r border-burgundy-100 md:flex md:w-80 lg:w-96" :class="active ? 'hidden md:flex' : 'flex'">
            <header class="border-b border-burgundy-100 px-4 py-3">
                <div class="flex items-center justify-between gap-2">
                    <h1 class="text-lg font-semibold text-burgundy-900">Chat</h1>
                    <span x-show="totalUnread" x-cloak class="rounded-full bg-burgundy-600 px-2 py-0.5 text-xs font-semibold text-white" x-text="totalUnread + ' belum dibaca'"></span>
                </div>
                <p class="mt-0.5 text-xs text-slate-500">Satu percakapan untuk setiap tugas. Pesan dienkripsi dan hanya terlihat oleh akun yang terlibat.</p>
                <div class="relative mt-3">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400"><circle cx="11" cy="11" r="7" /><path d="m20 20-3.5-3.5" /></svg>
                    <label for="chat-search" class="sr-only">Cari tugas</label>
                    <input id="chat-search" type="search" x-model="search" @input.debounce.400ms="loadList()" maxlength="150" placeholder="Cari judul tugas…" class="w-full rounded-lg border border-burgundy-200 bg-slate-50 py-2 pr-3 pl-9 text-sm outline-none focus:border-burgundy-500 focus:bg-white focus:ring-2 focus:ring-burgundy-200">
                </div>
            </header>

            <div class="min-h-0 flex-1 overflow-y-auto">
                <div x-show="listLoading && !conversations.length" class="space-y-3 p-4" aria-hidden="true">
                    <div class="h-12 animate-pulse rounded-lg bg-slate-100"></div>
                    <div class="h-12 animate-pulse rounded-lg bg-slate-100"></div>
                    <div class="h-12 animate-pulse rounded-lg bg-slate-100"></div>
                </div>
                <div x-show="listError" x-cloak class="m-4 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-800 ring-1 ring-red-200" role="alert">
                    <span x-text="'Daftar chat gagal dimuat. ' + listError"></span>
                    <button type="button" @click="loadList()" class="font-semibold underline">Coba lagi</button>
                </div>
                <p x-show="!listLoading && !listError && !conversations.length" x-cloak class="px-6 py-10 text-center text-sm text-slate-500">
                    <span x-show="search">Tidak ada percakapan yang cocok.</span>
                    <span x-show="!search">Belum ada tugas yang melibatkan Anda. Tugas yang sudah Done tidak ditampilkan di sini.</span>
                </p>

                <ul>
                    <template x-for="conversation in conversations" :key="conversation.task.id">
                        <li>
                            <button
                                type="button"
                                @click="open(conversation.task.id)"
                                class="flex w-full items-center gap-3 border-b border-slate-100 px-4 py-3 text-left transition hover:bg-burgundy-50/60"
                                :class="active?.task.id === conversation.task.id && 'bg-burgundy-50'"
                            >
                                <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-burgundy-100 text-burgundy-700" aria-hidden="true">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="size-5"><path d="M9 11l3 3 8-8" /><path d="M20 12v7a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11" /></svg>
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="flex items-baseline justify-between gap-2">
                                        <span class="min-w-0 truncate text-sm font-semibold text-slate-900" x-text="conversation.task.title"></span>
                                        <span class="shrink-0 text-[11px]" :class="conversation.unread_count ? 'font-semibold text-burgundy-600' : 'text-slate-400'" x-text="listTime(conversation.last_message?.created_at)"></span>
                                    </span>
                                    <span class="mt-0.5 flex items-center justify-between gap-2">
                                        <span x-show="conversation.last_message" class="min-w-0 truncate text-xs text-slate-500">
                                            <span x-text="(conversation.last_message?.is_mine ? 'Anda' : conversation.last_message?.author) + ': '"></span><span x-text="conversation.last_message?.preview"></span>
                                        </span>
                                        <span x-show="!conversation.last_message" class="min-w-0 truncate text-xs text-slate-400 italic" x-text="[conversation.task.division, conversation.task.status_label].filter(Boolean).join(' · ') + ' · Belum ada pesan'"></span>
                                        <span x-show="conversation.unread_count" class="flex min-w-5 shrink-0 items-center justify-center rounded-full bg-burgundy-600 px-1.5 text-[11px] font-semibold text-white" x-text="conversation.unread_count"></span>
                                    </span>
                                </span>
                            </button>
                        </li>
                    </template>
                </ul>
            </div>
        </aside>

        {{-- Open conversation --}}
        <section class="min-w-0 flex-1 flex-col bg-[#f5efe9]" :class="active ? 'flex' : 'hidden md:flex'">
            <div x-show="!active" class="flex flex-1 flex-col items-center justify-center gap-3 p-8 text-center">
                <span class="flex size-16 items-center justify-center rounded-full bg-white text-burgundy-600 shadow-sm">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="size-8"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" /></svg>
                </span>
                <p class="font-semibold text-slate-800">Pilih percakapan</p>
                <p class="max-w-sm text-sm text-slate-500">Komentar di tab Komentar tugas dan pesan di sini adalah percakapan yang sama.</p>
                <p class="flex items-center gap-1.5 text-xs text-slate-400">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" class="size-3.5"><rect x="4" y="11" width="16" height="10" rx="2" /><path d="M8 11V7a4 4 0 0 1 8 0v4" /></svg>
                    Pesan dienkripsi di server.
                </p>
            </div>

            <template x-if="active">
                <div class="flex min-h-0 flex-1 flex-col">
                    <header class="flex items-center gap-3 border-b border-burgundy-100 bg-white px-4 py-3">
                        <button type="button" @click="close()" class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 md:hidden" aria-label="Kembali ke daftar chat">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" class="size-5"><path d="m15 18-6-6 6-6" /></svg>
                        </button>
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-semibold text-slate-900" x-text="active.task.title"></p>
                            <p class="truncate text-xs text-slate-500" x-text="[active.task.division, active.task.status_label].filter(Boolean).join(' · ')"></p>
                        </div>
                        <a :href="config.urls.tasklist + '?task=' + active.task.id" class="shrink-0 rounded-lg px-3 py-1.5 text-xs font-semibold text-burgundy-700 ring-1 ring-burgundy-300 hover:bg-burgundy-50">Buka Tugas</a>
                    </header>

                    <div x-ref="messages" class="min-h-0 flex-1 overflow-y-auto px-4 py-4 sm:px-8">
                        <p x-show="messagesLoading && !messages.length" class="py-6 text-center text-sm text-slate-500">Memuat pesan…</p>
                        <p x-show="messagesError" x-cloak class="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-800 ring-1 ring-red-200" role="alert" x-text="'Pesan gagal dimuat. ' + messagesError"></p>
                        <p x-show="!messagesLoading && !messagesError && !messages.length" class="mx-auto mt-6 max-w-xs rounded-lg bg-white/80 px-3 py-2 text-center text-xs text-slate-500 shadow-sm">Belum ada pesan. Mulai percakapan untuk tugas ini.</p>

                        <template x-for="group in days" :key="group.key">
                            <div class="space-y-1.5">
                                <p class="sticky top-0 z-10 mx-auto my-3 w-fit rounded-lg bg-white/90 px-3 py-1 text-[11px] font-medium text-slate-500 shadow-sm" x-text="group.label"></p>
                                <template x-for="(message, index) in group.messages" :key="message.id">
                                    <div class="group flex items-end gap-2" :class="isMine(message) ? 'justify-end' : 'justify-start'">
                                        <span
                                            x-show="!isMine(message)"
                                            class="flex size-7 shrink-0 items-center justify-center rounded-full text-[10px] font-semibold text-white"
                                            :class="[avatarColor(message.author?.id), showsAuthor(group, index) ? '' : 'invisible']"
                                            x-text="initials(message.author?.fullname)"
                                            aria-hidden="true"
                                        ></span>
                                        <div
                                            class="max-w-[85%] rounded-xl px-3 py-1.5 text-sm shadow-sm sm:max-w-[70%]"
                                            :class="isMine(message) ? 'rounded-br-sm bg-[#f3dde2] text-slate-900' : 'rounded-bl-sm bg-white text-slate-900'"
                                        >
                                            <p x-show="showsAuthor(group, index)" class="text-xs font-semibold" :class="nameColor(message.author?.id)">
                                                <span x-text="message.author?.fullname ?? 'Akun dihapus'"></span>
                                                <span class="font-normal text-slate-400" x-text="'@' + (message.author?.username ?? '-') + ' · ' + (message.author?.role?.name ?? '')"></span>
                                            </p>
                                            <div x-show="message.reply_to" class="mt-1 rounded-md border-l-4 border-burgundy-400 bg-black/5 px-2 py-1 text-xs">
                                                <p class="font-semibold text-burgundy-700" x-text="message.reply_to?.author?.fullname ?? 'Pesan'"></p>
                                                <p class="line-clamp-2 text-slate-600" x-text="quoted(message) || 'Pesan tidak tersedia'"></p>
                                            </div>
                                            <p class="mt-0.5 break-words whitespace-pre-line" x-text="message.content"></p>
                                            <div class="mt-0.5 flex items-center justify-end gap-2 text-[10px] text-slate-400">
                                                <button x-show="active.can_comment" type="button" @click="reply(message)" class="inline-flex items-center gap-0.5 font-semibold text-burgundy-600 hover:underline">
                                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="size-3" aria-hidden="true"><path d="M9 17 4 12l5-5" /><path d="M20 18v-2a4 4 0 0 0-4-4H4" /></svg>
                                                    Balas
                                                </button>
                                                <span x-text="time(message.created_at)"></span>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </template>
                    </div>

                    <footer class="border-t border-burgundy-100 bg-white px-3 py-3">
                        <template x-if="active.can_comment">
                            <div>
                                <div x-show="replyTo" class="mb-2 flex items-start justify-between gap-2 rounded-lg border-l-4 border-burgundy-400 bg-burgundy-50 px-3 py-2 text-xs">
                                    <div class="min-w-0">
                                        <p class="font-semibold text-burgundy-700" x-text="'Membalas ' + (replyTo?.author?.fullname ?? '')"></p>
                                        <p class="truncate text-slate-600" x-text="replyTo?.content"></p>
                                    </div>
                                    <button type="button" @click="replyTo = null" class="text-slate-500 hover:text-slate-800" aria-label="Batal membalas">✕</button>
                                </div>
                                <form @submit.prevent="send()" class="flex items-end gap-2">
                                    <label for="chat-composer" class="sr-only">Tulis pesan</label>
                                    <textarea
                                        id="chat-composer"
                                        x-ref="composer"
                                        x-model="draft"
                                        @keydown="onComposerKeydown($event)"
                                        rows="1"
                                        maxlength="2000"
                                        placeholder="Tulis pesan…"
                                        :placeholder="window.matchMedia('(min-width: 640px)').matches ? 'Tulis pesan… (Enter kirim, Shift+Enter baris baru)' : 'Tulis pesan…'"
                                        class="max-h-32 min-h-10 flex-1 resize-y rounded-xl border border-burgundy-200 bg-slate-50 px-3 py-2 text-sm outline-none focus:border-burgundy-500 focus:bg-white focus:ring-2 focus:ring-burgundy-200"
                                    ></textarea>
                                    <button type="submit" :disabled="sending || !draft.trim()" class="flex size-10 shrink-0 items-center justify-center rounded-full bg-burgundy-600 text-white shadow-sm hover:bg-burgundy-700 disabled:opacity-50" aria-label="Kirim pesan">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-5"><path d="m22 2-7 20-4-9-9-4z" /><path d="M22 2 11 13" /></svg>
                                    </button>
                                </form>
                                <p x-show="sendError" class="mt-1 text-xs text-red-600" x-text="sendError"></p>
                            </div>
                        </template>
                        <p x-show="!active.can_comment" class="flex items-center justify-center gap-2 py-1 text-center text-xs text-slate-500">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" class="size-4"><rect x="4" y="11" width="16" height="10" rx="2" /><path d="M8 11V7a4 4 0 0 1 8 0v4" /></svg>
                            <span x-text="active.task.status === 'done' ? 'Tugas sudah selesai, percakapan hanya dapat dibaca.' : 'Anda hanya dapat membaca percakapan ini.'"></span>
                        </p>
                    </footer>
                </div>
            </template>
        </section>
    </div>
@endsection
