# API Komentar & Chat

Komentar di tab **Komentar** detail tugas dan pesan di menu **Chat** adalah **data yang sama** (tabel `task_comments`). Satu tugas = satu percakapan. Semua endpoint **wajib login**; aturan umum ada di [authentication.md](authentication.md).

## Enkripsi

Isi komentar (`task_comments.content`) disimpan **terenkripsi** dengan `APP_KEY` (cast `encrypted` Laravel). Di database hanya terlihat teks acak; aplikasi membacanya kembali sebagai teks biasa.

> ⚠️ **`APP_KEY` di `.env` tidak boleh berubah atau hilang.** Jika berubah, semua komentar tidak bisa dibaca lagi. Backup `APP_KEY` server.

Karena terenkripsi, isi pesan **tidak bisa dicari** lewat database; pencarian Chat hanya mencocokkan judul tugas.

## Siapa yang terlibat

| Akun | Baca | Tulis |
|---|---|---|
| Admin, Manager | ✔ | ✔ |
| Pembuat tugas | ✔ | ✔ |
| Supervisor divisi penanggung jawab **atau** divisi kolaborator | ✔ | ✔ |
| PIC aktif | ✔ | ✔ |
| PIC yang sudah dilepas | ✔ | ✘ |
| Akun lain (termasuk Staff/Freelance yang bukan PIC) | ✘ (`403`) | ✘ |

Tugas **Done**: komentar tetap bisa dibaca, tetapi tidak bisa menambah komentar baru. Detail tugas mengirim `can_view_comments` dan `can_comment`; sembunyikan tab Komentar jika `can_view_comments` bernilai `false`.

## `GET /api/tasks/{id}/comments`

Semua komentar dan balasan, terlama dulu.

```json
{
    "data": [
        {
            "id": 9,
            "task_id": 17,
            "parent_comment_id": null,
            "content": "Tolong revisi judulnya.",
            "author": { "id": 2, "fullname": "Default Manager", "username": "manager", "role": { "code_role": "MGR", "name": "Manager" } },
            "reply_to": null,
            "created_at": "2026-11-28T13:21:00Z"
        }
    ]
}
```

`reply_to` berisi `{ id, author: { id, fullname } }` jika komentar membalas komentar lain. Tampilkan **nama + @username + role**, supaya dua akun dengan nama sama tetap bisa dibedakan.

## `POST /api/tasks/{id}/comments`

| Field | Aturan |
|---|---|
| `content` | Wajib, maks 2000 |
| `parent_comment_id` | Opsional, ID komentar di tugas yang sama |
| `client_request_id` | Wajib, UUID baru untuk setiap pengiriman |

Kirim ulang dengan `client_request_id` yang sama (mis. karena koneksi putus) mengembalikan komentar yang sudah tersimpan (`200`), bukan membuat komentar ganda. Komentar baru → `201`, `"message": "Komentar berhasil dikirim."`

Error: `403` jika tidak terlibat atau PIC sudah dilepas, `422` jika tugas Done atau balasan ke komentar tugas lain.

## `POST /api/tasks/{id}/comments/read`

Menandai semua komentar tugas sudah dibaca oleh akun ini (dipanggil saat tab Komentar atau percakapan Chat dibuka). Tanpa body.

```json
{ "data": { "unread_count": 0 } }
```

Frontend lalu mengirim event `chat-read` (`{ taskId }`) agar badge di menu Chat, kartu Board, dan baris Table ikut hilang.

## `GET /api/chats`

Daftar percakapan untuk menu Chat.

| Query | Aturan |
|---|---|
| `search` | Opsional, cari judul tugas, maks 150 |

Isi daftar:

- Semua tugas **belum Done** yang melibatkan akun, termasuk yang **belum ada pesannya**.
- **Admin dan Manager** (terlibat di semua tugas): tanpa `search` hanya tugas yang sudah ada pesannya, atau yang mereka buat / PIC-i. Dengan `search`, semua tugas yang cocok.
- Urutan: pesan terbaru di atas, lalu tugas tanpa pesan (terbaru dibuat/diubah). Maks 200.

```json
{
    "data": [
        {
            "task": { "id": 17, "title": "Desain feed Instagram JADIPCPM", "status": "todo", "status_label": "To Do", "division": "Creative" },
            "last_message": { "id": 9, "preview": "Tolong revisi judulnya.", "author": "Default Manager", "is_mine": false, "created_at": "2026-11-28T13:21:00Z" },
            "unread_count": 2,
            "can_comment": true
        },
        {
            "task": { "id": 21, "title": "audio rusak", "status": "in_progress", "status_label": "On Process", "division": "Creative" },
            "last_message": null,
            "unread_count": 0,
            "can_comment": true
        }
    ]
}
```

## `GET /api/chats/unread`

Total pesan belum dibaca untuk badge menu Chat di sidebar.

```json
{ "data": { "total": 3 } }
```

Pesan dihitung belum dibaca jika ditulis **orang lain** setelah terakhir kali akun membaca tugas itu (tabel `task_comment_reads`). Pesan sendiri tidak pernah dihitung.

## Halaman Chat (`GET /chats`)

- Gaya WhatsApp Web: daftar percakapan di kiri, isi percakapan di kanan.
- `?task={id}` langsung membuka percakapan tugas itu (dipakai tombol **Buka di Chat** di tab Komentar).
- Pesan sendiri di kanan, orang lain di kiri dengan avatar inisial berwarna per akun; pemisah tanggal (Hari ini / Kemarin / tanggal).
- Tombol **Balas** selalu tampil; balasan menampilkan kutipan pesan asli.
- Enter = kirim, Shift+Enter = baris baru.
- Daftar dan percakapan dimuat ulang **setiap 10 detik** saat halaman terbuka (tanpa WebSocket).
