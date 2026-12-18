<?php
defined( 'ABSPATH' ) || exit;

class Kailo_PKS_Template {

	public static function placeholder_help() {
		return array(
			'nomor_pks'               => 'Nomor PKS',
			'tanggal_pks'             => 'Tanggal PKS, mis. 18 Desember 2026',
			'tanggal_pks_panjang'     => 'Tanggal PKS gaya akta: Jumat, tanggal delapan belas bulan Desember tahun dua ribu dua puluh enam (18-12-2026)',
			'kota'                    => 'Kota penandatanganan',
			'kailo_nama'              => 'Nama resmi Kailo',
			'kailo_alamat'            => 'Alamat Kailo',
			'kailo_wakil_nama'        => 'Nama penanda tangan Kailo',
			'kailo_wakil_jabatan'     => 'Jabatan penanda tangan Kailo',
			'kailo_telepon'           => 'Telepon Kailo',
			'kailo_email'             => 'Email Kailo',
			'kailo_npwp'              => 'NPWP Kailo',
			'klien_nama'              => 'Nama perusahaan/usaha klien',
			'klien_bentuk_usaha'      => 'Bentuk usaha klien (PT/CV/…)',
			'klien_alamat'            => 'Alamat klien',
			'klien_npwp'              => 'NPWP klien',
			'klien_nib'               => 'NIB klien',
			'klien_wakil_nama'        => 'Nama penanda tangan klien',
			'klien_wakil_jabatan'     => 'Jabatan penanda tangan klien',
			'klien_ktp'               => 'No. KTP penanda tangan klien',
			'klien_telepon'           => 'Telepon klien',
			'klien_email'             => 'Email klien',
			'klien_bank'              => 'Bank klien',
			'klien_rekening'          => 'No. rekening klien',
			'klien_rekening_nama'     => 'Atas nama rekening klien',
			'tanggal_mulai'           => 'Tanggal mulai berlaku',
			'tanggal_berakhir'        => 'Tanggal berakhir',
			'durasi_bulan'            => 'Durasi (angka bulan)',
			'durasi_bulan_terbilang'  => 'Durasi terbilang, mis. dua belas',
			'hari_pemberitahuan'      => 'Hari pemberitahuan pengakhiran/non-perpanjangan',
			'klausul_perpanjangan'    => 'Kalimat perpanjangan otomatis / tidak otomatis',
			'ruang_lingkup'           => 'Ruang lingkup layanan',
			'biaya'                   => 'Biaya / tarif',
			'ketentuan_pembayaran'    => 'Ketentuan pembayaran',
			'ketentuan_khusus'        => 'Ketentuan khusus',
			'blok_tanda_tangan'       => 'Kota & tanggal + blok tanda tangan + kotak e-Meterai',
		);
	}

