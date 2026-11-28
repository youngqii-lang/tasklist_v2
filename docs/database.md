# Database

MySQL (pengujian memakai SQLite in-memory). Skema selalu diubah lewat migration di `database/migrations`. Setiap kolom yang menunjuk tabel lain memakai **foreign key** sungguhan; tidak ada relasi "bebas".

Arti aturan hapus:

| Aturan | Arti |
|---|---|
| `RESTRICT` | Data induk tidak bisa dihapus selama masih dipakai (melindungi histori) |
| `SET NULL` | Kolom menjadi kosong jika data induk dihapus; catatannya tetap ada |
| `CASCADE` | Baris ikut terhapus bersama data induk (data turunan) |

Tugas, komentar, evidence, dan agenda dihapus dengan **soft delete** (`deleted_at`), jadi histori tetap utuh.

## Diagram relasi

```
roles ─┬─< role_permissions >── permissions
       └─< accounts >── divisions
                │
tasks >── divisions, task_categories, platforms, accounts (creator, deleted_by)
  ├─< task_divisions >── divisions            (divisi kolaborator)
  ├─< task_assignments >── accounts           (PIC aktif & riwayat)
  ├─< task_activities >── accounts            (histori)
  ├─< task_comments >── accounts              (komentar/chat, terenkripsi)
  │      └─< task_comment_reads >── accounts  (penanda sudah dibaca)
  ├─< task_evidences >── accounts
  └─< task_reviews >── accounts               (keputusan review)
calendar_events >── divisions, accounts
  └─< calendar_event_divisions >── divisions  (divisi tujuan agenda internal)
account_role_changes >── accounts, roles      (audit perubahan role)
```

## Tabel inti

### `roles`
`id`, `code_role` (`ADM`, `MGR`, `SPV`, `EMP`, `FRL`), `name`, timestamps.

### `permissions`
`id`, `code` (unik), `description`, timestamps. Kode: `task.view_all`, `task.create`, `task.update`, `task.delete`, `task.assign`, `task.review`, `task.change_status`, `calendar.manage`.

### `role_permissions`
| Kolom | Relasi |
|---|---|
| `role_id` | → `roles` (CASCADE) |
| `permission_id` | → `permissions` (CASCADE) |

### `divisions`
`id`, `code_division` (unik), `name`, timestamps.

### `accounts`
| Kolom | Tipe | Relasi |
|---|---|---|
| `role_id` | bigint | → `roles` (RESTRICT) |
| `division_id` | bigint, null | → `divisions` (SET NULL) |
| `fullname`, `username` (unik), `password` (hash), `is_active` | | |

### `account_role_changes` (audit role)
| Kolom | Relasi |
|---|---|
| `account_id` | → `accounts` (SET NULL) |
| `old_role_id`, `new_role_id` | → `roles` (SET NULL) |
| `changed_by` | → `accounts` (SET NULL) |
| `account_fullname`, `account_username`, `changed_by_fullname`, `changed_by_username`, `changed_at` | Salinan nama saat dicatat |

### `platforms`, `task_categories`
Data master. `task_categories` punya `requires_review` dan `evidence_required`, tetapi saat ini **setiap tugas wajib QA dan evidence** apa pun kategorinya.

## Tasklist

### `tasks`
| Kolom | Tipe | Relasi / keterangan |
|---|---|---|
| `title` | varchar(150) | |
| `description` | text, null | |
| `category_id` | null | → `task_categories` (SET NULL) |
| `division_id` | | → `divisions` (RESTRICT) — divisi penanggung jawab |
| `platform_id` | null | → `platforms` (SET NULL) |
| `creator_id` | null | → `accounts` (SET NULL) |
| `priority` | varchar | `low`/`medium`/`high`/`urgent` |
| `status` | varchar | `backlog`/`todo`/`in_progress`/`ready_review`/`on_review`/`done` |
| `start_date`, `deadline` | date, null | |
| `deadline_time` | time, null | Jam deadline; wajib jika `deadline` diisi |
| `requires_review`, `evidence_required` | boolean | Selalu `true` untuk tugas baru |
| `completed_at` | timestamp, null | |
| `version` | int | Optimistic locking |
| `deleted_at`, `deleted_by` | | Soft delete; `deleted_by` → `accounts` (SET NULL) |

