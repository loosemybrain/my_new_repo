<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class LGFB_Admin {
	private $settings;
	private $downloader;
	private $logger;

	public function __construct( LGFB_Settings $settings, LGFB_Downloader $downloader, LGFB_Logger $logger ) {
		$this->settings   = $settings;
		$this->downloader = $downloader;
		$this->logger     = $logger;
	}

	public function register_hooks() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_post_lgfb_generate_css', array( $this, 'handle_generate_css' ) );
		add_action( 'admin_post_lgfb_import_google', array( $this, 'handle_import_google' ) );
		add_action( 'admin_post_lgfb_import_zip', array( $this, 'handle_import_zip' ) );
		add_action( 'admin_post_lgfb_add_family', array( $this, 'handle_add_family' ) );
	}

	public function register_menu() {
		add_options_page(
			__( 'Local Fonts', 'local-google-fonts-blocker' ),
			__( 'Local Fonts', 'local-google-fonts-blocker' ),
			'manage_options',
			'local-google-fonts-blocker',
			array( $this, 'render_settings_page' )
		);
	}

	public function register_settings() {
		register_setting( 'lgfb_settings_group', LGFB_OPTION_KEY, array( $this->settings, 'sanitize' ) );
	}

	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$settings = $this->settings->get_all();
		if ( isset( $_GET['lgfb_notice'] ) ) {
			$notice = sanitize_text_field( wp_unslash( $_GET['lgfb_notice'] ) );
			echo '<div class="notice notice-info is-dismissible"><p>' . esc_html( sprintf( __( 'Aktion ausgeführt: %s', 'local-google-fonts-blocker' ), $notice ) ) . '</p></div>';
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Local Google Fonts Blocker', 'local-google-fonts-blocker' ); ?></h1>
			<p><?php esc_html_e( 'Standard: Blockieren an, Umschreiben an, Buffer/CSP/Logging aus.', 'local-google-fonts-blocker' ); ?></p>
			<form method="post" action="options.php">
				<?php settings_fields( 'lgfb_settings_group' ); ?>
				<table class="form-table">
					<tr>
						<th scope="row"><?php esc_html_e( 'Modus', 'local-google-fonts-blocker' ); ?></th>
						<td>
							<label><input type="radio" name="<?php echo esc_attr( LGFB_OPTION_KEY ); ?>[mode]" value="block_only" <?php checked( $settings['mode'], 'block_only' ); ?>> <?php esc_html_e( 'Nur Blockieren', 'local-google-fonts-blocker' ); ?></label><br>
							<label><input type="radio" name="<?php echo esc_attr( LGFB_OPTION_KEY ); ?>[mode]" value="rewrite_block" <?php checked( $settings['mode'], 'rewrite_block' ); ?>> <?php esc_html_e( 'Umschreiben + Blockieren', 'local-google-fonts-blocker' ); ?></label>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Optionen', 'local-google-fonts-blocker' ); ?></th>
						<td>
							<label><input type="checkbox" name="<?php echo esc_attr( LGFB_OPTION_KEY ); ?>[buffer_fallback]" value="1" <?php checked( $settings['buffer_fallback'], 1 ); ?>> <?php esc_html_e( 'Output-Buffer Fallback aktivieren', 'local-google-fonts-blocker' ); ?></label><br>
							<label><input type="checkbox" name="<?php echo esc_attr( LGFB_OPTION_KEY ); ?>[csp_enabled]" value="1" <?php checked( $settings['csp_enabled'], 1 ); ?>> <?php esc_html_e( 'CSP Header setzen (ohne Google Fonts Domains)', 'local-google-fonts-blocker' ); ?></label><br>
							<label><input type="checkbox" name="<?php echo esc_attr( LGFB_OPTION_KEY ); ?>[logging_enabled]" value="1" <?php checked( $settings['logging_enabled'], 1 ); ?>> <?php esc_html_e( 'Debug-Logging aktivieren', 'local-google-fonts-blocker' ); ?></label>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'font-display', 'local-google-fonts-blocker' ); ?></th>
						<td>
							<select name="<?php echo esc_attr( LGFB_OPTION_KEY ); ?>[font_display]">
								<option value="swap" <?php selected( $settings['font_display'], 'swap' ); ?>>swap</option>
								<option value="optional" <?php selected( $settings['font_display'], 'optional' ); ?>>optional</option>
								<option value="block" <?php selected( $settings['font_display'], 'block' ); ?>>block</option>
							</select>
						</td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>

			<h2><?php esc_html_e( 'Font-Familien (lokal)', 'local-google-fonts-blocker' ); ?></h2>
			<?php $this->render_families_table( $settings ); ?>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'lgfb_add_family' ); ?>
				<input type="hidden" name="action" value="lgfb_add_family">
				<table class="form-table">
					<tr><th><?php esc_html_e( 'Familie', 'local-google-fonts-blocker' ); ?></th><td><input type="text" name="name" required></td></tr>
					<tr><th><?php esc_html_e( 'Weight', 'local-google-fonts-blocker' ); ?></th><td><input type="text" name="weight" value="400"></td></tr>
					<tr><th><?php esc_html_e( 'Style', 'local-google-fonts-blocker' ); ?></th><td><input type="text" name="style" value="normal"></td></tr>
					<tr><th>WOFF2</th><td><input type="text" name="woff2" placeholder="myfont.woff2"></td></tr>
					<tr><th>WOFF</th><td><input type="text" name="woff" placeholder="myfont.woff"></td></tr>
				</table>
				<?php submit_button( __( 'Familie hinzufügen', 'local-google-fonts-blocker' ), 'secondary' ); ?>
			</form>

			<h2><?php esc_html_e( 'Assets importieren', 'local-google-fonts-blocker' ); ?></h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
				<?php wp_nonce_field( 'lgfb_import_zip' ); ?>
				<input type="hidden" name="action" value="lgfb_import_zip">
				<input type="file" name="font_zip" accept=".zip" required>
				<?php submit_button( __( 'ZIP hochladen', 'local-google-fonts-blocker' ), 'secondary', 'submit', false ); ?>
			</form>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'lgfb_import_google' ); ?>
				<input type="hidden" name="action" value="lgfb_import_google">
				<input type="url" class="regular-text" name="google_css_url" placeholder="https://fonts.googleapis.com/css2?family=Inter:wght@400;700&display=swap" required>
				<p class="description"><?php esc_html_e( 'Import nur nach explizitem Klick. Keine automatische Hintergrundaktion.', 'local-google-fonts-blocker' ); ?></p>
				<?php submit_button( __( 'Von Google Fonts importieren', 'local-google-fonts-blocker' ), 'secondary', 'submit', false ); ?>
			</form>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'lgfb_generate_css' ); ?>
				<input type="hidden" name="action" value="lgfb_generate_css">
				<?php submit_button( __( 'local-fonts.css generieren', 'local-google-fonts-blocker' ), 'primary', 'submit', false ); ?>
			</form>
		</div>
		<?php
	}

	private function render_families_table( $settings ) {
		$families = isset( $settings['families'] ) ? $settings['families'] : array();
		if ( empty( $families ) ) {
			echo '<p>' . esc_html__( 'Noch keine Familien konfiguriert.', 'local-google-fonts-blocker' ) . '</p>';
			return;
		}
		echo '<table class="widefat"><thead><tr><th>Family</th><th>Weight</th><th>Style</th><th>WOFF2</th><th>WOFF</th></tr></thead><tbody>';
		foreach ( $families as $family ) {
			echo '<tr>';
			echo '<td>' . esc_html( $family['name'] ) . '</td>';
			echo '<td>' . esc_html( $family['weight'] ) . '</td>';
			echo '<td>' . esc_html( $family['style'] ) . '</td>';
			echo '<td>' . esc_html( $family['woff2'] ) . '</td>';
			echo '<td>' . esc_html( $family['woff'] ) . '</td>';
			echo '</tr>';
		}
		echo '</tbody></table>';
	}

	public function handle_generate_css() {
		$this->assert_admin_nonce( 'lgfb_generate_css' );
		$this->generate_local_css();
		wp_safe_redirect( add_query_arg( 'lgfb_notice', 'css_generated', wp_get_referer() ?: admin_url( 'options-general.php?page=local-google-fonts-blocker' ) ) );
		exit;
	}

	public function handle_import_google() {
		$this->assert_admin_nonce( 'lgfb_import_google' );
		$url    = isset( $_POST['google_css_url'] ) ? wp_unslash( $_POST['google_css_url'] ) : '';
		$result = $this->downloader->import_from_google_css( $url );
		$this->redirect_with_result( $result, 'google_imported' );
	}

	public function handle_import_zip() {
		$this->assert_admin_nonce( 'lgfb_import_zip' );
		$result = isset( $_FILES['font_zip'] ) ? $this->downloader->import_from_uploaded_zip( $_FILES['font_zip'] ) : new WP_Error( 'no_file', __( 'Keine Datei gesendet.', 'local-google-fonts-blocker' ) );
		$this->redirect_with_result( $result, 'zip_imported' );
	}

	public function handle_add_family() {
		$this->assert_admin_nonce( 'lgfb_add_family' );
		$current = $this->settings->get_all();
		$new     = array(
			'name'   => isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '',
			'weight' => isset( $_POST['weight'] ) ? sanitize_text_field( wp_unslash( $_POST['weight'] ) ) : '400',
			'style'  => isset( $_POST['style'] ) ? sanitize_text_field( wp_unslash( $_POST['style'] ) ) : 'normal',
			'woff2'  => isset( $_POST['woff2'] ) ? sanitize_file_name( wp_unslash( $_POST['woff2'] ) ) : '',
			'woff'   => isset( $_POST['woff'] ) ? sanitize_file_name( wp_unslash( $_POST['woff'] ) ) : '',
		);
		if ( ! empty( $new['name'] ) ) {
			$current['families'][] = $new;
			$this->settings->update( $current );
		}
		wp_safe_redirect( add_query_arg( 'lgfb_notice', 'family_added', wp_get_referer() ?: admin_url( 'options-general.php?page=local-google-fonts-blocker' ) ) );
		exit;
	}

	private function assert_admin_nonce( $action ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Keine Berechtigung.', 'local-google-fonts-blocker' ) );
		}
		check_admin_referer( $action );
	}

	private function generate_local_css() {
		$settings     = $this->settings->get_all();
		$font_display = $settings['font_display'];
		$families     = isset( $settings['families'] ) ? $settings['families'] : array();
		$css          = "/* Generated by Local Google Fonts Blocker */\n";

		foreach ( $families as $family ) {
			if ( empty( $family['name'] ) || ( empty( $family['woff2'] ) && empty( $family['woff'] ) ) ) {
				continue;
			}
			$src_parts = array();
			if ( ! empty( $family['woff2'] ) ) {
				$src_parts[] = "url('" . esc_url_raw( LGFB_PLUGIN_URL . 'assets/fonts/' . $family['woff2'] ) . "') format('woff2')";
			}
			if ( ! empty( $family['woff'] ) ) {
				$src_parts[] = "url('" . esc_url_raw( LGFB_PLUGIN_URL . 'assets/fonts/' . $family['woff'] ) . "') format('woff')";
			}

			$css .= "@font-face {\n";
			$css .= "  font-family: '" . esc_html( $family['name'] ) . "';\n";
			$css .= "  font-style: " . esc_html( $family['style'] ) . ";\n";
			$css .= "  font-weight: " . esc_html( $family['weight'] ) . ";\n";
			$css .= "  font-display: " . esc_html( $font_display ) . ";\n";
			$css .= "  src: " . implode( ', ', $src_parts ) . ";\n";
			$css .= "}\n\n";
		}

		wp_mkdir_p( LGFB_PLUGIN_DIR . 'assets/css/' );
		file_put_contents( LGFB_PLUGIN_DIR . 'assets/css/local-fonts.css', $css );
		$this->logger->log( 'Generated local-fonts.css.' );
	}

	private function redirect_with_result( $result, $success_notice ) {
		$query_arg = $success_notice;
		if ( is_wp_error( $result ) ) {
			$query_arg = 'error_' . sanitize_key( $result->get_error_code() );
		}
		wp_safe_redirect( add_query_arg( 'lgfb_notice', $query_arg, wp_get_referer() ?: admin_url( 'options-general.php?page=local-google-fonts-blocker' ) ) );
		exit;
	}
}