	/**
	 * Build placeholder => value map. Values are HTML-safe.
	 * @param bool $mark_missing highlight empty required values (preview).
	 */
	public static function values( $post_id, $mark_missing = true ) {
		$s = Kailo_PKS_Settings::all();
		$g = function ( $k ) use ( $post_id ) {
			return Kailo_PKS_Helpers::get( $post_id, $k );
		};

		$months    = Kailo_PKS_Helpers::duration_months( $g( 'start_date' ), $g( 'end_date' ) );
		$notice    = (int) $g( 'notice_days' ) ?: 30;
		$renew     = $g( 'auto_renew' )
			? sprintf( 'Perjanjian ini akan diperpanjang secara otomatis untuk jangka waktu yang sama apabila tidak ada pemberitahuan tertulis dari salah satu Pihak selambat-lambatnya %d (%s) hari sebelum tanggal berakhirnya Perjanjian.', $notice, Kailo_PKS_Helpers::terbilang( $notice ) )
			: sprintf( 'Perjanjian ini dapat diperpanjang berdasarkan kesepakatan tertulis Para Pihak yang diajukan selambat-lambatnya %d (%s) hari sebelum tanggal berakhirnya Perjanjian.', $notice, Kailo_PKS_Helpers::terbilang( $notice ) );

		$plain = array(
			'nomor_pks'              => $g( 'contract_number' ),
			'tanggal_pks'            => Kailo_PKS_Helpers::date_id( $g( 'contract_date' ) ),
			'tanggal_pks_panjang'    => Kailo_PKS_Helpers::date_long_id( $g( 'contract_date' ) ),
			'kota'                   => $s['city'],
			'kailo_nama'             => $s['kailo_legal_name'],
			'kailo_alamat'           => $s['kailo_address'],
			'kailo_wakil_nama'       => $s['kailo_rep_name'],
			'kailo_wakil_jabatan'    => $s['kailo_rep_title'],
			'kailo_telepon'          => $s['kailo_phone'],
			'kailo_email'            => $s['kailo_email'],
			'kailo_npwp'             => $s['kailo_npwp'],
			'klien_nama'             => $g( 'client_company' ),
			'klien_bentuk_usaha'     => $g( 'client_entity' ),
			'klien_alamat'           => $g( 'client_address' ),
			'klien_npwp'             => $g( 'client_npwp' ) ?: '-',
			'klien_nib'              => $g( 'client_nib' ) ?: '-',
			'klien_wakil_nama'       => $g( 'client_pic_name' ),
			'klien_wakil_jabatan'    => $g( 'client_pic_title' ),
			'klien_ktp'              => $g( 'client_id_number' ) ?: '-',
			'klien_telepon'          => $g( 'client_phone' ),
			'klien_email'            => $g( 'client_email' ),
			'klien_bank'             => $g( 'client_bank_name' ) ?: '-',
			'klien_rekening'         => $g( 'client_bank_account' ) ?: '-',
			'klien_rekening_nama'    => $g( 'client_bank_holder' ) ?: '-',
			'tanggal_mulai'          => Kailo_PKS_Helpers::date_id( $g( 'start_date' ) ),
			'tanggal_berakhir'       => Kailo_PKS_Helpers::date_id( $g( 'end_date' ) ),
			'durasi_bulan'           => $months ? (string) $months : '',
			'durasi_bulan_terbilang' => $months ? Kailo_PKS_Helpers::terbilang( $months ) : '',
			'hari_pemberitahuan'     => (string) $notice,
			'klausul_perpanjangan'   => $renew,
		);

		$out = array();
		foreach ( $plain as $k => $v ) {
			$v = (string) $v;
			if ( '' === trim( $v ) && $mark_missing ) {
				$help      = self::placeholder_help();
				$out[ $k ] = '<span class="kpks-missing">[' . esc_html( $help[ $k ] ?? $k ) . ']</span>';
			} else {
				$out[ $k ] = nl2br( esc_html( $v ) );
			}
		}

		// Rich text blocks entered by Kailo.
		foreach ( array(
			'ruang_lingkup'        => 'service_scope',
			'biaya'                => 'fees',
			'ketentuan_pembayaran' => 'payment_terms',
			'ketentuan_khusus'     => 'special_terms',
		) as $ph => $key ) {
			$v = trim( (string) $g( $key ) );
			if ( '' === $v ) {
				$out[ $ph ] = ( $mark_missing && 'ketentuan_khusus' !== $ph ) ? '<span class="kpks-missing">[' . esc_html( self::placeholder_help()[ $ph ] ) . ']</span>' : '-';
			} else {
				$out[ $ph ] = wpautop( wp_kses_post( $v ) );
			}
		}
		return $out;
	}

	/** Render the PKS body (without wrapper). */
	public static function render_body( $post_id, $mark_missing = true ) {
		$tpl  = Kailo_PKS_Settings::get( 'template' );
		$vals = self::values( $post_id, $mark_missing );
		if ( false === strpos( $tpl, '{{blok_tanda_tangan}}' ) ) {
			$tpl .= "\n{{blok_tanda_tangan}}";
		}
		$html = preg_replace_callback( '/\{\{\s*([a-z0-9_]+)\s*\}\}/', function ( $m ) use ( $vals ) {
			if ( 'blok_tanda_tangan' === $m[1] ) {
				return '<!--KPKS_SIGNATURES-->';
			}
			return $vals[ $m[1] ] ?? $m[0];
		}, $tpl );
		return wpautop( $html );
	}

