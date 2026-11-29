# PRD — Rencana Mampir

## Masalah
Daftar kafe **Mau dicoba** di Cafe Hopper terus bertambah, tetapi jarang benar-benar didatangi karena tidak ada tanggal yang direncanakan. Pengguna butuh cara menjadwalkan kafe *wishlist* ke tanggal tertentu dan melihat jadwal itu di halaman utama, tanpa jadwalnya menumpuk sampai tidak realistis.

## Penggunanya siapa
Pengguna Cafe Hopper yang sudah login, yaitu pemilik catatan kafe. Setiap orang hanya bisa melihat dan menghapus rencananya sendiri.

## Out of scope
- Pengingat (notifikasi, email, kalender HP) dan jam kunjungan. Rencana hanya berisi tanggal.
- Mengubah rencana. Untuk mengganti tanggal, rencana dihapus lalu dibuat ulang.
- Rencana bersama atau berbagi rencana dengan teman.
- Mengubah status kafe secara otomatis menjadi *Sudah mampir* saat tanggal rencana lewat.

## Acceptance criteria
Aturan bisnis yang berlaku:
- Hanya kafe berstatus *wishlist* yang bisa direncanakan.
- **Rencana aktif** adalah rencana dengan tanggal hari ini atau setelahnya (zona waktu WIB). Maksimal **3** rencana aktif per pengguna, dan rencana yang sudah lewat tidak dihitung.
- Satu kafe hanya punya satu rencana. Satu pengguna hanya punya satu rencana per tanggal.
- Catatan rencana opsional, maksimal 100 karakter.

| # | Kondisi | Hasil yang diharapkan |
|---|---|---|
| AC1 | `POST /api/plans` untuk kafe *wishlist* milik sendiri, tanggal besok | **201**, balasan berisi `planned_on` dan nama kafe |
| AC2 | `POST /api/plans` untuk kafe berstatus *visited* | **422**, error pada `cafe_id` |
| AC3 | `POST /api/plans` dengan tanggal kemarin | **422**, error pada `planned_on` |
| AC4 | Sudah ada 3 rencana aktif, lalu membuat rencana ke-4 | **422**, error pada `planned_on`; jumlah rencana di database tetap 3 |
| AC5 | Ada 3 rencana yang tanggalnya sudah lewat, lalu membuat rencana baru | **201** |
| AC6 | Rencana kedua untuk kafe yang sama, atau untuk tanggal yang sudah terisi | **422** |
| AC7 | `cafe_id` milik pengguna lain | **422**, error pada `cafe_id` |
| AC8 | `GET /api/plans` | **200**, hanya rencana aktif milik sendiri, urut dari tanggal terdekat |
| AC9 | `DELETE /api/plans/{id}` milik sendiri / milik orang lain | **200** / **404** |
| AC10 | Kafe dihapus | Rencananya ikut terhapus dari database |
| AC11 | Frontend: detail kafe *wishlist* → **Rencanakan mampir** → Simpan | Rencana tampil di bagian **Rencana mampir** di halaman utama |
