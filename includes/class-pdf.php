<?php
defined( 'ABSPATH' ) || exit;

use Dompdf\Dompdf;
use Dompdf\Options;

class Kailo_PKS_PDF {

	public static function init() {}

	private static function load() {
		if ( ! class_exists( '\Dompdf\Dompdf' ) ) {
			require_once KAILO_PKS_DIR . 'lib/vendor/autoload.php';
		}
	}

	/** Letterhead images as data URIs: [header, footer] or [] when disabled. */
	public static function letterhead() {
		if ( ! Kailo_PKS_Settings::get( 'letterhead' ) ) {
			return array();
		}
		$out = array();
		foreach ( array( 'header', 'footer' ) as $part ) {
			$custom = (string) Kailo_PKS_Settings::get( 'letterhead_' . $part . '_id' );
			$path   = $custom ? get_attached_file( (int) $custom ) : '';
			if ( ! $path || ! is_readable( $path ) ) {
				$path = KAILO_PKS_DIR . 'assets/letterhead-' . $part . '.png';
			}
			$type         = wp_check_filetype( $path );
			$out[ $part ] = 'data:' . ( $type['type'] ?: 'image/png' ) . ';base64,' . base64_encode( file_get_contents( $path ) ); // phpcs:ignore
		}
		return $out;
	}

	public static function filename( $id, $suffix = '' ) {
		$num = sanitize_file_name( str_replace( '/', '-', Kailo_PKS_Helpers::get( $id, 'contract_number', 'PKS-' . $id ) ) );
		$co  = sanitize_file_name( Kailo_PKS_Helpers::get( $id, 'client_company', '' ) );
		return trim( 'PKS ' . $co . ' ' . $num . ( $suffix ? ' ' . $suffix : '' ) ) . '.pdf';
	}

