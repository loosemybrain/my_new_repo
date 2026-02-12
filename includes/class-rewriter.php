<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class LGFB_Rewriter {
	private $settings;
	private $logger;
	private $local_handle = 'lgfb-local-fonts';

	public function __construct( LGFB_Settings $settings, LGFB_Logger $logger ) {
		$this->settings = $settings;
		$this->logger   = $logger;
	}

	public function register_hooks() {
		add_action( 'wp_enqueue_scripts', array( $this, 'rewrite_enqueued_google_fonts' ), PHP_INT_MAX - 1 );
		add_action( 'template_redirect', array( $this, 'maybe_start_output_buffer' ), 1 );
	}

	public function rewrite_enqueued_google_fonts() {
		if ( 'rewrite_block' !== $this->settings->get( 'mode' ) || ! wp_styles() instanceof WP_Styles ) {
			return;
		}

		$found = false;
		$blocker = new LGFB_Blocker( $this->settings, $this->logger );
		foreach ( wp_styles()->registered as $handle => $style ) {
			if ( empty( $style->src ) || ! $blocker->is_google_fonts_url( $style->src ) ) {
				continue;
			}

			wp_dequeue_style( $handle );
			wp_deregister_style( $handle );
			$found = true;
			$this->logger->log( 'Rewriter removed handle: ' . $handle );
		}

		if ( $found ) {
			$this->enqueue_local_fonts_css();
		}
	}

	private function enqueue_local_fonts_css() {
		$css_path = LGFB_PLUGIN_DIR . 'assets/css/local-fonts.css';
		if ( ! file_exists( $css_path ) ) {
			$this->logger->log( 'local-fonts.css missing, skipping local enqueue.' );
			return;
		}

		wp_enqueue_style( $this->local_handle, LGFB_PLUGIN_URL . 'assets/css/local-fonts.css', array(), (string) filemtime( $css_path ) );
	}

	public function maybe_start_output_buffer() {
		if ( ! $this->settings->get( 'buffer_fallback', 0 ) || is_admin() || wp_doing_ajax() ) {
			return;
		}
		ob_start( array( $this, 'rewrite_buffer_content' ) );
	}

	public function rewrite_buffer_content( $html ) {
		if ( ! is_string( $html ) || '' === $html ) {
			return $html;
		}

		$pattern = '#<link[^>]+href=["\'](?:https?:)?//[^"\']*fonts\.(?:googleapis|gstatic)\.com[^"\']*["\'][^>]*>#i';
		$updated = preg_replace( $pattern, '', $html );
		if ( null === $updated ) {
			return $html;
		}

		if ( $updated !== $html ) {
			$this->logger->log( 'Fallback output buffer removed hardcoded Google Fonts links.' );
		}

		return $updated;
	}
}
