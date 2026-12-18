<?php
/**
 * Default PKS template: Perjanjian Kerja Sama Jasa Fulfillment dan Penggunaan Space Gudang
 * (based on Kailo's PKS with Ladyxara / Signora). No personal data here: everything
 * party-specific comes from placeholders.
 */
defined( 'ABSPATH' ) || exit;

return <<<'HTML'
<p>Perjanjian Kerja Sama Jasa Fulfillment dan Penggunaan Space Gudang ini ("Perjanjian") dibuat dan ditandatangani pada tanggal {{tanggal_pks}} oleh dan antara:</p>
<ol class="kpks-parties">
<li>PIHAK GUDANG, yaitu <strong>{{kailo_wakil_nama}}</strong>, pemegang KTP Nomor {{kailo_wakil_ktp}}, beralamat di {{kailo_alamat}}, dalam hal ini bertindak selaku {{kailo_wakil_jabatan}}, untuk selanjutnya disebut "Pihak Pertama" atau "Pihak Gudang".</li>
<li>{{klien_identitas}}, untuk selanjutnya disebut "Pihak Kedua" atau "Seller".</li>
</ol>
<p>Pihak Pertama dan Pihak Kedua secara sendiri-sendiri disebut "Pihak" dan secara bersama-sama disebut "Para Pihak".</p>

<h3 class="kpks-c">MENIMBANG</h3>
<ol>
<li>Pihak Pertama memiliki dan/atau mengelola fasilitas gudang serta menyediakan layanan fulfillment, termasuk penerimaan barang, penyimpanan, picking, packing, labeling, pengelolaan retur, stock opname, dan penyerahan barang kepada jasa pengiriman pihak ketiga.</li>
<li>Pihak Kedua memiliki barang dagangan dan membutuhkan jasa fulfillment serta penggunaan space gudang untuk mendukung kegiatan distribusi dan penjualannya.</li>
<li>Para Pihak sepakat untuk bekerja sama secara langsung tanpa melibatkan pihak aggregator, dengan ketentuan sebagaimana diatur dalam Perjanjian ini beserta lampirannya.</li>
</ol>

<h2>PASAL 1<br>DEFINISI</h2>
<ol>
<li>"Gudang" adalah tempat, ruang, rak, pallet, atau fasilitas lain yang dikelola Pihak Pertama untuk menyimpan dan menangani barang milik Seller.</li>
<li>"Fulfillment" adalah rangkaian layanan operasional yang meliputi inbound, storage, picking, packing, labeling, retur, stock opname, dan outbound.</li>
<li>"Inbound" adalah proses penerimaan barang milik Seller di Gudang, termasuk pemeriksaan fisik luar secara wajar, pencatatan jumlah, dan penempatan barang.</li>
<li>"Outbound" adalah proses pengeluaran barang dari Gudang untuk diserahkan kepada kurir, 3PL, pelanggan, atau pihak lain berdasarkan instruksi Seller.</li>
<li>"Rate Card/Lampiran Komersial/Quotation" adalah daftar harga, penawaran, lampiran, invoice, purchase order, email, pesan tertulis, atau dokumen tertulis lain yang disepakati Para Pihak dan menjadi dasar biaya layanan.</li>
<li>"Commitment Fee" adalah biaya minimum bulanan yang wajib dibayarkan Seller kepada Pihak Pertama sesuai kesepakatan komersial.</li>
<li>"Hari Kerja" adalah hari Senin sampai Sabtu, kecuali hari libur nasional, cuti bersama, atau hari lain yang ditetapkan sebagai hari libur oleh pemerintah atau Pihak Pertama.</li>
<li>"Jam Kerja" adalah pukul 09.00 sampai dengan 17.00 WIT pada setiap Hari Kerja. Kegiatan inbound, outbound, penarikan barang, dan layanan operasional lainnya dilaksanakan pada Jam Kerja, kecuali disepakati lain secara tertulis.</li>
<li>"Barang Terlarang" adalah barang yang dilarang oleh hukum, Perjanjian ini, atau kebijakan keamanan Pihak Pertama.</li>
</ol>

