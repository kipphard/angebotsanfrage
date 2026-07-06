<?php
/**
 * Frontend-Hooks: Button, Shortcode, Formular-Submit.
 *
 * @package Kipphard\Angebotsanfrage
 */

namespace Kipphard\Angebotsanfrage;

defined( 'ABSPATH' ) || exit;

/**
 * Registriert alle Frontend-Hooks und rendert Angebotsliste + Formular.
 */
class Frontend {

	/**
	 * Hooks registrieren.
	 */
	public function hooks() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_shortcode( 'kipphard_request_a_quote', array( $this, 'render_shortcode' ) );
		add_action( 'admin_post_kipphard_request_a_quote_submit_quote', array( $this, 'handle_submit' ) );
		add_action( 'admin_post_nopriv_kipphard_request_a_quote_submit_quote', array( $this, 'handle_submit' ) );

		// Button auf Produktseiten.
		add_action( 'woocommerce_after_add_to_cart_button', array( $this, 'render_product_button' ) );

		// Button in der Shop-/Archiv-Ansicht.
		add_filter( 'woocommerce_loop_add_to_cart_link', array( $this, 'filter_loop_button' ), 10, 2 );
	}

	/**
	 * Assets einbinden.
	 */
	public function enqueue_assets() {
		// Shared design system (kip-ui) — load it + the user's token overrides first,
		// then the plugin layout CSS on top (it reads the kip-ui variables).
		$settings = (array) get_option( Helpers::OPT_SETTINGS, array() );
		$has_kip  = class_exists( '\Kipphard\Shared\Appearance' );
		$styled   = ! $has_kip || \Kipphard\Shared\Appearance::is_enabled( $settings );
		$deps     = array();

		if ( $has_kip && $styled && is_readable( KIPPHARD_REQUEST_A_QUOTE_DIR . 'shared/kip-ui.css' ) ) {
			wp_enqueue_style( 'kip-ui', KIPPHARD_REQUEST_A_QUOTE_URL . 'shared/kip-ui.css', array(), KIPPHARD_REQUEST_A_QUOTE_VERSION );
			wp_add_inline_style( 'kip-ui', \Kipphard\Shared\Appearance::css( $settings, '.kip-ui.kip-request-a-quote' ) );
			$deps[] = 'kip-ui';
		}

		wp_enqueue_style(
			'aga-frontend',
			KIPPHARD_REQUEST_A_QUOTE_URL . 'assets/frontend.css',
			$deps,
			KIPPHARD_REQUEST_A_QUOTE_VERSION
		);
		wp_enqueue_script(
			'aga-frontend',
			KIPPHARD_REQUEST_A_QUOTE_URL . 'assets/frontend.js',
			array(),
			KIPPHARD_REQUEST_A_QUOTE_VERSION,
			true
		);
		wp_localize_script(
			'aga-frontend',
			'agaData',
			array(
				'ajaxUrl' => esc_url_raw( admin_url( 'admin-ajax.php' ) ),
				'nonce'   => wp_create_nonce( 'kipphard_request_a_quote_action' ),
				'i18n'    => array(
					'added'     => __( 'Added to quote list.', 'kipphard-request-a-quote' ),
					'removed'   => __( 'Removed.', 'kipphard-request-a-quote' ),
					'error'     => __( 'Error. Please reload the page.', 'kipphard-request-a-quote' ),
					'view_list' => __( 'View quote list', 'kipphard-request-a-quote' ),
				),
			)
		);
	}

	// -------------------------------------------------------------------------
	// Button-Rendering
	// -------------------------------------------------------------------------

	/**
	 * Gibt den „Angebot anfragen"-Button auf der Produktseite aus.
	 */
	public function render_product_button() {
		global $product;
		if ( ! $product ) {
			return;
		}
		if ( ! $this->applies_to_product( $product ) ) {
			return;
		}
		$label = esc_html( Helpers::get( 'button_label' ) );
		$id    = absint( $product->get_id() );
		echo '<button type="button" class="kip-ui button kip-btn kip-btn--primary aga-add-to-quote" data-product-id="' . esc_attr( $id ) . '" data-qty="1">'
			. $label
			. '</button>';
	}

	/**
	 * Hängt den „Angebot anfragen"-Button im Shop-Loop an oder ersetzt den Warenkorb-Button.
	 *
	 * @param string      $html    Original-Button-HTML.
	 * @param \WC_Product $product Aktuelles Produkt.
	 * @return string
	 */
	public function filter_loop_button( $html, $product ) {
		if ( ! $this->applies_to_product( $product ) ) {
			return $html;
		}
		$label      = esc_html( Helpers::get( 'button_label' ) );
		$id         = absint( $product->get_id() );
		$quote_btn  = '<button type="button" class="kip-ui button kip-btn kip-btn--primary aga-add-to-quote" data-product-id="' . esc_attr( $id ) . '" data-qty="1">'
			. $label
			. '</button>';

		if ( 'replace' === Helpers::get( 'mode' ) ) {
			return $quote_btn;
		}
		return $html . ' ' . $quote_btn;
	}

	/**
	 * Prüft ob der Button für ein bestimmtes Produkt angezeigt werden soll.
	 *
	 * @param \WC_Product $product Produkt.
	 * @return bool
	 */
	private function applies_to_product( $product ) {
		$apply_to = Helpers::get( 'apply_to' );
		if ( 'all' === $apply_to ) {
			return true;
		}
		// Nur bestimmte Kategorien.
		$allowed_cats = (array) Helpers::get( 'categories' );
		if ( empty( $allowed_cats ) ) {
			return false;
		}
		$product_cats = wc_get_product_term_ids( $product->get_id(), 'product_cat' );
		return (bool) array_intersect( $allowed_cats, $product_cats );
	}

	// -------------------------------------------------------------------------
	// Shortcode
	// -------------------------------------------------------------------------

	/**
	 * Rendert den [kipphard_request_a_quote]-Shortcode: Angebotsliste + Formular.
	 *
	 * @return string HTML-Ausgabe.
	 */
	public function render_shortcode() {
		$quote_list = new Quote_List();
		$items      = $quote_list->items();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only display value, no state change.
		$notice     = isset( $_GET['kipphard_request_a_quote_notice'] ) ? sanitize_key( $_GET['kipphard_request_a_quote_notice'] ) : '';

		// Scoped design wrapper + chosen layout (graceful when kip-ui is absent/off).
		$settings   = (array) get_option( Helpers::OPT_SETTINGS, array() );
		$styled     = class_exists( '\Kipphard\Shared\Appearance' ) && \Kipphard\Shared\Appearance::is_enabled( $settings );
		$wrap_class = $styled ? 'kip-ui kip-request-a-quote aga-quote-wrap' : 'aga-quote-wrap';
		$kip_atts   = $styled ? \Kipphard\Shared\Appearance::data_atts( $settings ) : '';

		ob_start();

		if ( 'sent' === $notice ) {
			?>
			<div class="<?php echo esc_attr( $wrap_class ); ?>"<?php echo $kip_atts; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- pre-escaped in Appearance::data_atts(). ?>>
				<div class="kip-notice kip-notice--success is-visible" role="alert">
					<p><?php esc_html_e( 'Your request has been submitted successfully. We will be in touch shortly.', 'kipphard-request-a-quote' ); ?></p>
				</div>
			</div>
			<?php
			return ob_get_clean();
		}

		?>
		<div class="<?php echo esc_attr( $wrap_class ); ?>"<?php echo $kip_atts; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- pre-escaped in Appearance::data_atts(). ?>>

			<?php if ( 'error' === $notice ) : ?>
				<div class="kip-notice kip-notice--error is-visible" role="alert">
					<p><?php esc_html_e( 'An error occurred while submitting. Please try again.', 'kipphard-request-a-quote' ); ?></p>
				</div>
			<?php endif; ?>

			<div class="aga-quote-list" id="aga-quote-list">
				<h3><?php esc_html_e( 'Your quote list', 'kipphard-request-a-quote' ); ?></h3>

				<?php if ( empty( $items ) ) : ?>
					<p class="aga-empty kip-empty"><?php esc_html_e( 'Your quote list is empty. Add products using the "Request a quote" button.', 'kipphard-request-a-quote' ); ?></p>
				<?php else : ?>
					<table class="aga-list-table kip-table">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Product', 'kipphard-request-a-quote' ); ?></th>
								<th><?php esc_html_e( 'Quantity', 'kipphard-request-a-quote' ); ?></th>
								<th></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $items as $item ) : ?>
								<?php
								$product_id = isset( $item['product_id'] ) ? absint( $item['product_id'] ) : 0;
								$qty        = isset( $item['qty'] ) ? absint( $item['qty'] ) : 1;
								$product    = $product_id ? wc_get_product( $product_id ) : null;
								if ( ! $product ) {
									continue;
								}
								?>
								<tr>
									<td>
										<a href="<?php echo esc_url( get_permalink( $product_id ) ); ?>">
											<?php echo esc_html( $product->get_name() ); ?>
										</a>
									</td>
									<td><?php echo esc_html( $qty ); ?></td>
									<td>
										<button type="button"
											class="kip-btn kip-btn--ghost kip-btn--sm aga-remove-from-quote"
											data-product-id="<?php echo esc_attr( $product_id ); ?>"
											aria-label="<?php echo esc_attr( sprintf(
												/* translators: %s: product name */
												__( 'Remove %s', 'kipphard-request-a-quote' ),
												$product->get_name()
											) ); ?>">
											&times;
										</button>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php endif; ?>
			</div>

			<?php if ( ! empty( $items ) ) : ?>
			<div class="aga-quote-form">
				<h3><?php esc_html_e( 'Submit request', 'kipphard-request-a-quote' ); ?></h3>

				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="aga-form">
					<input type="hidden" name="action" value="kipphard_request_a_quote_submit_quote">
					<?php wp_nonce_field( 'kipphard_request_a_quote_submit_quote', '_kipphard_request_a_quote_nonce' ); ?>

					<?php if ( Helpers::get( 'field_name' ) ) : ?>
					<div class="aga-field kip-field">
						<label class="kip-label" for="aga-name">
							<?php esc_html_e( 'Name', 'kipphard-request-a-quote' ); ?>
							<span class="aga-required" aria-hidden="true">*</span>
						</label>
						<input type="text" id="aga-name" name="kipphard_request_a_quote_name" required autocomplete="name"
							value="<?php echo esc_attr( is_user_logged_in() ? wp_get_current_user()->display_name : '' ); ?>">
					</div>
					<?php endif; ?>

					<div class="aga-field kip-field">
						<label class="kip-label" for="aga-email">
							<?php esc_html_e( 'Email', 'kipphard-request-a-quote' ); ?>
							<span class="aga-required" aria-hidden="true">*</span>
						</label>
						<input type="email" id="aga-email" name="kipphard_request_a_quote_email" required autocomplete="email"
							value="<?php echo esc_attr( is_user_logged_in() ? wp_get_current_user()->user_email : '' ); ?>">
					</div>

					<?php if ( Helpers::get( 'field_company' ) ) : ?>
					<div class="aga-field kip-field">
						<label class="kip-label" for="aga-company"><?php esc_html_e( 'Company', 'kipphard-request-a-quote' ); ?></label>
						<input type="text" id="aga-company" name="kipphard_request_a_quote_company" autocomplete="organization">
					</div>
					<?php endif; ?>

					<?php if ( Helpers::get( 'field_phone' ) ) : ?>
					<div class="aga-field kip-field">
						<label class="kip-label" for="aga-phone"><?php esc_html_e( 'Phone', 'kipphard-request-a-quote' ); ?></label>
						<input type="tel" id="aga-phone" name="kipphard_request_a_quote_phone" autocomplete="tel">
					</div>
					<?php endif; ?>

					<?php if ( Helpers::get( 'field_message' ) ) : ?>
					<div class="aga-field kip-field">
						<label class="kip-label" for="aga-message"><?php esc_html_e( 'Message', 'kipphard-request-a-quote' ); ?></label>
						<textarea id="aga-message" name="kipphard_request_a_quote_message" rows="4"></textarea>
					</div>
					<?php endif; ?>

					<p class="aga-required-note">
						<span class="aga-required" aria-hidden="true">*</span>
						<?php esc_html_e( 'Required field', 'kipphard-request-a-quote' ); ?>
					</p>

					<button type="submit" class="kip-btn kip-btn--primary aga-submit">
						<?php esc_html_e( 'Submit request', 'kipphard-request-a-quote' ); ?>
					</button>
				</form>
			</div>
			<?php endif; ?>

		</div>
		<?php

		return ob_get_clean();
	}

	// -------------------------------------------------------------------------
	// Formular-Verarbeitung
	// -------------------------------------------------------------------------

	/**
	 * Verarbeitet den Formular-Submit der Angebotsanfrage.
	 * Öffentlich zugänglich → strenge Nonce- und Eingabevalidierung.
	 */
	public function handle_submit() {
		// Nonce prüfen (kein Capability-Check nötig – öffentliches Formular).
		if ( ! isset( $_POST['_kipphard_request_a_quote_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_kipphard_request_a_quote_nonce'] ) ), 'kipphard_request_a_quote_submit_quote' ) ) {
			$this->redirect_form( 'error' );
		}

		// Eingaben sanitisieren.
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce verified in wp_verify_nonce() above.
		$name    = isset( $_POST['kipphard_request_a_quote_name'] ) ? sanitize_text_field( wp_unslash( $_POST['kipphard_request_a_quote_name'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce verified in wp_verify_nonce() above.
		$email   = isset( $_POST['kipphard_request_a_quote_email'] ) ? sanitize_email( wp_unslash( $_POST['kipphard_request_a_quote_email'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce verified in wp_verify_nonce() above.
		$company = isset( $_POST['kipphard_request_a_quote_company'] ) ? sanitize_text_field( wp_unslash( $_POST['kipphard_request_a_quote_company'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce verified in wp_verify_nonce() above.
		$phone   = isset( $_POST['kipphard_request_a_quote_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['kipphard_request_a_quote_phone'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce verified in wp_verify_nonce() above.
		$message = isset( $_POST['kipphard_request_a_quote_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['kipphard_request_a_quote_message'] ) ) : '';

		// Pflichtfelder prüfen.
		if ( empty( $email ) || ! is_email( $email ) ) {
			$this->redirect_form( 'error' );
		}

		if ( Helpers::get( 'field_name' ) && empty( $name ) ) {
			$this->redirect_form( 'error' );
		}

		// Angebotsliste aus der Session holen.
		$quote_list = new Quote_List();
		$items      = $quote_list->items();

		if ( empty( $items ) ) {
			$this->redirect_form( 'error' );
		}

		// Produkt-IDs validieren: nur veröffentlichte Produkte speichern.
		$clean_items = array();
		foreach ( $items as $item ) {
			$product_id = absint( isset( $item['product_id'] ) ? $item['product_id'] : 0 );
			$qty        = absint( isset( $item['qty'] ) ? $item['qty'] : 1 );
			$post       = $product_id ? get_post( $product_id ) : null;
			if ( $post && 'product' === $post->post_type && 'publish' === $post->post_status ) {
				$clean_items[] = array(
					'product_id' => $product_id,
					'qty'        => max( 1, $qty ),
				);
			}
		}

		if ( empty( $clean_items ) ) {
			$this->redirect_form( 'error' );
		}

		// CPT-Eintrag anlegen.
		$title   = $name ? $name : $email;
		$post_id = wp_insert_post(
			array(
				'post_type'   => 'kipphard_raq_quote',
				'post_title'  => sanitize_text_field( $title ),
				'post_status' => 'publish',
			)
		);

		if ( ! $post_id || is_wp_error( $post_id ) ) {
			$this->redirect_form( 'error' );
		}

		update_post_meta( $post_id, '_kipphard_request_a_quote_name', $name );
		update_post_meta( $post_id, '_kipphard_request_a_quote_email', $email );
		update_post_meta( $post_id, '_kipphard_request_a_quote_company', $company );
		update_post_meta( $post_id, '_kipphard_request_a_quote_phone', $phone );
		update_post_meta( $post_id, '_kipphard_request_a_quote_message', $message );
		update_post_meta( $post_id, '_kipphard_request_a_quote_items', $clean_items );

		// E-Mails versenden.
		$this->send_admin_notification( $post_id, $name, $email, $company, $phone, $message, $clean_items );
		$this->send_customer_confirmation( $email, $name, $clean_items );

		// Angebotsliste leeren.
		$quote_list->clear();

		$this->redirect_form( 'sent' );
	}

	/**
	 * Admin-Benachrichtigungs-E-Mail senden.
	 *
	 * @param int    $post_id      CPT-ID.
	 * @param string $name         Kundenname.
	 * @param string $email        Kunden-E-Mail.
	 * @param string $company      Unternehmen.
	 * @param string $phone        Telefon.
	 * @param string $message      Nachricht.
	 * @param array  $items        Angefragte Produkte.
	 */
	private function send_admin_notification( $post_id, $name, $email, $company, $phone, $message, array $items ) {
		$recipient = Helpers::get( 'recipient_email' );
		$subject   = sprintf(
			/* translators: %s: customer name or email */
			__( 'New quote request from %s', 'kipphard-request-a-quote' ),
			$name ? $name : $email
		);

		$body  = __( 'A new quote request has been received:', 'kipphard-request-a-quote' ) . "\n\n";
		if ( $name ) {
			$body .= __( 'Name: ', 'kipphard-request-a-quote' ) . $name . "\n";
		}
		$body .= __( 'Email: ', 'kipphard-request-a-quote' ) . $email . "\n";
		if ( $company ) {
			$body .= __( 'Company: ', 'kipphard-request-a-quote' ) . $company . "\n";
		}
		if ( $phone ) {
			$body .= __( 'Phone: ', 'kipphard-request-a-quote' ) . $phone . "\n";
		}
		if ( $message ) {
			$body .= "\n" . __( 'Message:', 'kipphard-request-a-quote' ) . "\n" . $message . "\n";
		}

		$body .= "\n" . __( 'Requested products:', 'kipphard-request-a-quote' ) . "\n";
		foreach ( $items as $item ) {
			$product = wc_get_product( $item['product_id'] );
			$name_p  = $product ? $product->get_name() : sprintf( '#%d', $item['product_id'] );
			$body   .= '- ' . $name_p . ' × ' . (int) $item['qty'] . "\n";
		}

		$body .= "\n" . sprintf(
			/* translators: %s: URL of the request in admin */
			__( 'View request in admin: %s', 'kipphard-request-a-quote' ),
			admin_url( 'post.php?post=' . $post_id . '&action=edit' )
		);

		wp_mail( $recipient, $subject, $body );
	}

	/**
	 * Bestätigungs-E-Mail an den Kunden senden.
	 *
	 * @param string $email  Kunden-E-Mail.
	 * @param string $name   Kundenname.
	 * @param array  $items  Angefragte Produkte.
	 */
	private function send_customer_confirmation( $email, $name, array $items ) {
		$site    = get_bloginfo( 'name' );
		$subject = sprintf(
			/* translators: %s: shop name */
			__( 'Your quote request at %s', 'kipphard-request-a-quote' ),
			$site
		);

		$greeting = $name
			? sprintf(
				/* translators: %s: customer name */
				__( 'Hello %s,', 'kipphard-request-a-quote' ),
				$name
			)
			: __( 'Hello,', 'kipphard-request-a-quote' );

		$body  = $greeting . "\n\n";
		$body .= __( 'thank you for your quote request. We have received the following products:', 'kipphard-request-a-quote' ) . "\n\n";

		foreach ( $items as $item ) {
			$product = wc_get_product( $item['product_id'] );
			$name_p  = $product ? $product->get_name() : sprintf( '#%d', $item['product_id'] );
			$body   .= '- ' . $name_p . ' × ' . (int) $item['qty'] . "\n";
		}

		$body .= "\n" . __( 'We will get back to you as soon as possible.', 'kipphard-request-a-quote' ) . "\n\n";
		$body .= sprintf(
			/* translators: %s: shop name */
			__( 'Kind regards,\n%s', 'kipphard-request-a-quote' ),
			$site
		);

		wp_mail( $email, $subject, $body );
	}

	/**
	 * Leitet mit einem Notice-Parameter zurück zum Referrer (oder zur Startseite).
	 *
	 * @param string $notice Notice-Schlüssel.
	 */
	private function redirect_form( $notice ) {
		$referer = wp_get_referer();
		$url     = $referer ? $referer : home_url( '/' );
		$url     = add_query_arg( 'kipphard_request_a_quote_notice', sanitize_key( $notice ), $url );
		wp_safe_redirect( $url );
		exit;
	}
}
