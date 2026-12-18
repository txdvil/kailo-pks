<?php
/**
 * Default Lampiran I (Kesepakatan Komersial Awal) for a new contract.
 * Placeholders inside are filled from the contract.
 */
defined( 'ABSPATH' ) || exit;

return '<table class="kpks-rate"><tr><th style="width:30%">Komponen</th><th>Kesepakatan</th></tr>'
	. '<tr><td>Masa kontrak</td><td>{{tanggal_mulai}} sampai dengan {{tanggal_berakhir}}</td></tr>'
	. '<tr><td>Fee Inbound barang baru dan retur</td><td>Rp1.000,- per pcs (barang baru dan retur)</td></tr>'
	. '<tr><td>Fee Outbound</td><td>Rp7.000,- per paket/invoice, sudah termasuk maksimal 3 (tiga) pcs per paket</td></tr>'
	. '<tr><td>Fee Outbound tambahan</td><td>Rp1.000,- per pcs untuk setiap pcs ke-4 dan seterusnya dalam 1 (satu) paket</td></tr>'
	. '<tr><td>Material packaging standar</td><td>Bubble wrap 2 ply, lakban bening, dan shipping label, termasuk dalam Fee Outbound. Material lain atau packing khusus dikenakan biaya terpisah sesuai kesepakatan.</td></tr>'
	. '<tr><td>Commitment Fee</td><td>Rp1.000.000,- per bulan sebagai biaya minimum bulanan. Apabila akumulasi Fee Inbound dan Fee Outbound dalam 1 (satu) bulan kurang dari Rp1.000.000,-, Seller membayar Rp1.000.000,-. Apabila akumulasi tersebut sama dengan atau lebih dari Rp1.000.000,-, Seller membayar sesuai akumulasi tanpa tambahan Commitment Fee.</td></tr>'
	. '<tr><td>Pembayaran</td><td>Bulan berikutnya, TOP {{top_hari}} Hari Kerja sejak invoice diterima</td></tr>'
	. '<tr><td>Keterlambatan pembayaran</td><td>Pihak Gudang berhak menunda outbound dan/atau menahan layanan sampai pelunasan</td></tr>'
	. '<tr><td>Denda keterlambatan pembayaran</td><td>0,1% per hari dari tagihan yang terlambat, maksimal 10% dari tagihan tersebut</td></tr>'
	. '<tr><td>Biaya exit/penarikan barang</td><td>50% dari biaya outbound yang berlaku</td></tr>'
	. '<tr><td>Perubahan harga</td><td>Mengikuti Lampiran Komersial/Rate Card/Quotation/kesepakatan tertulis Para Pihak</td></tr>'
	. '<tr><td>Exit gudang setelah 30 hari</td><td>Apabila barang tidak ditarik setelah lewat 30 Hari Kalender dari batas waktu penarikan dan setelah pemberitahuan tertulis terakhir, Pihak Gudang berhak memusnahkan atau mengambil tindakan lain yang diperlukan terhadap barang, dengan biaya dan risiko Seller.</td></tr>'
	. '</table>';