### `task_divisions` (divisi kolaborator)
| Kolom | Relasi |
|---|---|
| `task_id` | → `tasks` (CASCADE) |
| `division_id` | → `divisions` (CASCADE) |
| `added_by` | → `accounts` (SET NULL) |
| `created_at` | |

Primary key `(task_id, division_id)`. Divisi penanggung jawab tidak boleh tercatat di sini. Diisi otomatis dari divisi PIC + pilihan manual.

### `task_assignments` (PIC)
| Kolom | Relasi |
|---|---|
| `task_id` | → `tasks` (RESTRICT) |
| `account_id` | → `accounts` (RESTRICT) |
| `assigned_by`, `unassigned_by` | → `accounts` (SET NULL) |
| `assigned_at`, `unassigned_at`, `note` | `unassigned_at` terisi = PIC sudah dilepas |
| `active_flag` | Kolom bantu unik: satu akun hanya sekali menjadi PIC aktif per tugas |

### `task_activities` (histori)
`task_id` → `tasks` (RESTRICT), `account_id` → `accounts` (SET NULL), `actor_name_snapshot`, `action`, `changes` (JSON `{ field: { old, new } }`), `created_at`. Tidak bisa diubah setelah tercatat. Tidak menyimpan isi komentar.

### `task_comments` (komentar / chat)
| Kolom | Relasi / keterangan |
|---|---|
| `task_id` | → `tasks` (RESTRICT) |
| `author_id` | → `accounts` (RESTRICT) |
| `parent_comment_id` | → `task_comments` (RESTRICT) — balasan |
| `content` | text, **terenkripsi dengan `APP_KEY`** |
| `client_request_id` | UUID, unik per penulis (mencegah komentar ganda) |
| timestamps, `deleted_at` | |

### `task_comment_reads` (penanda sudah dibaca)
| Kolom | Relasi |
|---|---|
| `task_id` | → `tasks` (CASCADE) |
| `account_id` | → `accounts` (CASCADE) |
| `last_read_comment_id` | → `task_comments` (SET NULL) |
| `read_at` | |

Unik `(task_id, account_id)`. Komentar orang lain dengan `id` > `last_read_comment_id` dihitung belum dibaca.

### `task_evidences`
`task_id` → `tasks` (RESTRICT), `submitter_id` → `accounts` (SET NULL), `deleted_by` → `accounts` (SET NULL), `type` (`file`/`link`), `file_path`, `file_name`, `mime_type`, `file_size`, `url`, `note`, timestamps, `deleted_at`.

### `task_reviews` (keputusan)
`task_id` → `tasks` (RESTRICT), `reviewer_id` → `accounts` (SET NULL), `decision` (`approve`/`revision`), `note`, timestamps.

## Agenda

### `calendar_events`
| Kolom | Relasi / keterangan |
|---|---|
| `division_id` | → `divisions` (SET NULL) — penyelenggara |
| `creator_id` | → `accounts` (RESTRICT) |
| `title`, `description` | |
| `is_shared` | `true` = bersama, `false` = internal |
| `start_at`, `end_at` | datetime (jam mulai wajib) |
| timestamps, `deleted_at` | |

### `calendar_event_divisions` (divisi tujuan)
`calendar_event_id` → `calendar_events` (CASCADE), `division_id` → `divisions` (CASCADE). Primary key gabungan.

## Tabel bawaan Laravel

`cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `sessions`, `migrations` — standar Laravel, tidak memakai foreign key. Cache juga dipakai untuk batas percobaan login dan pencegah kiriman tugas ganda.

## Seeder

`php artisan db:seed` mengisi role, permission, divisi (SEO, Marketing, Sales, Creative), platform, kategori, serta akun `admin` dan `manager`. Di environment `local`, data contoh (akun `spv.`/`staff.`/`freelance.` + kode divisi, dan 20 tugas) ikut dibuat; di environment lain jalankan `php artisan db:seed --class=DemoSeeder`. Password semua akun seeder: `password`.
