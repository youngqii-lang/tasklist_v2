# API Tasks (Tasklist)

Semua endpoint **wajib login**. Header, CSRF, dan kode error umum ada di [authentication.md](authentication.md). Komentar/chat ada di [chats.md](chats.md), agenda kalender di [calendar-events.md](calendar-events.md).

## Ringkasan endpoint

| Method | Endpoint | Akses |
|---|---|---|
| `GET` | `/api/tasks/meta` | Semua akun aktif |
| `GET` | `/api/tasks` | Semua akun aktif |
| `GET` | `/api/tasks/monitoring` | Semua akun aktif |
| `GET` | `/api/tasks/schedule` | Semua akun aktif (Timeline) |
| `GET` | `/api/tasks/calendar` | Semua akun aktif (Calendar) |
| `GET` | `/api/tasks/create-options` | Yang boleh membuat tugas |
| `POST` | `/api/tasks` | Admin, Manager, Supervisor (divisinya) |
| `GET` | `/api/tasks/{id}` | Semua akun aktif |
| `GET` | `/api/tasks/{id}/preview` | Semua akun aktif |
| `PATCH` | `/api/tasks/{id}` | Pengelola tugas, atau PIC (status saja) |
| `DELETE` | `/api/tasks/{id}` | Admin, Manager, Supervisor divisinya; bukan tugas Done |
| `PATCH` | `/api/tasks/{id}/status` | PIC aktif / pengelola, sesuai alur status |
| `GET` | `/api/tasks/{id}/assignment-options` | Yang boleh mengatur PIC |
| `PATCH` | `/api/tasks/{id}/assignment` | Yang boleh mengatur PIC |
| `GET` | `/api/tasks/{id}/activities` | Semua akun aktif (histori) |
| `GET` | `/api/tasks/{id}/evidences` | Semua akun aktif |
| `POST` | `/api/tasks/{id}/evidences` | PIC aktif |
| `DELETE` | `/api/tasks/{id}/evidences/{evidenceId}` | PIC yang mengunggahnya |
| `GET` | `/api/tasks/{id}/evidences/{evidenceId}/download` | Semua akun aktif |
| `GET` | `/api/tasks/{id}/evidences/{evidenceId}/preview` | Semua akun aktif |
| `GET` | `/api/tasks/{id}/reviews` | Semua akun aktif |
| `POST` | `/api/tasks/{id}/reviews` | Reviewer (Admin, Manager, Supervisor divisinya) |

"Pengelola tugas" = Admin dan Manager (semua divisi) serta Supervisor divisi penanggung jawab tugas. Semua akun aktif **melihat** tugas semua divisi, tetapi melihat tidak berarti boleh mengubah: gunakan flag `can_*` di respons, jangan menebak dari role.

## Nilai tetap

| Status (`status`) | Label |
|---|---|
| `backlog` | Back Log |
| `todo` | To Do |
| `in_progress` | On Process |
| `ready_review` | Ready Review |
| `on_review` | On Review |
| `done` | Done |

Prioritas (`priority`): `low`, `medium` (default), `high`, `urgent`.

### Alur status

```
backlog → todo → in_progress → ready_review → on_review → done
                                                 ↘ backlog (Request Revision)
```

- **PIC aktif dan pengelola** memindahkan tugas sampai `ready_review`.
- **Reviewer** (Admin, Manager, Supervisor divisi) memindahkan `ready_review → on_review`.
- Keluar dari `on_review` **hanya lewat review**: Approve → `done`, Request Revision → `backlog`.
- Keluar dari `backlog` butuh minimal satu PIC.
- **Setiap tugas wajib QA dan evidence**: `requires_review` dan `evidence_required` selalu `true`, tidak bisa dimatikan. Dari `in_progress` tugas harus punya minimal satu evidence sebelum lanjut, dan tidak ada jalan langsung `in_progress → done`.
- Tugas `done` tidak bisa diubah, dihapus, atau dikomentari lagi.

### Versi (optimistic locking)

Setiap tugas punya `version`. Semua request yang mengubah tugas (`PATCH`, `DELETE`, status, assignment, review) **wajib** mengirim `version` yang terakhir dibaca. Jika tugas sudah diubah orang lain:

```json
// 409
{ "message": "Tugas telah diubah oleh pengguna lain. Muat ulang detail tugas sebelum menyimpan perubahan.", "current_version": 6 }
```

Muat ulang detail lalu minta user mengulang perubahannya.

### Deadline dan jam deadline