	public static function html( $id ) {
		$lh      = self::letterhead();
		$status  = Kailo_PKS_Helpers::status( $id );
		$signed  = in_array( $status, array( 'client_signed', 'signed', 'final' ), true );
		$doc     = Kailo_PKS_Template::document( $id, ! $signed );
		$draft   = ! in_array( $status, array( 'signed', 'final' ), true );
		$css     = Kailo_PKS_Template::css() . '
@page{margin:' . ( $lh ? '3.6cm 2.2cm 2.9cm 2.5cm' : '2.2cm 2.2cm 2cm 2.5cm' ) . '}
.kpks-lh-top{position:fixed;top:-3.6cm;left:-2.5cm;width:21cm}
.kpks-lh-bot{position:fixed;bottom:-2.9cm;left:-2.5cm;width:21cm}
.kpks-lh-top img,.kpks-lh-bot img{width:21cm;display:block}
body{margin:0}
.kpks-footer{position:fixed;bottom:' . ( $lh ? '-1.15cm' : '-1.2cm' ) . ';left:0;right:0;font-family:"DejaVu Sans",sans-serif;font-size:8px;color:#777;text-align:center}
.kpks-watermark{position:fixed;top:40%;left:0;right:0;text-align:center;font-family:"DejaVu Sans",sans-serif;font-size:90px;color:rgba(200,0,0,.08);transform:rotate(-30deg)}
.kpks-audit{page-break-before:always;font-family:"DejaVu Sans",sans-serif;font-size:9.5px}
.kpks-audit h2{font-size:12px;text-align:left}
.kpks-audit table{width:100%;border-collapse:collapse;margin-bottom:10px}
.kpks-audit td{border:1px solid #ccc;padding:4px 6px;vertical-align:top}
.kpks-audit td:first-child{width:32%;background:#f5f5f5}
.kpks-audit code{font-family:"DejaVu Sans",sans-serif;font-size:8px;word-break:break-all}
';
		$footer = '<div class="kpks-footer">PKS No. ' . esc_html( Kailo_PKS_Helpers::get( $id, 'contract_number' ) ) . ' · ' . esc_html( Kailo_PKS_Settings::get( 'kailo_legal_name' ) ) . ' – ' . esc_html( Kailo_PKS_Helpers::get( $id, 'client_company' ) ) . '</div>';
		$wm     = $draft ? '<div class="kpks-watermark">DRAF</div>' : '';
		$lhtml  = $lh ? '<div class="kpks-lh-top"><img src="' . $lh['header'] . '"></div><div class="kpks-lh-bot"><img src="' . $lh['footer'] . '"></div>' : '';
		return '<!DOCTYPE html><html><head><meta charset="utf-8"><style>' . $css . '</style></head><body>' . $lhtml . $footer . $wm . $doc . ( $signed ? self::audit_page( $id ) : '' ) . '</body></html>';
	}

	private static function audit_page( $id ) {
		$g   = function ( $k ) use ( $id ) {
			return Kailo_PKS_Helpers::get( $id, $k );
		};
		$row = function ( $l, $v ) {
			return '<tr><td>' . esc_html( $l ) . '</td><td>' . $v . '</td></tr>';
		};
		$h  = '<div class="kpks-audit"><h2>Lembar Informasi Penandatanganan Elektronik</h2>';
		$h .= '<p>Lembar ini merupakan bagian tidak terpisahkan dari PKS Nomor ' . esc_html( $g( 'contract_number' ) ) . ' dan mencatat bukti penandatanganan elektronik.</p>';
		$h .= '<table>';
		$h .= $row( 'Pihak Kedua – penanda tangan', esc_html( $g( 'client_signed_name' ) . ' (' . $g( 'client_pic_title' ) . ', ' . $g( 'client_company' ) . ')' ) );
		$h .= $row( 'Waktu tanda tangan', esc_html( mysql2date( 'd-m-Y H:i:s', $g( 'client_signed_at' ) ) . ' ' . Kailo_PKS_Helpers::tz_label() ) );
		$h .= $row( 'Alamat IP', esc_html( $g( 'client_sign_ip' ) ) );
		$h .= $row( 'Perangkat / browser', esc_html( $g( 'client_sign_ua' ) ) );
		$h .= $row( 'Verifikasi email (OTP)', $g( 'client_otp_verified' ) ? esc_html( $g( 'client_otp_verified' ) ) . ' – terverifikasi' : 'Tidak digunakan' );
		$h .= '</table>';
		if ( $g( 'kailo_signed_at' ) ) {
			$h .= '<table>';
			$h .= $row( 'Pihak Pertama – penanda tangan', esc_html( Kailo_PKS_Settings::get( 'kailo_rep_name' ) . ' (' . Kailo_PKS_Settings::get( 'kailo_rep_title' ) . ', ' . Kailo_PKS_Settings::get( 'kailo_legal_name' ) . ')' ) );
			$h .= $row( 'Waktu tanda tangan', esc_html( mysql2date( 'd-m-Y H:i:s', $g( 'kailo_signed_at' ) ) . ' ' . Kailo_PKS_Helpers::tz_label() ) );
			$h .= $row( 'Akun', esc_html( $g( 'kailo_signed_by' ) ) );
			$h .= '</table>';
		}
		$h .= '<table>' . $row( 'Sidik digital dokumen (SHA-256)', '<code>' . esc_html( $g( 'doc_hash' ) ) . '</code>' ) . '</table>';
		$h .= '<p>Tanda tangan elektronik ini dibuat sesuai Pasal 11 UU No. 11 Tahun 2008 tentang Informasi dan Transaksi Elektronik beserta perubahannya. Meterai elektronik dibubuhkan melalui distributor resmi Peruri.</p>';
		return $h . '</div>';
	}

	public static function render( $id ) {
		self::load();
		$cache = Kailo_PKS_Helpers::storage_dir() . '/font-cache';
		if ( ! is_dir( $cache ) ) {
			wp_mkdir_p( $cache );
		}
		$opt = new Options();
		$opt->set( 'isRemoteEnabled', false );
		$opt->set( 'isPhpEnabled', false );
		$opt->set( 'defaultFont', 'DejaVu Serif' );
		$opt->set( 'fontCache', $cache );
		$opt->set( 'tempDir', get_temp_dir() );
		$opt->set( 'chroot', array( KAILO_PKS_DIR ) );
		$pdf = new Dompdf( $opt );
		$pdf->loadHtml( self::html( $id ), 'UTF-8' );
		$pdf->setPaper( 'A4', 'portrait' );
		$pdf->render();
		$canvas = $pdf->getCanvas();
		$canvas->page_text( 520, self::letterhead() ? 783 : 815, 'Hal. {PAGE_NUM}/{PAGE_COUNT}', $pdf->getFontMetrics()->getFont( 'DejaVu Sans' ), 7, array( 0.45, 0.45, 0.45 ) );
		return $pdf->output();
	}

	public static function stream( $id ) {
		$bytes  = self::render( $id );
		$status = Kailo_PKS_Helpers::status( $id );
		$suffix = in_array( $status, array( 'signed', 'final' ), true ) ? 'signed' : ( 'client_signed' === $status ? 'signed-client' : 'draft' );
		self::send( $bytes, self::filename( $id, $suffix ) );
	}

	public static function stream_stamped( $id ) {
		$file = Kailo_PKS_Helpers::get( $id, 'stamped_file' );
		$path = Kailo_PKS_Helpers::storage_dir() . '/' . basename( (string) $file );
		if ( ! $file || ! is_readable( $path ) ) {
			wp_die( 'File not found.' );
		}
		self::send( file_get_contents( $path ), self::filename( $id, 'e-Meterai' ) ); // phpcs:ignore
	}

	private static function send( $bytes, $name ) {
		while ( ob_get_level() ) {
			ob_end_clean();
		}
		nocache_headers();
		header( 'Content-Type: application/pdf' );
		header( 'Content-Disposition: inline; filename="' . str_replace( '"', '', $name ) . '"' );
		header( 'Content-Length: ' . strlen( $bytes ) );
		header( 'X-Robots-Tag: noindex', true );
		echo $bytes; // phpcs:ignore
		exit;
	}
}