<h2>PASAL 2<br>RUANG LINGKUP KERJA SAMA</h2>
<ol>
<li>Pihak Pertama menyediakan jasa fulfillment dan penggunaan space Gudang kepada Seller.</li>
<li>Layanan yang termasuk dalam ruang lingkup Perjanjian ini meliputi inbound, cek fisik luar, shelving, storage, picking, packing, labeling, retur, stock opname, outbound, serta penyerahan barang kepada kurir/3PL.</li>
<li>Pengiriman barang dari Gudang kepada pelanggan dilakukan melalui kurir atau 3PL yang tersedia di wilayah Gudang dan dipilih atau disetujui Seller.</li>
<li>Pihak Pertama bukan penjual barang, agen penjualan, distributor Seller, marketplace, maupun perusahaan pengangkutan. Risiko pengiriman setelah barang diserahkan kepada kurir/3PL menjadi tanggung jawab Seller dan/atau kurir/3PL yang bersangkutan.</li>
<li>Seluruh barang yang disimpan di Gudang tetap merupakan milik dan tanggung jawab Seller, kecuali kehilangan atau kerusakan yang terbukti secara langsung disebabkan oleh kelalaian Pihak Pertama selama barang berada dalam penguasaan fisik Pihak Pertama.</li>
</ol>

<h2>PASAL 3<br>JANGKA WAKTU</h2>
<ol>
<li>Perjanjian ini berlaku selama {{durasi}}, terhitung sejak tanggal {{tanggal_mulai}} sampai dengan {{tanggal_berakhir}}.</li>
<li>{{klausul_perpanjangan}}</li>
<li>Pihak yang tidak bermaksud memperpanjang Perjanjian wajib menyampaikan pemberitahuan tertulis paling lambat {{masa_pemberitahuan}} sebelum jangka waktu Perjanjian berakhir.</li>
<li>Berakhirnya Perjanjian tidak menghapus kewajiban Seller untuk melunasi seluruh tagihan, biaya, denda, biaya penarikan, dan kewajiban lain yang telah timbul.</li>
</ol>

<h2>PASAL 4<br>MEKANISME INBOUND DAN PENYIMPANAN</h2>
<ol>
<li>Seller menanggung seluruh biaya dan risiko pengiriman barang dari lokasi Seller ke Gudang.</li>
<li>Seller wajib menyampaikan dokumen inbound sebelum atau pada saat barang tiba di Gudang, sekurang-kurangnya memuat nama barang/SKU, jenis barang, jumlah barang, satuan, kondisi, dan keterangan perlakuan khusus apabila ada.</li>
<li>Pihak Pertama melakukan pemeriksaan fisik luar secara wajar pada saat penerimaan barang. Pemeriksaan tersebut tidak mewajibkan Pihak Pertama membuka segel, kemasan pabrik, inner packaging, atau kemasan khusus, kecuali disepakati lain secara tertulis.</li>
<li>Apabila terdapat perbedaan jumlah, kerusakan kemasan, barang tidak sesuai, atau dugaan barang bermasalah, Pihak Pertama berhak mencatat temuan, menunda proses shelving, menolak sebagian/seluruh barang, meminta klarifikasi, dan/atau membebankan biaya tambahan apabila diperlukan penanganan khusus.</li>
<li>Barang yang diterima akan ditempatkan pada rak, pallet, atau area penyimpanan yang ditentukan oleh Pihak Pertama. Pihak Pertama berhak menentukan dan mengubah tata letak penyimpanan demi efisiensi, keamanan, dan kelancaran operasional Gudang.</li>
<li>Apabila barang memerlukan perlakuan khusus, Seller wajib memberitahukan secara tertulis sebelum barang dikirim ke Gudang. Apabila tidak diberitahukan, seluruh risiko kerusakan atau penurunan kualitas karena karakteristik barang menjadi tanggung jawab Seller.</li>
</ol>