- `deadline` (tanggal `YYYY-MM-DD`) dan `deadline_time` (jam `HH:MM`, 00:00–23:59) disimpan terpisah.
- Jika `deadline` diisi, **`deadline_time` wajib diisi**. Tanpa deadline, jam diabaikan dan disimpan `null`.
- Tanggal + jam deadline baru tidak boleh sudah lewat, dan tanggal deadline tidak boleh sebelum `start_date`.
- Deadline lama (sebelum fitur jam) dianggap berakhir **23:59**.
- **Overdue** (`is_overdue: true`): tugas belum Done dan tanggal + jam deadline sudah lewat.
- **Due Today**: deadline hari ini dan jamnya belum lewat.

### Divisi penanggung jawab dan divisi kolaborator

- `division` = **divisi penanggung jawab** (wajib, memiliki dan me-review tugas).
- `collaborating_divisions` = divisi lain yang ikut terlibat. **Divisi setiap PIC otomatis menjadi kolaborator**; divisi lain bisa ditambahkan manual lewat `collaborating_division_ids`. Divisi penanggung jawab tidak pernah tercatat sebagai kolaborator.
- Filter `division` di daftar tugas juga menampilkan tugas tempat divisi itu menjadi kolaborator.

## Objek Task (daftar)

```json
{
    "id": 17,
    "title": "Desain feed Instagram JADIPCPM",
    "division": { "code_division": "CRT", "name": "Creative" },
    "collaborating_divisions": [ { "id": 3, "code_division": "SLS", "name": "Sales" } ],
    "pics": [ { "id": 12, "fullname": "Freelance Creative", "division_id": 4 } ],
    "priority": "medium",
    "status": "todo",
    "start_date": "2026-11-12",
    "deadline": "2026-11-19",
    "deadline_time": "17:00",
    "is_overdue": true,
    "requires_review": true,
    "evidence_required": true,
    "evidence_count": 0,
    "unread_comments_count": 2,
    "can_view_detail": true,
    "can_edit": true,
    "can_change_status": true,
    "can_review": false,
    "can_assign": true,
    "can_delete": true,
    "version": 3,
    "updated_at": "2026-11-28T12:00:00Z"
}
```

`unread_comments_count` = komentar dari orang lain yang belum dibaca akun ini (0 jika akun tidak boleh membaca komentar tugas itu). Hanya diisi di `GET /api/tasks`.

## Objek Task (detail)

Semua field di atas, ditambah:

| Field | Keterangan |
|---|---|
| `division.id` | ID divisi penanggung jawab |
| `description` | Deskripsi |
| `category` | `{ id, name, requires_review, evidence_required }` atau `null` |
| `platform` | `{ id, name }` atau `null` |
| `creator` | `{ id, fullname }` |
| `assignments` | Riwayat PIC: `{ id, account, assigned_by, assigned_at, unassigned_by, unassigned_at, is_active, note }` |
| `evidence` | Daftar evidence (lihat di bawah) |
| `history` | Histori (lihat `activities`) |
| `reviews`, `last_review` | Keputusan review |
| `can_comment` | Boleh menulis komentar sekarang |
| `can_view_comments` | Boleh membaca tab Komentar (lihat [chats.md](chats.md)) |
| `editable_fields` | Field yang boleh diubah akun ini lewat `PATCH` |
| `next_statuses` | `[{ "value": "in_progress", "label": "On Process" }]` |
| `created_at`, `completed_at` | ISO 8601 |

## `GET /api/tasks/meta`

Data filter halaman Tasklist: `role` (`admin`/`manager`/`staff`), `role_code`, `permissions`, `can_create`, `division`, `default_division` (Manager mulai di divisinya), `divisions`, `pics` (PIC aktif yang terlihat), `statuses`, `priorities`.

## `GET /api/tasks`

| Query | Keterangan |
|---|---|
| `scope` | `all_tasks` (default) atau `my_tasks` (akun sebagai PIC aktif) |
| `search` | Cari judul, maks 150 |
| `division` | `code_division` (termasuk divisi kolaborator) |
| `priority`, `status` | Nilai tetap di atas |
| `pic_id` | ID akun PIC aktif |
| `sort` | `title`, `division`, `pic`, `priority`, `status`, `start_date`, `deadline`, `created_at` (default), `updated_at` |
| `direction` | `asc` / `desc` (default `desc`) |
| `per_page` | 1–100. Tanpa `per_page` semua tugas dikirim (Board) |
| `page` | Halaman |
| Filter periode | Lihat di bawah |

**Filter periode** (hanya satu mode sekaligus):

| Query | Aturan |
|---|---|
| `filter_mode` | `date`, `month`, `year`, `range` |
| `date_field` | `deadline` atau `start_date` (wajib bersama `filter_mode`) |
| `date` | `YYYY-MM-DD`, untuk `date` |
| `month` + `year` | Untuk `month` (bulan 1–12) |
| `year` | Untuk `year` |
| `start_date` + `end_date` | Untuk `range` |