	/** Signature block. Signatures come from stored meta. */
	public static function signature_block( $post_id ) {
		$s        = Kailo_PKS_Settings::all();
		$g        = function ( $k ) use ( $post_id ) {
			return Kailo_PKS_Helpers::get( $post_id, $k );
		};
		$party    = $s['meterai_party'];
		$box      = '<div class="kpks-meterai">Tempat<br>e-Meterai<br>Rp10.000</div>';
		$cl_sig   = $g( 'client_signature' );
		$kl_sig   = $g( 'kailo_signature' );
		$cl_time  = $g( 'client_signed_at' );
		$kl_time  = $g( 'kailo_signed_at' );

		$cell = function ( $title, $org, $sig, $name, $job, $time, $meterai ) use ( $box ) {
			$h  = '<td class="kpks-sigcell">';
			$h .= '<div class="kpks-sigtitle"><strong>' . esc_html( $title ) . '</strong><br>' . esc_html( $org ) . '</div>';
			$h .= '<table class="kpks-sigarea"><tr>';
			if ( $meterai ) {
				$h .= '<td class="kpks-mcell">' . $box . '</td>';
			}
			$h .= '<td class="kpks-icell">' . ( $sig ? '<img class="kpks-sigimg" src="' . esc_attr( $sig ) . '" alt="Tanda tangan">' : '&nbsp;' ) . '</td>';
			$h .= '</tr></table>';
			$h .= '<div class="kpks-signame"><strong><u>' . ( $name ? esc_html( $name ) : '&nbsp;' ) . '</u></strong><br>' . esc_html( $job ) . '</div>';
			if ( $time ) {
				$h .= '<div class="kpks-sigmeta">Ditandatangani secara elektronik<br>' . esc_html( mysql2date( 'd-m-Y H:i', $time ) . ' ' . Kailo_PKS_Helpers::tz_label() ) . '</div>';
			}
			return $h . '</td>';
		};

		$place = trim( $s['city'] . ', ' . Kailo_PKS_Helpers::date_id( $g( 'contract_date' ) ), ', ' );
		$html  = '<div class="kpks-signatures"><p class="kpks-place">' . esc_html( $place ) . '</p><table class="kpks-sigtable"><tr>';
		$html .= $cell( 'PIHAK PERTAMA', $s['kailo_legal_name'], $kl_sig, $s['kailo_rep_name'], $s['kailo_rep_title'], $kl_time, in_array( $party, array( 'kailo', 'both' ), true ) );
		$html .= $cell( 'PIHAK KEDUA', $g( 'client_company' ), $cl_sig, $g( 'client_pic_name' ), $g( 'client_pic_title' ), $cl_time, in_array( $party, array( 'client', 'both' ), true ) );
		$html .= '</tr></table></div>';
		return $html;
	}

	/**
	 * Full document HTML (body + signatures). After the client signs, the body is frozen
	 * (snapshot) so later data edits never change what was signed.
	 */
	public static function document( $post_id, $mark_missing = true ) {
		$snapshot = Kailo_PKS_Helpers::get( $post_id, 'body_snapshot' );
		$body     = $snapshot ? $snapshot : self::render_body( $post_id, $mark_missing );
		$title    = '<div class="kpks-head"><h1>PERJANJIAN KERJA SAMA</h1><p>Nomor: ' . esc_html( Kailo_PKS_Helpers::get( $post_id, 'contract_number', '-' ) ) . '</p></div>';
		$body     = str_replace( '<!--KPKS_SIGNATURES-->', self::signature_block( $post_id ), $body );
		// wpautop may wrap the marker in <p>.
		$body = str_replace( array( '<p></p>', '<p><div', '</div></p>' ), array( '', '<div', '</div>' ), $body );
		return '<div class="kpks-doc">' . $title . $body . '</div>';
	}

