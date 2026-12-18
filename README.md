# Kailo PKS

Plugin WordPress untuk Perjanjian Kerja Sama (PKS) Kailo Warehouse Jayapura dengan klien.

## Fitur
- **Kontrak (menu Kailo PKS)**: ketentuan PKS (nomor otomatis, tanggal, ruang lingkup, tarif, pembayaran, perpanjangan otomatis) + data klien.
- **Template PKS Jasa Fulfillment & Penggunaan Space Gudang** (19 pasal + Lampiran I & II, berdasarkan PKS Kailo), bisa diedit di Settings → PKS Template dengan placeholder `{{klien_identitas}}`, `{{tanggal_mulai}}`, `{{top_hari}}`, dst.
- **Nomor PKS** `KLO/PKS/{kode klien}/{tahun}` dengan kode klien permanen (C001, C002, …), otomatis untuk klien baru dan dipakai ulang saat perpanjangan.
- **Lampiran I (komersial)** per kontrak, diisi otomatis dari default di Settings.
- **Portal klien** (`/pks/?pks=<token>`): klien membaca draf, mengisi/memperbarui data, lalu tanda tangan elektronik (kotak tanda tangan + ketik nama + OTP email + centang persetujuan).
- **Dokumen dibekukan saat klien tanda tangan** (snapshot + hash SHA-256). Setelah itu klien hanya bisa memperbarui data kontak; perubahan dicatat.
- **Tanda tangan Kailo** dari tanda tangan tersimpan atau digambar langsung.
- **PDF** (dompdf, sudah dibundel) dengan kotak "Tempat e-Meterai" dan lembar jejak audit.
- **Alur e-Meterai**: unduh PDF bertanda tangan → bubuhkan e-Meterai di distributor resmi Peruri → unggah kembali → status *Final*, klien bisa mengunduh versi ber-e-Meterai.
- **Masa berlaku**: kolom sisa hari, filter Active / Expiring / Expired, widget dashboard, pengingat email harian (default 60, 30, 14, 7, 1 hari) ke Kailo dan klien, tombol "Duplicate as new PKS / renewal".
- **Update dari GitHub releases** (`txdvil/kailo-pks`), lampirkan aset `kailo-pks.zip`.

## Alur kerja
1. Kailo PKS → New PKS: isi ketentuan (dan data klien jika sudah ada) → Save.
2. Kirim tautan ke klien (tombol Email / WhatsApp / Copy).
3. Klien melengkapi data → memeriksa draf → minta kode OTP → tanda tangan.
4. Kailo menerima email → buka kontrak → Sign as Kailo.
5. Download PDF → bubuhkan e-Meterai di portal distributor → Upload stamped PDF → (opsional) Email final PKS to client.

## Catatan
- File PDF tersimpan di `wp-content/uploads/kailo-pks-private/` dengan nama acak. Di Nginx (aaPanel) tambahkan:
  `location ~* /wp-content/uploads/kailo-pks-private/ { deny all; }`
- Pastikan situs bisa mengirim email (plugin SMTP), karena OTP dan pengingat lewat email.
- Atur timezone WordPress ke Asia/Jayapura agar waktu tercatat WIT.