Tugas tanpa tanggal yang dipakai tidak masuk hasil filter periode.

**200 OK**: `data` berisi objek Task, `meta.status_counts` berisi jumlah per status (`{ "backlog": 3, ... }`). Dengan `per_page`, `meta` juga berisi data paginasi Laravel (`current_page`, `last_page`, `total`, ...).

## `GET /api/tasks/monitoring`

KPI kartu **Ringkasan Tugas**. Untuk Tasklist kirim `scope=tasklist` dan `task_scope` (`all_tasks`/`my_tasks`) bersama filter yang sama seperti `GET /api/tasks` (`search`, `division`, `priority`, `status`, `pic_id`, filter periode).

```json
{
    "data": {
        "scope": { "key": "tasklist", "label": "Seluruh divisi" },
        "as_of": "2026-11-28",
        "metrics": {
            "total_tasks": 22, "backlog": 3, "todo": 4, "on_process": 6, "ready_review": 3, "on_review": 3,
            "completed": 3, "unfinished": 19, "overdue": 15, "due_today": 0, "urgent": 4,
            "completion_rate": 13.64
        },
        "by_priority": { "low": { "total": 4, "unfinished": 3 } },
        "by_division": [ { "code_division": "CRT", "name": "Creative", "total": 6, "completed": 1, "unfinished": 5, "overdue": 3, "completion_rate": 16.67 } ],
        "period": { "basis": "deadline", "label": "Deadline", "from": null, "to": null, "active": false }
    }
}
```

| Kartu | Arti |
|---|---|
| Total Tugas (`total_tasks`) | Semua tugas sesuai filter |
| Selesai (`completed`) | Status Done |
| Belum Selesai (`unfinished`) | Belum Done |
| Terlambat (`overdue`) | Tanggal & jam deadline lewat, belum Done |
| Jatuh Tempo Hari Ini (`due_today`) | Deadline hari ini, jamnya belum lewat |
| Urgent (`urgent`) | Prioritas Urgent yang belum Done |
| Tingkat Penyelesaian (`completion_rate`) | Selesai ÷ Total × 100, dua desimal |

## `GET /api/tasks/create-options`

Pilihan untuk form Create Task: `divisions` (yang boleh dipilih akun ini sebagai penanggung jawab), `collaborator_divisions` (semua divisi), `pics` (`{ id, fullname, role, division }`), `categories`, `platforms`, `priorities`, `statuses` (status awal), `defaults` (`priority: medium`, `status: backlog`).

## `POST /api/tasks`

| Field | Tipe | Aturan |
|---|---|---|
| `title` | string | Wajib, maks 150 |
| `description` | string/null | Maks 5000 |
| `category_id` | integer/null | Ada di `task_categories` |
| `division_id` | integer | Wajib; Supervisor hanya divisinya |
| `collaborating_division_ids` | integer[] | Opsional, divisi kolaborator tambahan |
| `platform_id` | integer/null | Ada di `platforms` |
| `pic_ids` | integer[] | Maks 20; wajib jika `status = todo`. Supervisor hanya PIC divisinya |
| `priority` | string | Default `medium` |
| `status` | string | `backlog` (default) atau `todo` |
| `start_date` | `YYYY-MM-DD`/null | |
| `deadline` | `YYYY-MM-DD`/null | ≥ hari ini dan ≥ `start_date` |
| `deadline_time` | `HH:MM`/null | **Wajib jika `deadline` diisi**; tidak boleh sudah lewat |

`requires_review` / `evidence_required` dari request diabaikan: selalu `true`.

**201 Created**: objek Task detail, `"message": "Tugas berhasil dibuat."`
**409**: tugas yang sama persis baru saja dikirim (dalam 10 detik) — `Tugas yang sama baru saja dikirim...`

## `GET /api/tasks/{id}` dan `GET /api/tasks/{id}/preview`

`show` mengembalikan objek Task detail. `preview` (popup Calendar) mengembalikan objek Task daftar ditambah `description`.

## `PATCH /api/tasks/{id}`

Kirim `version` dan **hanya field yang diubah**. Field yang boleh diubah ada di `editable_fields`:

`title`, `description`, `category_id`, `division_id` (hanya Admin/Manager), `collaborating_division_ids`, `platform_id`, `priority`, `status`, `start_date`, `deadline`, `deadline_time`.