<h2>PASAL 5<br>MEKANISME PICKING, PACKING, LABELING, DAN OUTBOUND</h2>
<ol>
<li>Seller wajib menyampaikan instruksi order secara jelas melalui sistem, format order, pesan tertulis, atau media lain yang disepakati Para Pihak.</li>
<li>Instruksi order sekurang-kurangnya memuat nama penerima, alamat, nomor telepon, SKU/identitas barang, jumlah barang, pilihan kurir/3PL, jenis layanan, nomor resi apabila cashless, dan instruksi packing khusus apabila ada.</li>
<li>Cut-off order adalah pukul 14.00 WIT (setara pukul 13.00 WITA atau 12.00 WIB) pada setiap Hari Kerja.</li>
<li>Order yang diterima sebelum cut-off diupayakan diproses pada hari yang sama. Order yang diterima setelah cut-off, atau di luar Hari Kerja, diproses pada Hari Kerja berikutnya.</li>
<li>SLA pemrosesan order adalah 1 x 24 jam sejak data order lengkap diterima Pihak Pertama, dengan tetap memperhatikan ketersediaan stok, kelengkapan data, ketersediaan kurir, dan kondisi operasional Gudang.</li>
<li>Standar packing dapat menggunakan polymailer, bubble wrap, lakban bening, dus/kardus, atau material lain sesuai jenis produk dan kesepakatan Para Pihak. Material, branding, sisipan promosi, atau packing khusus menjadi biaya dan tanggung jawab Seller kecuali disepakati lain.</li>
<li>Untuk pengiriman cashless, input resi dilakukan oleh Seller. Untuk pengiriman regular/manual, input resi dapat dilakukan oleh Pihak Pertama berdasarkan data yang diberikan Seller.</li>
<li>Pihak Pertama tidak bertanggung jawab atas keterlambatan, kerusakan, kehilangan, penalti marketplace, komplain pelanggan, atau kerugian lain yang disebabkan oleh kesalahan data Seller, kendala marketplace, kurir/3PL, atau keadaan di luar kendali Pihak Pertama.</li>
</ol>

<h2>PASAL 6<br>HARGA, RATE CARD, INVOICE, DAN PEMBAYARAN</h2>
<ol>
<li>Para Pihak sepakat bahwa biaya atas layanan fulfillment, storage, inbound, outbound, picking, packing, labeling, retur, stock opname, dan/atau layanan lainnya bersifat fleksibel dan mengikuti Lampiran Komersial, Rate Card, Quotation, invoice, purchase order, email, pesan tertulis, atau dokumen tertulis lain yang disepakati Para Pihak.</li>
<li>Rate Card Pihak Pertama merupakan daftar harga umum dan dapat berbeda untuk setiap Seller berdasarkan volume, jenis barang, lokasi Gudang, tingkat kesulitan operasional, kebutuhan layanan, komitmen minimum, promo, atau kesepakatan komersial khusus.</li>
<li>Apabila terdapat harga khusus, diskon, paket layanan, minimum charge, Commitment Fee, atau skema pembayaran tertentu, maka kesepakatan tersebut wajib dituangkan secara tertulis dan berlaku mengikat serta mengesampingkan Rate Card umum sepanjang mengenai hal yang khusus disepakati.</li>
<li>Apabila terdapat layanan yang digunakan Seller tetapi belum tercantum dalam Lampiran Komersial, Pihak Pertama berhak mengenakan biaya berdasarkan Rate Card yang berlaku atau biaya wajar yang diberitahukan kepada Seller.</li>
<li>Pihak Pertama menerbitkan invoice pada bulan berikutnya atas layanan yang telah digunakan. Seller wajib membayar paling lambat {{top_hari}} Hari Kerja sejak invoice diterima.</li>
<li>Apabila Seller terlambat membayar, Pihak Pertama berhak menunda inbound, outbound, retur, laporan tambahan, dan/atau menahan barang sampai seluruh tagihan dilunasi. Penundaan tersebut tidak dianggap sebagai wanprestasi Pihak Pertama.</li>
<li>Atas setiap keterlambatan pembayaran, Seller dikenakan denda sebesar 0,1% (nol koma satu persen) per hari keterlambatan dari jumlah tagihan yang belum dibayar, dengan total denda paling banyak 10% (sepuluh persen) dari jumlah tagihan tersebut, kecuali ditentukan lain dalam Lampiran Komersial. Denda tidak menghapus kewajiban Seller untuk melunasi pokok tagihan.</li>
<li>Segala akibat dari penundaan layanan karena keterlambatan pembayaran, termasuk keterlambatan pengiriman, komplain pelanggan, penalti marketplace, atau kerugian bisnis Seller, menjadi tanggung jawab Seller.</li>
</ol>

