<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class LGFB_Downloader {
	private $settings;
	private $logger;

	public function __construct( LGFB_Settings $settings, LGFB_Logger $logger ) {
		$this->settings = $settings;
		$this->logger   = $logger;
	}

	public function import_from_google_css( $css_url ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return new WP_Error( 'forbidden', __( 'Keine Berechtigung.', 'local-google-fonts-blocker' ) );
		}

		$css_url = esc_url_raw( $css_url );
		if ( false === strpos( $css_url, 'fonts.googleapis.com' ) ) {
			return new WP_Error( 'invalid_url', __( 'Bitte eine gültige Google-Fonts-CSS-URL angeben.', 'local-google-fonts-blocker' ) );
		}

		$response = wp_remote_get( $css_url, array( 'timeout' => 20 ) );
		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$css = wp_remote_retrieve_body( $response );
		if ( empty( $css ) ) {
			return new WP_Error( 'empty_css', __( 'Leere CSS-Antwort.', 'local-google-fonts-blocker' ) );
		}

		preg_match_all( '#url\(([^\)]+)\)#i', $css, $matches );
		$font_urls = ! empty( $matches[1] ) ? $matches[1] : array();
		if ( empty( $font_urls ) ) {
			return new WP_Error( 'no_fonts', __( 'Keine Font-Dateien in der CSS gefunden.', 'local-google-fonts-blocker' ) );
		}

		$downloaded = array();
		foreach ( $font_urls as $raw_url ) {
			$font_url = trim( $raw_url, "'\" " );
			$font_url = esc_url_raw( $font_url );
			if ( empty( $font_url ) ) {
				continue;
			}

			$file_name = basename( wp_parse_url( $font_url, PHP_URL_PATH ) );
			$file_name = sanitize_file_name( $file_name );
			if ( empty( $file_name ) ) {
				continue;
			}

			$font_response = wp_remote_get( $font_url, array( 'timeout' => 20 ) );
			if ( is_wp_error( $font_response ) ) {
				$this->logger->log( 'Import skipped font due to error: ' . $font_url );
				continue;
			}
			$binary = wp_remote_retrieve_body( $font_response );
			if ( empty( $binary ) ) {
				continue;
			}

			$target = LGFB_PLUGIN_DIR . 'assets/fonts/' . $file_name;
			wp_mkdir_p( dirname( $target ) );
			$result = file_put_contents( $target, $binary );
			if ( false !== $result ) {
				$downloaded[] = $file_name;
			}
		}

		if ( empty( $downloaded ) ) {
			return new WP_Error( 'no_downloads', __( 'Keine Font-Dateien konnten lokal gespeichert werden.', 'local-google-fonts-blocker' ) );
		}

		$this->logger->log( 'Imported Google Fonts files: ' . implode( ', ', $downloaded ) );
		return $downloaded;
	}

	public function import_from_uploaded_zip( $file ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return new WP_Error( 'forbidden', __( 'Keine Berechtigung.', 'local-google-fonts-blocker' ) );
		}

		if ( empty( $file['tmp_name'] ) || empty( $file['name'] ) ) {
			return new WP_Error( 'missing_file', __( 'Bitte eine ZIP-Datei auswählen.', 'local-google-fonts-blocker' ) );
		}

		$ext = strtolower( pathinfo( $file['name'], PATHINFO_EXTENSION ) );
		if ( 'zip' !== $ext ) {
			return new WP_Error( 'invalid_file', __( 'Nur ZIP-Dateien sind erlaubt.', 'local-google-fonts-blocker' ) );
		}

		if ( ! class_exists( 'ZipArchive' ) ) {
			return new WP_Error( 'zip_missing', __( 'ZipArchive ist nicht verfügbar.', 'local-google-fonts-blocker' ) );
		}

		$zip = new ZipArchive();
		if ( true !== $zip->open( $file['tmp_name'] ) ) {
			return new WP_Error( 'zip_open', __( 'ZIP konnte nicht geöffnet werden.', 'local-google-fonts-blocker' ) );
		}

		$saved = array();
		for ( $i = 0; $i < $zip->numFiles; $i++ ) {
			$name = $zip->getNameIndex( $i );
			if ( ! is_string( $name ) ) {
				continue;
			}
			$filename = sanitize_file_name( basename( $name ) );
			if ( ! preg_match( '/\.(woff2?|css)$/i', $filename ) ) {
				continue;
			}
			$content = $zip->getFromIndex( $i );
			if ( false === $content ) {
				continue;
			}
			$target_dir = preg_match( '/\.css$/i', $filename ) ? LGFB_PLUGIN_DIR . 'assets/css/' : LGFB_PLUGIN_DIR . 'assets/fonts/';
			wp_mkdir_p( $target_dir );
			$target = $target_dir . $filename;
			if ( false !== file_put_contents( $target, $content ) ) {
				$saved[] = $filename;
			}
		}

		$zip->close();

		if ( empty( $saved ) ) {
			return new WP_Error( 'no_supported_files', __( 'Keine unterstützten Dateien (woff2/woff/css) gefunden.', 'local-google-fonts-blocker' ) );
		}

		$this->logger->log( 'Imported ZIP files: ' . implode( ', ', $saved ) );
		return $saved;
	}
}
