# API Agenda Kalender (Calendar Events)

Agenda tampil di **Calendar** dan **Timeline** bersama deadline tugas. Semua endpoint **wajib login**; aturan umum ada di [authentication.md](authentication.md).

## Hak akses

| Role | Buat | Ubah / Hapus |
|---|---|---|
| Admin, Manager | Agenda **bersama** atau **internal**, divisi mana pun | Semua agenda |
| Supervisor | Hanya agenda **internal**, penyelenggara dan tujuannya divisinya sendiri | Agenda internal divisinya |
| Staff, Freelance | ✘ (tombol tidak tampil, API `403`) | ✘ |

Permission yang dipakai: `calendar.manage` (Admin, Manager, Supervisor). Halaman Tasklist mengirim `config.can_create_agenda` untuk menampilkan tombol **Create Agenda** di samping **Create Task**.

## Siapa yang melihat agenda

- **Bersama** (`is_shared: true`): semua akun aktif.
- **Internal** (`is_shared: false`): Admin, akun di **divisi tujuan**, dan **pembuat agenda**.

## Objek Agenda

```json
{
    "id": 4,
    "title": "Rapat evaluasi bulanan",
    "description": "Evaluasi capaian November.",
    "division": { "id": 2, "code_division": "MKT", "name": "Marketing" },
    "is_shared": false,
    "target_divisions": [ { "id": 2, "code_division": "MKT", "name": "Marketing" } ],
    "start_date": "2026-11-30",
    "start_time": "09:00",
    "end_date": "2026-11-30",
    "end_time": "11:00",
    "can_edit": true,
    "can_delete": true,
    "task_id": null,
    "can_view_detail": false
}
```

Objek yang sama (dengan `type: "event"`) muncul di `GET /api/tasks/calendar` (`data.events`) dan `GET /api/tasks/schedule`. `target_divisions` kosong untuk agenda bersama.

## `GET /api/calendar-events/options`

```json
{ "data": { "divisions": [ { "id": 2, "code_division": "MKT", "name": "Marketing" } ], "can_share": true } }
```

Supervisor hanya mendapat divisinya sendiri dan `can_share: false`.

## `POST /api/calendar-events`

| Field | Tipe | Aturan |
|---|---|---|
| `title` | string | Wajib, maks 150 |
| `description` | string/null | Maks 5000 |
| `start_date` | `YYYY-MM-DD` | Wajib |
| `start_time` | `HH:MM` | **Wajib** |
| `end_date` | `YYYY-MM-DD`/null | ≥ `start_date`; kosong = selesai di hari yang sama |
| `end_time` | `HH:MM`/null | Wajib jika `end_date` diisi; waktu selesai tidak boleh sebelum waktu mulai |
| `division_id` | integer | Wajib, divisi penyelenggara |
| `is_shared` | boolean | Wajib |
| `target_division_ids` | integer[] | Wajib minimal 1 jika `is_shared = false`; diabaikan jika bersama |

Supervisor: `is_shared` harus `false`, `division_id` dan `target_division_ids` hanya divisinya (selain itu `422`).

**201 Created**: objek Agenda, `"message": "Agenda berhasil dibuat."`

## `PATCH /api/calendar-events/{id}`

Kirim **seluruh isi form** dengan aturan yang sama seperti `POST`. **200 OK**, `"message": "Agenda berhasil diperbarui."`

## `DELETE /api/calendar-events/{id}`

Soft delete; agenda hilang dari Calendar dan Timeline. **200 OK**, `"message": "Agenda berhasil dihapus."`

## Di UI

- Form agenda berupa panel kanan (sama seperti form tugas).
- Tombol **Edit** muncul di kartu agenda Calendar dan popup agenda Timeline jika `can_edit`; **Hapus** ada di dalam form edit dengan konfirmasi.
- Setelah simpan/hapus, frontend mengirim event `agendas-changed` agar Calendar dan Timeline dimuat ulang.