<h2>PASAL 7<br>HAK DAN KEWAJIBAN PIHAK PERTAMA</h2>
<ol>
<li>Pihak Pertama berhak menerima pembayaran atas seluruh layanan, Commitment Fee, biaya tambahan, denda, biaya exit, dan biaya lain yang timbul berdasarkan Perjanjian ini.</li>
<li>Pihak Pertama berhak menentukan SOP, tata letak barang, metode penyimpanan, alur inbound/outbound, jadwal operasional, dan prosedur keamanan Gudang.</li>
<li>Pihak Pertama berhak menolak, memisahkan, menahan, atau meminta Seller menarik barang yang tidak sesuai dokumen, rusak, berbahaya, terlarang, tanpa legalitas yang cukup, atau berisiko terhadap Gudang.</li>
<li>Pihak Pertama berkewajiban menyediakan layanan sesuai ruang lingkup Perjanjian, menjaga keamanan Gudang secara wajar, melakukan pencatatan stok berdasarkan data inbound/outbound/retur, dan memproses order sesuai SLA sepanjang data lengkap dan tidak ada tunggakan pembayaran.</li>
<li>Pihak Pertama bertanggung jawab secara terbatas atas kehilangan, kerusakan, atau salah kirim yang terbukti secara langsung disebabkan oleh kelalaian Pihak Pertama selama barang berada dalam penguasaan Pihak Pertama.</li>
</ol>

<h2>PASAL 8<br>HAK DAN KEWAJIBAN SELLER</h2>
<ol>
<li>Seller berhak menggunakan jasa fulfillment dan space Gudang sesuai Perjanjian ini, memperoleh pemrosesan order sesuai SLA, menerima informasi stok secara wajar, dan mengajukan klaim sesuai ketentuan Perjanjian.</li>
<li>Seller wajib memastikan seluruh barang legal, sah, tidak melanggar hukum, dan merupakan milik atau berada dalam penguasaan sah Seller.</li>
<li>Seller wajib memberikan data barang, data order, data penerima, dokumen inbound, dokumen legalitas, serta instruksi pengiriman secara benar, lengkap, dan akurat.</li>
<li>Seller wajib membayar seluruh tagihan tepat waktu serta menanggung biaya pengiriman barang ke Gudang, biaya packing khusus, biaya retur, biaya exit, dan biaya lain yang disepakati.</li>
<li>Seller bertanggung jawab penuh atas legalitas, izin edar, label, SNI, BPOM, sertifikasi halal, kualitas, spesifikasi, dan klaim pihak ketiga terkait barang Seller.</li>
<li>Seller wajib membebaskan dan mengganti kerugian Pihak Pertama dari seluruh tuntutan, sanksi, denda, biaya hukum, biaya konsultan, dan kerugian lain yang timbul akibat barang Seller, pelanggaran hukum, atau kesalahan data/instruksi Seller.</li>
</ol>

<h2>PASAL 9<br>BARANG TERLARANG DAN LEGALITAS</h2>
<ol>
<li>Seller dilarang mengirim, menyimpan, menitipkan, atau meminta Pihak Pertama memproses Barang Terlarang.</li>
<li>Barang Terlarang meliputi barang ilegal, barang hasil tindak pidana, narkotika/psikotropika, senjata, bahan peledak, barang mudah terbakar, alkohol tanpa izin, uang tunai/surat berharga, barang pornografi, hewan hidup, barang palsu, barang tanpa izin edar, barang wajib SNI tanpa pemenuhan SNI, makanan/minuman/kosmetik/obat tanpa BPOM apabila diwajibkan, produk yang wajib halal tetapi tidak memiliki dokumen yang dipersyaratkan, serta barang lain yang menurut Pihak Pertama berisiko terhadap keamanan atau kepatuhan hukum.</li>
<li>Pihak Pertama berhak meminta dokumen legalitas barang sewaktu-waktu. Apabila Seller tidak dapat menunjukkannya, Pihak Pertama berhak menolak, menahan, memisahkan, mengembalikan, atau meminta Seller menarik barang tersebut.</li>
<li>Segala risiko, tuntutan, pemeriksaan, penyitaan, sanksi, denda, biaya, dan kerugian akibat barang Seller menjadi tanggung jawab penuh Seller.</li>
</ol>