- PIC yang bukan pengelola hanya boleh mengubah `status`.
- `collaborating_division_ids` mengganti daftar kolaborator manual; divisi PIC tetap ikut.
- Deadline lama yang sudah lewat boleh tetap; hanya tanggal/jam baru yang dicek.
- Field terkunci → `422` dengan alasan di field tersebut.

**200 OK**: objek Task detail, `"message": "Tugas berhasil diperbarui."`

## `DELETE /api/tasks/{id}`

Body `{ "version": 3 }`. Soft delete: tugas hilang dari semua tampilan, histori tetap tersimpan. Tugas Done tidak bisa dihapus (`422`).

## `PATCH /api/tasks/{id}/status`

```json
{ "version": 3, "status": "in_progress" }
```

Ditolak `422` jika langkah tidak ada di alur, bukan haknya, tugas belum punya PIC, atau belum ada evidence saat keluar dari `in_progress`.

## PIC: `GET /api/tasks/{id}/assignment-options` dan `PATCH /api/tasks/{id}/assignment`

Options: `current_pics`, `current_division`, `can_change_division`, `locked_reason`, `divisions`, `pics`.

```json
{ "version": 3, "pic_ids": [12, 15], "division_id": 4, "note": "Diteruskan ke Creative" }
```

- `pic_ids` adalah **daftar PIC baru seluruhnya** (yang tidak ada dilepas, yang baru ditambahkan). Maks 20.
- `division_id` opsional, untuk meneruskan tugas ke divisi lain (Admin/Manager saja).
- Tidak bisa saat tugas Done atau dalam tahap review; tugas di luar Back Log harus tetap punya PIC.
- PIC yang dilepas tetap bisa **membaca** komentar lama tapi tidak bisa menulis lagi.

## Histori: `GET /api/tasks/{id}/activities`

```json
{ "id": 51, "action": "updated", "action_label": "Tugas diperbarui", "description": "Jam deadline: 18:00 → 20:15",
  "changes": { "deadline_time": { "old": "18:00", "new": "20:15" } },
  "actor": { "id": 2, "fullname": "Default Manager" }, "created_at": "..." }
```

`action`: `created`, `updated`, `deleted`, `assigned`, `reassigned`, `unassigned`, `status_changed`, `evidence_submitted`, `evidence_deleted`, `comment_added`, `approved`, `revision_requested`, `resubmitted`. Histori komentar hanya mencatat bahwa ada komentar, tidak menyimpan isinya.

## Evidence

**`POST /api/tasks/{id}/evidences`** (multipart `FormData`), PIC aktif saja:

| Field | Aturan |
|---|---|
| `file` | Wajib jika tanpa `url`. `pdf`, `doc`, `docx`, `jpg`, `jpeg`, `png`; maks 10 MB (`TASK_EVIDENCE_MAX_KB`); isi file harus cocok dengan ekstensinya |
| `url` | Wajib jika tanpa `file`. `http`/`https`, maks 2048 |
| `note` | Opsional, maks 2000 |

Objek evidence: `id, type (file|link), kind, file_name, mime_type, file_size, file_url, preview_url, url, note, submitter, can_delete, created_at`.

`DELETE /api/tasks/{id}/evidences/{evidenceId}` hanya oleh PIC yang mengunggahnya.

## Review / Keputusan: `POST /api/tasks/{id}/reviews`

Hanya saat status `on_review`, oleh Admin, Manager, atau Supervisor divisi.

```json
{ "version": 7, "decision": "revision", "note": "Judul masih kurang menarik." }
```

| Field | Aturan |
|---|---|
| `decision` | `approve` (→ Done) atau `revision` (→ Back Log) |
| `note` | Wajib untuk `revision`, maks 2000 |

Objek review: `id, task_id, cycle, decision, decision_label, note, reviewer, created_at`. Di UI tab ini bernama **Keputusan**.

## Timeline: `GET /api/tasks/schedule`

| Query | Aturan |
|---|---|
| `from`, `to` | Wajib, `YYYY-MM-DD`, maks 62 hari |
| `division` | Opsional, `code_division` |

Isi `data`: tugas dan agenda dalam satu daftar, dibedakan `type` (`task` / `event`). Tugas: `id, title, division, start_date, end_date (= deadline), deadline_time, status, priority, is_overdue, task_id, can_view_detail`. Agenda: lihat [calendar-events.md](calendar-events.md). Tampilan Timeline berupa kalender bulanan.

## Calendar: `GET /api/tasks/calendar`

| Query | Aturan |
|---|---|
| `month` | Wajib, `YYYY-MM` |
| `division` | Opsional (dipakai Admin) |

```json
{ "data": { "events": [ /* agenda */ ], "deadlines": [ /* objek Task daftar + task_id, description */ ] } }
```