	public static function css() {
		return '
.kpks-doc{font-family:"DejaVu Serif",Georgia,"Times New Roman",serif;font-size:12px;line-height:1.55;color:#111}
.kpks-doc h1,.kpks-doc h2,.kpks-doc h3{font-weight:bold;font-family:inherit;color:#111;line-height:1.35}
.kpks-doc h1{font-size:16px;text-align:center;margin:0 0 2px;letter-spacing:.5px}
.kpks-doc h2{font-size:13px;text-align:center;margin:18px 0 6px}
.kpks-doc h3{font-size:12.5px;margin:12px 0 4px}
.kpks-doc .kpks-head{text-align:center;margin-bottom:16px}
.kpks-doc .kpks-head p{margin:0;text-align:center}
.kpks-doc p{margin:0 0 8px;text-align:justify}
.kpks-doc ol,.kpks-doc ul{margin:0 0 8px 0;padding-left:22px}
.kpks-doc table{border-collapse:collapse}
.kpks-doc table.kpks-data{margin:0 0 6px}
.kpks-doc table.kpks-data td{padding:1px 6px 1px 0;vertical-align:top;border:0}
.kpks-doc table.kpks-data td:first-child{width:18px}
.kpks-doc table.kpks-data td:nth-child(2){width:92px}
.kpks-doc table.kpks-rate{width:100%}
.kpks-doc table.kpks-rate td,.kpks-doc table.kpks-rate th{border:1px solid #444;padding:4px 6px}
.kpks-missing{background:#fff3cd;color:#8a5300;padding:0 3px;border-radius:2px;font-style:italic}
.kpks-signatures{margin-top:18px;page-break-inside:avoid}
.kpks-doc p.kpks-place{text-align:left;margin-bottom:10px}
.kpks-sigtable{width:100%;table-layout:fixed}
.kpks-sigcell{width:50%;text-align:center;vertical-align:top;padding:0 8px}
.kpks-sigarea{width:100%;height:96px;margin:4px 0}
.kpks-sigarea td{height:96px;vertical-align:middle;text-align:center;padding:0}
.kpks-mcell{width:84px}
.kpks-sigimg{height:86px;width:auto;max-width:200px}
.kpks-meterai{width:76px;height:54px;border:1.5px dashed #999;color:#999;font-size:9px;line-height:1.3;padding-top:8px;text-align:center;font-family:"DejaVu Sans",Arial,sans-serif}
.kpks-sigmeta{font-size:8.5px;color:#555;margin-top:4px;font-family:"DejaVu Sans",Arial,sans-serif}
';
	}

	public static function default_template() {
		return <<<'HTML'
<p>Pada hari ini, {{tanggal_pks_panjang}}, bertempat di {{kota}}, yang bertanda tangan di bawah ini:</p>
<table class="kpks-data">
<tr><td>1.</td><td>Nama</td><td>: {{kailo_wakil_nama}}</td></tr>
<tr><td></td><td>Jabatan</td><td>: {{kailo_wakil_jabatan}}</td></tr>
<tr><td></td><td>Alamat</td><td>: {{kailo_alamat}}</td></tr>
</table>
<p>dalam hal ini bertindak untuk dan atas nama <strong>{{kailo_nama}}</strong>, selanjutnya disebut <strong>PIHAK PERTAMA</strong>.</p>
<table class="kpks-data">
<tr><td>2.</td><td>Nama</td><td>: {{klien_wakil_nama}}</td></tr>
<tr><td></td><td>Jabatan</td><td>: {{klien_wakil_jabatan}}</td></tr>
<tr><td></td><td>Alamat</td><td>: {{klien_alamat}}</td></tr>
<tr><td></td><td>NPWP / NIB</td><td>: {{klien_npwp}} / {{klien_nib}}</td></tr>
</table>
<p>dalam hal ini bertindak untuk dan atas nama <strong>{{klien_bentuk_usaha}} {{klien_nama}}</strong>, selanjutnya disebut <strong>PIHAK KEDUA</strong>.</p>
<p>PIHAK PERTAMA dan PIHAK KEDUA secara bersama-sama disebut <strong>PARA PIHAK</strong>. PARA PIHAK sepakat untuk mengikatkan diri dalam Perjanjian Kerja Sama layanan pergudangan dan fulfillment (“Perjanjian”) dengan ketentuan sebagai berikut:</p>

<h2>Pasal 1<br>Ruang Lingkup</h2>
<p>PIHAK PERTAMA menyediakan layanan pergudangan dan fulfillment bagi barang milik PIHAK KEDUA di gudang PIHAK PERTAMA di {{kota}}, meliputi:</p>
{{ruang_lingkup}}

<h2>Pasal 2<br>Jangka Waktu</h2>
<p>Perjanjian ini berlaku selama {{durasi_bulan}} ({{durasi_bulan_terbilang}}) bulan, terhitung sejak tanggal {{tanggal_mulai}} sampai dengan tanggal {{tanggal_berakhir}}. {{klausul_perpanjangan}}</p>

<h2>Pasal 3<br>Biaya Layanan</h2>
{{biaya}}

<h2>Pasal 4<br>Ketentuan Pembayaran</h2>
{{ketentuan_pembayaran}}
<p>Pembayaran oleh PIHAK PERTAMA kepada PIHAK KEDUA (apabila ada, termasuk pencairan dana COD atau pengembalian dana) dilakukan ke rekening {{klien_bank}} nomor {{klien_rekening}} atas nama {{klien_rekening_nama}}.</p>

<h2>Pasal 5<br>Hak dan Kewajiban PIHAK PERTAMA</h2>
<ol>
<li>Menyimpan, menjaga, dan menangani barang PIHAK KEDUA dengan kehati-hatian yang wajar sesuai standar operasional gudang PIHAK PERTAMA.</li>
<li>Mencatat barang masuk dan keluar serta menyediakan laporan stok kepada PIHAK KEDUA.</li>
<li>Memproses pesanan (picking, packing, dan penyerahan ke kurir) sesuai instruksi PIHAK KEDUA.</li>
<li>Menerima pembayaran biaya layanan sesuai Pasal 3 dan Pasal 4.</li>
</ol>

<h2>Pasal 6<br>Hak dan Kewajiban PIHAK KEDUA</h2>
<ol>
<li>Memberikan informasi yang benar mengenai jenis, jumlah, dan sifat barang yang dititipkan.</li>
<li>Tidak menitipkan barang yang dilarang oleh peraturan perundang-undangan, barang berbahaya, mudah terbakar, atau mudah busuk tanpa persetujuan tertulis PIHAK PERTAMA.</li>
<li>Membayar biaya layanan tepat waktu.</li>
<li>Memperoleh laporan stok dan status pesanan.</li>
</ol>

<h2>Pasal 7<br>Tanggung Jawab atas Barang</h2>
<p>PIHAK PERTAMA bertanggung jawab atas kehilangan atau kerusakan barang yang terbukti disebabkan oleh kelalaian PIHAK PERTAMA selama barang berada di gudang, dengan nilai penggantian paling tinggi sebesar harga pokok barang yang dibuktikan dengan dokumen yang sah. PIHAK PERTAMA tidak bertanggung jawab atas kerusakan akibat sifat barang itu sendiri, kemasan dari PIHAK KEDUA yang tidak layak, atau keadaan kahar.</p>

<h2>Pasal 8<br>Keadaan Kahar</h2>
<p>Tidak dipenuhinya kewajiban oleh salah satu Pihak karena keadaan kahar (force majeure), antara lain bencana alam, kebakaran, kerusuhan, gangguan keamanan, atau kebijakan pemerintah, tidak dianggap sebagai wanprestasi. Pihak yang mengalami wajib memberitahukan secara tertulis kepada Pihak lainnya selambat-lambatnya 7 (tujuh) hari sejak terjadinya keadaan kahar.</p>

<h2>Pasal 9<br>Pengakhiran</h2>
<p>Masing-masing Pihak dapat mengakhiri Perjanjian ini sebelum jangka waktunya berakhir dengan pemberitahuan tertulis selambat-lambatnya {{hari_pemberitahuan}} hari sebelumnya, dengan ketentuan seluruh kewajiban yang telah timbul wajib diselesaikan terlebih dahulu, termasuk pengambilan sisa barang oleh PIHAK KEDUA.</p>

<h2>Pasal 10<br>Ketentuan Khusus</h2>
{{ketentuan_khusus}}

<h2>Pasal 11<br>Penyelesaian Perselisihan</h2>
<p>Perselisihan yang timbul dari Perjanjian ini diselesaikan secara musyawarah untuk mufakat. Apabila tidak tercapai mufakat dalam 30 (tiga puluh) hari, PARA PIHAK sepakat menyelesaikannya melalui Pengadilan Negeri Jayapura.</p>

<h2>Pasal 12<br>Penutup</h2>
<p>Perjanjian ini dibuat dan ditandatangani secara elektronik oleh PARA PIHAK, dibubuhi meterai elektronik, dan mempunyai kekuatan hukum yang sama dengan perjanjian yang ditandatangani secara fisik sesuai Undang-Undang Informasi dan Transaksi Elektronik. Perubahan atas Perjanjian ini hanya dapat dilakukan melalui adendum tertulis yang disepakati PARA PIHAK.</p>

{{blok_tanda_tangan}}
HTML;
	}
}