<h2>PASAL 10<br>STOCK OPNAME, SELISIH STOK, DAN KLAIM</h2>
<ol>
<li>Stock opname dilakukan paling sedikit 1 (satu) kali setiap bulan atau sesuai jadwal yang disepakati Para Pihak dengan memperhatikan kondisi operasional Gudang.</li>
<li>Seller dapat meminta stock opname tambahan di luar jadwal rutin dengan biaya tambahan yang ditanggung Seller.</li>
<li>Selisih stok wajib diverifikasi berdasarkan dokumen inbound, data outbound, data retur, laporan stok, foto/video apabila ada, rekaman CCTV apabila tersedia dan masih tersimpan, serta bukti pendukung lainnya.</li>
<li>Para Pihak sepakat toleransi selisih administratif sebesar maksimal 0,5% (nol koma lima persen) dari total unit stok aktif pada periode stock opname, kecuali disepakati lain secara tertulis.</li>
<li>Klaim selisih stok, kehilangan, kerusakan, atau salah kirim wajib diajukan paling lambat 7 (tujuh) Hari Kerja sejak laporan atau kejadian diketahui Seller. Klaim yang lewat waktu atau tidak didukung bukti yang cukup dapat ditolak oleh Pihak Pertama.</li>
<li>Pihak Pertama hanya bertanggung jawab atas selisih, kehilangan, kerusakan, atau salah kirim yang terbukti secara langsung disebabkan oleh kelalaian Pihak Pertama.</li>
</ol>

<h2>PASAL 11<br>KERUSAKAN, KEHILANGAN, ASURANSI, DAN BATAS TANGGUNG JAWAB</h2>
<ol>
<li>Kerja sama ini tidak termasuk fasilitas asuransi barang, kecuali disepakati lain secara tertulis. Apabila Seller menghendaki asuransi, Seller wajib mengurus dan menanggung sendiri biaya asuransi tersebut.</li>
<li>Pihak Pertama bertanggung jawab atas kehilangan barang di Gudang dan salah kirim yang terbukti secara langsung disebabkan oleh kelalaian Pihak Pertama.</li>
<li>Pihak Pertama tidak bertanggung jawab atas kerusakan/kehilangan yang disebabkan oleh kesalahan Seller, kemasan awal yang tidak layak, cacat produksi, kerusakan tersembunyi, karakteristik alami barang, kedaluwarsa, kesalahan data order, tindakan kurir/3PL, kerusakan selama pengiriman, force majeure, tindakan otoritas, atau sebab lain di luar kendali wajar Pihak Pertama.</li>
<li>Kerusakan atau kehilangan saat pengiriman oleh kurir/3PL menjadi dasar klaim Seller kepada kurir/3PL. Pihak Pertama dapat membantu menyediakan bukti penyerahan barang sepanjang tersedia, tetapi tidak wajib mengganti kerugian setelah barang diserahkan kepada kurir/3PL.</li>
<li>Apabila Pihak Pertama terbukti bertanggung jawab, nilai penggantian dibatasi sebesar nilai terendah antara harga pokok barang berdasarkan invoice pembelian yang sah, nilai barang pada dokumen inbound, atau nilai lain yang disepakati tertulis.</li>
<li>Pihak Pertama tidak bertanggung jawab atas kehilangan keuntungan, penalti marketplace, kehilangan penjualan, reputasi, kerugian tidak langsung, atau kerugian konsekuensial.</li>
</ol>

<h2>PASAL 12<br>SLOW MOVING STOCK DAN BARANG TIDAK AKTIF</h2>
<ol>
<li>Selama Commitment Fee berlaku dan dibayar tepat waktu, Pihak Pertama tidak mengenakan slow moving fee tambahan, kecuali disepakati lain secara tertulis.</li>
<li>Apabila Para Pihak menyepakati skema tanpa Commitment Fee atau minimum fee lain, barang dapat dikategorikan sebagai Slow Moving Stock apabila dalam 3 (tiga) bulan terakhir outbound tidak mencapai 100 pcs atau tidak mencapai komitmen minimum yang disepakati.</li>
<li>Terhadap Slow Moving Stock, Pihak Pertama berhak meminta rencana penjualan atau penarikan barang, mengenakan slow moving fee, memindahkan barang ke area lain, menolak inbound tambahan, atau meminta Seller menarik sebagian/seluruh barang.</li>
<li>Barang rusak, kedaluwarsa, tidak layak jual, tidak legal, atau mengganggu operasional Gudang dapat diminta untuk segera ditarik oleh Seller meskipun belum memenuhi kategori Slow Moving Stock.</li>
</ol>

