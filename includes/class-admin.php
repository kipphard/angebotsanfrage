<?php
/**
 * WordPress-Admin-UI: Menü, Einstellungsseite und POST-Handler.
 *
 * @package Kipphard\Angebotsanfrage
 */

namespace Kipphard\Angebotsanfrage;

defined( 'ABSPATH' ) || exit;

/**
 * Registriert Admin-Menü und verarbeitet Formulareinsendungen.
 */
class Admin {

	/**
	 * Hooks registrieren.
	 */
	public function hooks() {
		add_action( 'admin_menu', array( $this, 'register_menus' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_post_kipphard_request_a_quote_save_settings', array( $this, 'handle_save_settings' ) );
	}

	/**
	 * Untermenü unter WooCommerce registrieren.
	 */
	public function register_menus() {
		add_submenu_page(
			'woocommerce',
			__( 'Angebotsanfrage – Settings', 'kipphard-request-a-quote' ),
			__( 'Angebotsanfrage', 'kipphard-request-a-quote' ),
			Helpers::CAP,
			KIPPHARD_REQUEST_A_QUOTE_SLUG,
			array( $this, 'render_settings' )
		);
	}

	/**
	 * Assets nur auf der Plugin-Einstellungsseite einbinden.
	 *
	 * @param string $hook Aktueller Admin-Seiten-Hook.
	 */
	public function enqueue_assets( $hook ) {
		if ( 'woocommerce_page_' . KIPPHARD_REQUEST_A_QUOTE_SLUG !== $hook ) {
			return;
		}
		if ( is_readable( KIPPHARD_REQUEST_A_QUOTE_DIR . 'shared/kip-admin.css' ) ) {
			wp_enqueue_style( 'kip-admin', KIPPHARD_REQUEST_A_QUOTE_URL . 'shared/kip-admin.css', array(), KIPPHARD_REQUEST_A_QUOTE_VERSION );
		}
		wp_enqueue_style(
			'aga-admin',
			KIPPHARD_REQUEST_A_QUOTE_URL . 'assets/admin.css',
			array(),
			KIPPHARD_REQUEST_A_QUOTE_VERSION
		);
		wp_enqueue_script(
			'aga-admin',
			KIPPHARD_REQUEST_A_QUOTE_URL . 'assets/admin.js',
			array(),
			KIPPHARD_REQUEST_A_QUOTE_VERSION,
			true
		);
	}

	// -------------------------------------------------------------------------
	// POST-Handler
	// -------------------------------------------------------------------------

	/**
	 * Einstellungen speichern.
	 */
	public function handle_save_settings() {
		Helpers::guard_post( 'kipphard_request_a_quote_save_settings' );

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce verified in Helpers::guard_post() above.
		$clean = Helpers::sanitize_settings( $_POST );
		update_option( Helpers::OPT_SETTINGS, $clean );

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'   => KIPPHARD_REQUEST_A_QUOTE_SLUG,
					'notice' => 'saved',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	// -------------------------------------------------------------------------
	// Seiten-Renderer
	// -------------------------------------------------------------------------

	/**
	 * Einstellungsseite rendern.
	 */
	public function render_settings() {
		if ( ! current_user_can( Helpers::CAP ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only display value, no state change.
		$notice   = isset( $_GET['notice'] ) ? sanitize_key( $_GET['notice'] ) : '';
		$settings = (array) get_option( Helpers::OPT_SETTINGS, array() );
		$defaults = Helpers::defaults();

		// Aktuelle Werte mit Fallback auf Standardwerte.
		$button_label    = isset( $settings['button_label'] ) ? $settings['button_label'] : $defaults['button_label'];
		$mode            = isset( $settings['mode'] ) ? $settings['mode'] : $defaults['mode'];
		$apply_to        = isset( $settings['apply_to'] ) ? $settings['apply_to'] : $defaults['apply_to'];
		$categories      = isset( $settings['categories'] ) ? (array) $settings['categories'] : array();
		$hide_price      = ! empty( $settings['hide_price'] );
		$recipient_email = isset( $settings['recipient_email'] ) ? $settings['recipient_email'] : $defaults['recipient_email'];
		$field_name      = isset( $settings['field_name'] ) ? (bool) $settings['field_name'] : true;
		$field_company   = isset( $settings['field_company'] ) ? (bool) $settings['field_company'] : true;
		$field_phone     = isset( $settings['field_phone'] ) ? (bool) $settings['field_phone'] : false;
		$field_message   = isset( $settings['field_message'] ) ? (bool) $settings['field_message'] : true;
		$page_id         = isset( $settings['page_id'] ) ? absint( $settings['page_id'] ) : 0;

		$all_cats = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
			)
		);
		?>
		<div class="wrap kip-admin aga-wrap">
			<h1><?php esc_html_e( 'Angebotsanfrage – Settings', 'kipphard-request-a-quote' ); ?><span class="kip-admin__suite">Kipphard</span></h1>

			<?php if ( 'saved' === $notice ) : ?>
				<div class="notice notice-success is-dismissible">
					<p><?php esc_html_e( 'Settings saved.', 'kipphard-request-a-quote' ); ?></p>
				</div>
			<?php endif; ?>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="kipphard_request_a_quote_save_settings">
				<?php wp_nonce_field( 'kipphard_request_a_quote_save_settings' ); ?>

				<table class="form-table" role="presentation">
					<tr>
						<th scope="row">
							<label for="aga-button-label"><?php esc_html_e( 'Button label', 'kipphard-request-a-quote' ); ?></label>
						</th>
						<td>
							<input type="text" id="aga-button-label" name="button_label" class="regular-text"
								value="<?php echo esc_attr( $button_label ); ?>">
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Mode', 'kipphard-request-a-quote' ); ?></th>
						<td>
							<label>
								<input type="radio" name="mode" value="add"
									<?php checked( $mode, 'add' ); ?>>
								<?php esc_html_e( 'Show next to Add to Cart button', 'kipphard-request-a-quote' ); ?>
							</label><br>
							<label>
								<input type="radio" name="mode" value="replace"
									<?php checked( $mode, 'replace' ); ?>>
								<?php esc_html_e( 'Replace Add to Cart button', 'kipphard-request-a-quote' ); ?>
							</label>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Apply to', 'kipphard-request-a-quote' ); ?></th>
						<td>
							<label>
								<input type="radio" name="apply_to" value="all" id="aga-apply-all"
									<?php checked( $apply_to, 'all' ); ?>>
								<?php esc_html_e( 'All products', 'kipphard-request-a-quote' ); ?>
							</label><br>
							<label>
								<input type="radio" name="apply_to" value="categories" id="aga-apply-cats"
									<?php checked( $apply_to, 'categories' ); ?>>
								<?php esc_html_e( 'Specific categories only', 'kipphard-request-a-quote' ); ?>
							</label>
							<div id="aga-categories-row" style="margin-top:8px;<?php echo ( 'categories' !== $apply_to ) ? 'display:none;' : ''; ?>">
								<?php if ( ! is_wp_error( $all_cats ) && ! empty( $all_cats ) ) : ?>
									<select name="categories[]" multiple size="6" style="min-width:240px;">
										<?php foreach ( $all_cats as $cat ) : ?>
											<option value="<?php echo esc_attr( $cat->term_id ); ?>"
												<?php echo in_array( $cat->term_id, $categories, true ) ? 'selected' : ''; ?>>
												<?php echo esc_html( $cat->name ); ?>
											</option>
										<?php endforeach; ?>
									</select>
									<p class="description"><?php esc_html_e( 'Hold Ctrl/Cmd to select multiple.', 'kipphard-request-a-quote' ); ?></p>
								<?php else : ?>
									<p class="description"><?php esc_html_e( 'No product categories found.', 'kipphard-request-a-quote' ); ?></p>
								<?php endif; ?>
							</div>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Hide prices', 'kipphard-request-a-quote' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="hide_price" value="1"
									<?php checked( $hide_price ); ?>>
								<?php esc_html_e( 'Hide product prices on shop pages (CSS)', 'kipphard-request-a-quote' ); ?>
							</label>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="aga-recipient-email"><?php esc_html_e( 'Recipient email', 'kipphard-request-a-quote' ); ?></label>
						</th>
						<td>
							<input type="email" id="aga-recipient-email" name="recipient_email" class="regular-text"
								value="<?php echo esc_attr( $recipient_email ); ?>">
							<p class="description"><?php esc_html_e( 'New requests will be sent to this address.', 'kipphard-request-a-quote' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Form fields', 'kipphard-request-a-quote' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="field_name" value="1" <?php checked( $field_name ); ?>>
								<?php esc_html_e( 'Name (required)', 'kipphard-request-a-quote' ); ?>
							</label><br>
							<label>
								<input type="checkbox" name="field_company" value="1" <?php checked( $field_company ); ?>>
								<?php esc_html_e( 'Company', 'kipphard-request-a-quote' ); ?>
							</label><br>
							<label>
								<input type="checkbox" name="field_phone" value="1" <?php checked( $field_phone ); ?>>
								<?php esc_html_e( 'Phone', 'kipphard-request-a-quote' ); ?>
							</label><br>
							<label>
								<input type="checkbox" name="field_message" value="1" <?php checked( $field_message ); ?>>
								<?php esc_html_e( 'Message', 'kipphard-request-a-quote' ); ?>
							</label>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="aga-page-id"><?php esc_html_e( 'Quote list page', 'kipphard-request-a-quote' ); ?></label>
						</th>
						<td>
							<?php
							wp_dropdown_pages(
								array(
									'name'              => 'page_id',
									'id'                => 'aga-page-id',
									'selected'          => $page_id,
									'show_option_none'  => __( '— Select page —', 'kipphard-request-a-quote' ),
									'option_none_value' => '0',
								)
							);
							?>
							<p class="description"><?php esc_html_e( 'Page containing the [kipphard_request_a_quote] shortcode. Used for the "View quote list" link after adding a product.', 'kipphard-request-a-quote' ); ?></p>
						</td>
					</tr>
				</table>

				<?php if ( class_exists( '\Kipphard\Shared\Appearance' ) ) : ?>
					<h2 class="title"><?php esc_html_e( 'Appearance', 'kipphard-request-a-quote' ); ?></h2>
					<table class="form-table" role="presentation">
						<?php \Kipphard\Shared\Appearance::render_fields( $settings ); ?>
					</table>
				<?php endif; ?>

				<?php submit_button( __( 'Save settings', 'kipphard-request-a-quote' ) ); ?>
			</form>

			<?php if ( class_exists( __NAMESPACE__ . '\\Order_Converter' ) ) : ?>

				<hr>
				<div class="card aga-pro-settings" style="max-width:680px;padding:20px 24px;margin-top:20px;">
					<h2><?php esc_html_e( 'Pro features', 'kipphard-request-a-quote' ); ?></h2>
					<p><?php esc_html_e( 'Angebotsanfrage Pro is active.', 'kipphard-request-a-quote' ); ?></p>
					<ul>
						<li><?php esc_html_e( 'Convert quote → WooCommerce order (directly in admin)', 'kipphard-request-a-quote' ); ?></li>
						<li><?php esc_html_e( 'Generate PDF quote document', 'kipphard-request-a-quote' ); ?></li>
						<li><?php esc_html_e( 'Custom form fields', 'kipphard-request-a-quote' ); ?></li>
					</ul>
				</div>

			<?php endif; ?>

		</div>
		<?php
	}
}
