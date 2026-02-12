<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class LGFB_Blocker {
	private $settings;
	private $logger;

	public function __construct( LGFB_Settings $settings, LGFB_Logger $logger ) {
		$this->settings = $settings;
		$this->logger   = $logger;
	}

	public function register_hooks() {
		add_action( 'wp_enqueue_scripts', array( $this, 'dequeue_google_font_styles' ), PHP_INT_MAX );
		add_filter( 'style_loader_src', array( $this, 'filter_blocked_asset_url' ), 9999, 2 );
		add_filter( 'script_loader_src', array( $this, 'filter_blocked_asset_url' ), 9999, 2 );
		add_filter( 'wp_resource_hints', array( $this, 'filter_resource_hints' ), 9999, 2 );
		add_action( 'send_headers', array( $this, 'send_csp_headers' ) );
	}

	public function dequeue_google_font_styles() {
		if ( ! wp_styles() instanceof WP_Styles ) {
			return;
		}

		foreach ( wp_styles()->registered as $handle => $style ) {
			if ( empty( $style->src ) || ! $this->is_google_fonts_url( $style->src ) ) {
				continue;
			}

			wp_dequeue_style( $handle );
			wp_deregister_style( $handle );
			$this->logger->log( 'Dequeued Google Fonts style handle: ' . $handle );
		}
	}

	public function filter_blocked_asset_url( $src, $handle ) {
		if ( empty( $src ) || ! is_string( $src ) ) {
			return $src;
		}
		if ( $this->is_google_fonts_url( $src ) ) {
			$this->logger->log( sprintf( 'Blocked external font request via %s: %s', $handle, $src ) );
			return false;
		}
		return $src;
	}

	public function filter_resource_hints( $urls, $relation_type ) {
		if ( ! in_array( $relation_type, array( 'preconnect', 'dns-prefetch' ), true ) ) {
			return $urls;
		}

		$filtered = array();
		foreach ( (array) $urls as $entry ) {
			$url = is_array( $entry ) && isset( $entry['href'] ) ? $entry['href'] : $entry;
			if ( ! is_string( $url ) || ! $this->is_google_fonts_url( $url ) ) {
				$filtered[] = $entry;
			}
		}

		return $filtered;
	}

	public function send_csp_headers() {
		if ( headers_sent() || ! $this->settings->get( 'csp_enabled', 0 ) ) {
			return;
		}

		$csp = "default-src 'self' data: blob: 'unsafe-inline' 'unsafe-eval'; style-src 'self' 'unsafe-inline'; font-src 'self' data:;";
		header( 'Content-Security-Policy: ' . $csp );
	}

	public function is_google_fonts_url( $url ) {
		if ( 0 === strpos( $url, '//' ) ) {
			$url = 'https:' . $url;
		}

		$host = wp_parse_url( $url, PHP_URL_HOST );
		if ( empty( $host ) ) {
			return false;
		}

		$host = strtolower( $host );
		if ( 'fonts.googleapis.com' === $host || 'fonts.gstatic.com' === $host ) {
			return true;
		}

		return (bool) preg_match( '/(^|\.)fonts\.googleapis\.com$/', $host ) || (bool) preg_match( '/(^|\.)fonts\.gstatic\.com$/', $host );
	}
}
