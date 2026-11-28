# Dokumentasi CereList (SiMarsel Tasklist)

| Dokumen | Isi |
|---|---|
| [pages.md](pages.md) | Halaman web: Login, Tasklist, Chat, Organization Management |
| [database.md](database.md) | Semua tabel, kolom, dan relasi (foreign key) |
| [api/authentication.md](api/authentication.md) | Login, batas percobaan login, header, kode error, role |
| [api/tasks.md](api/tasks.md) | Tugas: daftar, ringkasan, buat/ubah/hapus, status, PIC, evidence, keputusan review, Timeline, Calendar |
| [api/chats.md](api/chats.md) | Komentar terenkripsi, menu Chat, penanda belum dibaca |
| [api/calendar-events.md](api/calendar-events.md) | Agenda kalender: buat, ubah, hapus |

## Setelah `git pull`

```bash
composer install
php artisan migrate
npm install
npm run build
```

> ⚠️ Jangan mengganti `APP_KEY` di `.env`. Isi komentar dienkripsi dengan kunci ini.

## Riwayat perubahan

### 2026-11-28

**Tasklist**
- Form Create/Edit Task berupa panel kanan.
- Pilihan "Kewajiban QA" dan "Wajib Evidence" dihapus: **semua tugas wajib QA dan evidence**. Tugas lama yang belum Done ikut diubah.
- Deadline punya **jam** (`deadline_time`), wajib jika tanggal diisi. Overdue dan Due Today memperhitungkan jam. Deadline lama dianggap 23:59.
- "Target Divisi" menjadi **Divisi Penanggung Jawab**; **divisi kolaborator** otomatis dari divisi PIC dan bisa ditambah manual. Filter divisi ikut menampilkan tugas kolaborasi; kartu menampilkan "+N divisi".
- Bagian atas halaman: tab Semua Tugas/Tugas Saya di atas tab tampilan, filter berlabel dengan badge jumlah filter aktif, kartu ringkasan dengan keterangan dan rumus Completion Rate.
- Detail tugas: tombol aksi di atas badge status, tombol **Atur / Teruskan PIC** berbentuk tombol, tab Review bernama **Keputusan**.
- Timeline menjadi **kalender bulanan** dengan bar tugas dari tanggal mulai sampai deadline.

**Agenda**
- Tombol **Create Agenda** (Admin, Manager, Supervisor) dengan jam mulai wajib, agenda bersama/internal, divisi tujuan, serta edit dan hapus. Permission baru `calendar.manage`.

**Chat**
- Isi komentar **dienkripsi**; hanya akun yang terlibat di tugas yang bisa membaca. PIC yang dilepas hanya bisa membaca.
- Menu **Chat** gaya WhatsApp Web: semua tugas yang melibatkan akun (belum Done), pesan baru dicek tiap 10 detik, tombol Balas, nama + @username.
- Angka **belum dibaca** di menu Chat, kartu Board, dan baris Table. Tabel baru `task_comment_reads`.

**Login**
- Gagal login 5 kali → tunggu **30 detik**, dengan hitung mundur di form.

**Migration baru**: `add_deadline_time_and_mandatory_checks_to_tasks_table`, `backfill_task_collaborating_divisions_from_pics`, `add_calendar_manage_permission`, `create_task_comment_reads_table`, `encrypt_task_comment_contents`.