<h2>PASAL 13<br>PENGAKHIRAN DAN PENARIKAN BARANG</h2>
<ol>
<li>Perjanjian berakhir karena jangka waktu berakhir, kesepakatan tertulis Para Pihak, wanprestasi, keterlambatan pembayaran, pelanggaran legalitas barang, pengiriman Barang Terlarang, atau alasan lain yang diatur dalam Perjanjian.</li>
<li>Apabila Seller mengakhiri Perjanjian sebelum masa kontrak berakhir, Seller wajib membayar seluruh tagihan, biaya yang telah timbul, Commitment Fee yang tersisa sampai akhir masa kontrak, biaya exit, biaya penarikan barang, dan biaya lain yang menjadi kewajiban Seller.</li>
<li>Setelah Perjanjian berakhir atau tidak diperpanjang, Seller wajib mengambil seluruh barang paling lambat 1 (satu) bulan sejak tanggal berakhirnya Perjanjian.</li>
<li>Biaya exit/penarikan barang ditetapkan sebesar 50% (lima puluh persen) dari biaya outbound yang berlaku untuk setiap barang yang ditarik dari Gudang.</li>
<li>Pihak Pertama berhak menahan barang Seller sampai seluruh kewajiban pembayaran Seller lunas.</li>
<li>Apabila Seller tidak mengambil barang dalam jangka waktu yang ditentukan, Pihak Pertama berhak mengenakan biaya penyimpanan tambahan, memindahkan barang dengan biaya Seller, mengembalikan barang dengan biaya Seller, dan/atau mengambil langkah hukum yang diperlukan.</li>
<li>Apabila setelah lewat 30 (tiga puluh) Hari Kalender sejak batas waktu penarikan barang sebagaimana dimaksud dalam ayat 3 Pasal ini, Seller tetap tidak menarik seluruh atau sebagian barang dari Gudang, maka setelah Pihak Pertama memberikan pemberitahuan tertulis terakhir kepada Seller sesuai Pasal 18, Pihak Pertama berhak untuk memindahkan, mengembalikan, membuang, memusnahkan, menyerahkan kepada pihak berwenang, dan/atau mengambil tindakan lain yang dianggap perlu terhadap barang tersebut. Seluruh biaya, risiko, tuntutan, klaim, kerugian, dan/atau akibat hukum yang timbul dari tindakan tersebut menjadi tanggung jawab Seller sepenuhnya, dan Seller dengan ini membebaskan Pihak Pertama dari segala klaim, tuntutan, ganti rugi, dan/atau keberatan dalam bentuk apa pun, sepanjang Pihak Pertama telah memberikan pemberitahuan tertulis terakhir sebagaimana dimaksud dalam ayat ini.</li>
</ol>

<h2>PASAL 14<br>KERAHASIAAN, HUBUNGAN PARA PIHAK, DAN PENGALIHAN</h2>
<ol>
<li>Para Pihak wajib menjaga kerahasiaan informasi bisnis, data pelanggan, data order, harga, Rate Card, SOP, dokumen, dan informasi lain yang diperoleh selama pelaksanaan Perjanjian.</li>
<li>Pihak Pertama berhak menggunakan data Seller sepanjang diperlukan untuk pelaksanaan fulfillment, pencatatan stok, pemrosesan order, penagihan, penyelesaian klaim, dan kepentingan operasional Gudang.</li>
<li>Perjanjian ini tidak menimbulkan hubungan kerja, keagenan, joint venture, waralaba, distributor eksklusif, atau hubungan hukum lain selain kerja sama jasa fulfillment dan penggunaan space Gudang.</li>
<li>Seller tidak boleh mengalihkan hak dan/atau kewajibannya kepada pihak lain tanpa persetujuan tertulis Pihak Pertama.</li>
<li>Pihak Pertama dapat menggunakan karyawan, vendor, subkontraktor, kurir, 3PL, atau pihak pendukung lain untuk melaksanakan layanan dengan tetap memperhatikan batas tanggung jawab dalam Perjanjian ini.</li>
</ol>

