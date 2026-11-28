# Halaman Aplikasi (Web)

Halaman di-render dengan Blade. Data interaktif (Tasklist, Chat, Calendar) diambil lewat API di [api/](api/). Semua halaman kecuali `/login` wajib login.

| URL | Nama route | Isi | Akses |
|---|---|---|---|
| `/login` | `login` | Form login, batas 5x gagal → tunggu 30 detik ([api/authentication.md](api/authentication.md)) | Tamu |
| `/` | `home` | Redirect ke `/tasks` | Login |
| `/tasks` | `tasks.index` | Tasklist (Board, Table, Timeline, Calendar) | Akun aktif |
| `/chats` | `chats.index` | Chat per tugas ([api/chats.md](api/chats.md)) | Akun aktif |
| `/accounts` | `accounts.*` | Organization Management: akun | Lihat: semua; ubah: lihat di bawah |
| `/divisions` | `divisions.*` | Organization Management: divisi | Lihat: semua; ubah: Manager |
| `POST /logout` | `logout` | Keluar | Login |

## Tasklist (`/tasks`)

Urutan bagian atas: judul + tombol **Create Agenda** (Admin/Manager/Supervisor) dan **Create Task** → tab **Semua Tugas / Tugas Saya** → tab **Board / Table / Timeline / Calendar** → panel **Filter** → **Ringkasan Tugas**.

- **Filter**: Cari judul, Divisi, PIC, Prioritas, Status, lalu *Filter tanggal* (Dasar tanggal + Periode). Badge "N aktif" menunjukkan jumlah filter aktif; **Reset Filter** mengosongkan semuanya. Filter tersimpan di URL.
- **Ringkasan Tugas**: kartu Total Tugas, Selesai, Belum Selesai, Terlambat, Jatuh Tempo Hari Ini, Urgent, Tingkat Penyelesaian, masing-masing dengan keterangan dan ikon ⓘ; ditambah jumlah per status.
- **Board**: kolom per status, kartu bisa diseret atau dipindah lewat tombol **Pindahkan**. Kartu menampilkan divisi + tag "+N divisi" (kolaborator), PIC, deadline dengan jam, tanda *Terlambat*, dan badge 💬 jumlah komentar belum dibaca.
- **Table**: daftar berhalaman dengan urutan kolom.
- **Timeline**: kalender bulanan; setiap tugas berupa bar dari tanggal mulai sampai deadline, bersambung antarminggu (‹ ›). Agenda tampil sebagai bar hijau tua.
- **Calendar**: kalender bulanan dengan jumlah deadline per tanggal; panel kanan berisi Agenda dan Deadline Tugas tanggal terpilih.

### Form Create/Edit Task

Panel yang masuk dari **kanan**. Field: Judul*, Deskripsi, Kategori, **Divisi Penanggung Jawab***, PIC (bisa dari semua divisi), **Divisi Kolaborator** (divisi PIC otomatis ikut, divisi lain bisa ditambah), Platform, Prioritas, Status Awal (Back Log / To Do), Tanggal Mulai, **Deadline + Jam** (jam wajib jika tanggal diisi). Tidak ada lagi pilihan "Kewajiban QA" dan "Wajib Evidence": semua tugas wajib keduanya.

### Detail tugas

Panel kanan. Baris atas: tombol aksi (status, Edit, Hapus), di bawahnya badge status, prioritas, Terlambat. Tab: **Info**, **Evidence**, **Keputusan** (review), **Komentar** (hanya untuk akun yang terlibat; ada tautan **Buka di Chat**), **Histori**. Di tab Info: divisi penanggung jawab, divisi kolaborator, deadline + jam, dan tombol **Atur / Teruskan PIC**.

## Organization Management

### Akun (`/accounts`)

| Aksi | Siapa |
|---|---|
| Lihat daftar | Semua |
| Buat akun | Admin, Manager |
| Ubah / hapus akun | Admin (semua akun); Manager (hanya akun Staff/Freelance). Tidak bisa menghapus akun sendiri |
| Memilih role | Hanya Admin |

Field: `fullname` (wajib, maks 255), `username` (wajib, unik, huruf & angka), `password` (wajib saat buat, min 8; kosongkan saat ubah jika tidak diganti), `role_id`, `division_id` (wajib kecuali Admin).

Perubahan role dicatat di tabel `account_role_changes`. Akun yang masih punya riwayat tugas, komentar, atau agenda **tidak bisa dihapus**.

### Divisi (`/divisions`)

Field: `code_division` (wajib, unik, maks 50, huruf/angka/`-`/`_`) dan `name` (wajib, unik, maks 25). Buat/ubah/hapus hanya Manager. Divisi yang masih dipakai tugas ditolak oleh database (relasi `RESTRICT`).