<h2>PASAL 15<br>FORCE MAJEURE</h2>
<ol>
<li>Force Majeure adalah keadaan di luar kendali wajar Para Pihak, termasuk bencana alam, kebakaran besar, banjir, gempa bumi, perang, huru-hara, wabah, kebijakan pemerintah, gangguan listrik besar, gangguan sistem logistik, atau keadaan lain yang menghambat pelaksanaan kewajiban.</li>
<li>Pihak yang mengalami Force Majeure wajib memberitahukan secara tertulis paling lambat 7 (tujuh) Hari Kalender sejak kejadian tersebut.</li>
<li>Kewajiban yang terhambat karena Force Majeure ditangguhkan selama keadaan tersebut berlangsung, namun Force Majeure tidak membebaskan Seller dari kewajiban pembayaran yang telah jatuh tempo.</li>
<li>Apabila Force Majeure berlangsung lebih dari 30 (tiga puluh) Hari Kalender, Para Pihak akan bermusyawarah untuk menentukan kelanjutan Perjanjian.</li>
</ol>

<h2>PASAL 16<br>WANPRESTASI DAN SANKSI</h2>
<ol>
<li>Seller dianggap wanprestasi apabila terlambat membayar, tidak membayar Commitment Fee, memberikan data tidak benar, mengirim Barang Terlarang, tidak memenuhi legalitas barang, tidak mengambil barang setelah Perjanjian berakhir, melanggar SOP, atau tidak memenuhi kewajiban berdasarkan Perjanjian ini.</li>
<li>Apabila Seller wanprestasi, Pihak Pertama berhak menunda layanan, menahan barang, mengenakan denda sebagaimana diatur dalam Pasal 6 dan Lampiran Komersial, meminta pelunasan seluruh tagihan, meminta ganti rugi, mengakhiri Perjanjian secara sepihak, dan/atau mengambil tindakan hukum.</li>
<li>Pihak Pertama dianggap wanprestasi apabila terbukti tidak melaksanakan kewajiban materialnya dan tidak memperbaiki pelanggaran tersebut dalam waktu 14 (empat belas) Hari Kalender sejak menerima teguran tertulis dari Seller.</li>
<li>Para Pihak sepakat mengesampingkan Pasal 1266 dan Pasal 1267 Kitab Undang-Undang Hukum Perdata sepanjang diperlukan agar pengakhiran Perjanjian karena wanprestasi dapat dilakukan tanpa putusan pengadilan terlebih dahulu.</li>
</ol>

<h2>PASAL 17<br>HUKUM YANG BERLAKU DAN PENYELESAIAN PERSELISIHAN</h2>
<ol>
<li>Perjanjian ini diatur dan ditafsirkan berdasarkan hukum Negara Republik Indonesia.</li>
<li>Setiap perselisihan akan diselesaikan terlebih dahulu secara musyawarah untuk mufakat dalam waktu 30 (tiga puluh) Hari Kalender sejak salah satu Pihak menyampaikan pemberitahuan tertulis mengenai perselisihan.</li>
<li>Apabila musyawarah tidak mencapai kesepakatan, Para Pihak sepakat menyelesaikan perselisihan melalui Pengadilan Negeri Jayapura.</li>
<li>Setiap perubahan Perjanjian hanya berlaku apabila dibuat secara tertulis dan disepakati Para Pihak. Lampiran, Addendum, Rate Card, Quotation, invoice, purchase order, email, atau kesepakatan tertulis lain yang disetujui Para Pihak merupakan bagian tidak terpisahkan dari Perjanjian ini.</li>
</ol>

<h2>PASAL 18<br>PEMBERITAHUAN</h2>
<ol>
<li>Setiap pemberitahuan, teguran, tagihan, permintaan, atau komunikasi lain yang disyaratkan secara tertulis berdasarkan Perjanjian ini wajib disampaikan melalui surat, email, dan/atau pesan WhatsApp ke alamat dan kontak resmi Para Pihak sebagaimana tercantum dalam Pasal ini.</li>
<li>Alamat dan kontak resmi Pihak Pertama: alamat sebagaimana tercantum pada bagian awal Perjanjian ini, email {{kailo_email}}, dan nomor WhatsApp {{kailo_telepon}}.</li>
<li>Alamat dan kontak resmi Pihak Kedua: alamat sebagaimana tercantum pada bagian awal Perjanjian ini, email {{klien_email}}, dan nomor WhatsApp {{klien_telepon}}.</li>
<li>Pemberitahuan dianggap telah diterima: (a) apabila dikirim melalui email atau WhatsApp, pada saat pesan berhasil terkirim ke kontak resmi Pihak penerima, yang dibuktikan dengan riwayat pengiriman; atau (b) apabila dikirim melalui surat, pada tanggal tanda terima, atau 7 (tujuh) Hari Kalender sejak dikirim melalui pos tercatat atau kurir ke alamat Pihak penerima, mana yang lebih dahulu.</li>
<li>Setiap perubahan alamat atau kontak resmi wajib diberitahukan secara tertulis kepada Pihak lainnya paling lambat 3 (tiga) Hari Kerja sejak perubahan. Selama perubahan belum diberitahukan, pemberitahuan yang dikirim ke alamat atau kontak lama tetap dianggap sah dan telah diterima.</li>
</ol>

<h2>PASAL 19<br>PENUTUP</h2>
<ol>
<li>Perjanjian ini merupakan keseluruhan kesepakatan Para Pihak dan menggantikan seluruh pembicaraan atau kesepakatan sebelumnya mengenai pokok Perjanjian ini.</li>
<li>Apabila terdapat ketentuan yang tidak sah atau tidak dapat dilaksanakan, ketentuan lainnya tetap berlaku dan mengikat.</li>
<li>Perjanjian ini ditandatangani secara elektronik oleh Para Pihak dan dibubuhi meterai elektronik. Dokumen elektronik Perjanjian ini beserta hasil cetaknya merupakan alat bukti hukum yang sah sesuai Undang-Undang Informasi dan Transaksi Elektronik beserta perubahannya.</li>
<li>Perjanjian ini dibuat dalam bentuk dokumen elektronik yang dapat diunduh dan disimpan oleh masing-masing Pihak, dan setiap salinannya memiliki kekuatan hukum yang sama.</li>
</ol>
<p>Demikian Perjanjian ini dibuat dan ditandatangani oleh Para Pihak dalam keadaan sadar, tanpa paksaan, kekhilafan, atau penipuan dari pihak mana pun.</p>

{{blok_tanda_tangan}}

<div class="kpks-lampiran">
<h2>LAMPIRAN I<br>KESEPAKATAN KOMERSIAL AWAL</h2>
{{biaya}}
{{ketentuan_khusus_lampiran}}
</div>

<div class="kpks-lampiran">
<h2>LAMPIRAN II<br>RINGKASAN OPERASIONAL DAN SLA</h2>
<table class="kpks-rate"><tr><th style="width:30%">Uraian</th><th>Ketentuan</th></tr><tr><td>Layanan</td><td>Inbound, cek fisik luar, shelving, storage, picking, packing, labeling, retur, stock opname, outbound</td></tr><tr><td>Hari dan jam operasional</td><td>Senin–Sabtu, pukul 09.00–17.00 WIT, kecuali hari libur nasional dan cuti bersama</td></tr><tr><td>Cut-off order</td><td>14.00 WIT (setara 13.00 WITA / 12.00 WIB)</td></tr><tr><td>SLA order</td><td>1 x 24 jam sejak data lengkap diterima, dengan memperhatikan cut-off dan kondisi operasional</td></tr><tr><td>Packing standar</td><td>Polymailer, bubble wrap, lakban bening, dus/kardus, atau sesuai deal dan jenis produk</td></tr><tr><td>Kurir/3PL</td><td>Menyesuaikan kebutuhan Seller sepanjang tersedia di wilayah Gudang</td></tr><tr><td>Input resi</td><td>Cashless oleh Seller; regular/manual oleh Pihak Gudang kecuali disepakati lain</td></tr><tr><td>Stock opname</td><td>Minimal 1 kali per bulan atau sesuai jadwal yang disepakati</td></tr><tr><td>Barang terlarang</td><td>Barang ilegal, barang tanpa izin, barang wajib SNI/BPOM/halal yang tidak memenuhi ketentuan, barang berbahaya, dan barang lain yang dilarang Perjanjian</td></tr><tr><td>Penarikan barang</td><td>Barang wajib ditarik maksimal 1 bulan sejak Perjanjian berakhir/tidak diperpanjang; apabila lewat 30 Hari Kalender dari batas penarikan dan setelah pemberitahuan tertulis terakhir, Pihak Gudang berhak memusnahkan barang dengan biaya dan risiko Seller.</td></tr></table>
</div>
HTML;
