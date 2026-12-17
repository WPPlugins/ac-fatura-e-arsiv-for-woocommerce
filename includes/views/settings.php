<?php
/**
 * Settings: GİB connection, signing phone, invoice rules, carriers, e-mail.
 *
 * @package ACFatura
 * @var array $state Service state.
 */

defined( 'ABSPATH' ) || exit;

$acfatura_s   = $state['settings'];
$acfatura_tpl = $acfatura_s['templates'];
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display flag only.
$acfatura_sms_sent = isset( $_GET['sms'] );
// The preview came with the state; it is asked for on its own only when it did not.
$acfatura_preview = isset( $state['emailPreview'] ) ? $state['emailPreview'] : ACFatura_Api::call(
	array(
		'action'    => 'email-preview',
		'templates' => $acfatura_tpl,
		'store'     => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
	),
	10
);
if ( ! function_exists( 'acfatura_keep_pdf_fields' ) ) {
	/**
	 * The invoice view settings as hidden fields, so that saving the e-mail form keeps them.
	 *
	 * @param array $pdf Invoice view template.
	 */
	function acfatura_keep_pdf_fields( $pdf ) {
		$fields = array(
			'pdf_theme'    => $pdf['theme'],
			'logo_url'     => $pdf['logoUrl'],
			'accent_color' => $pdf['accentColor'],
			'show_return'  => ! empty( $pdf['showReturnSection'] ) ? '1' : '',
			'show_note'    => ! empty( $pdf['showNote'] ) ? '1' : '',
		);
		foreach ( $fields as $name => $value ) {
			echo '<input type="hidden" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '">';
		}
		echo '<textarea name="pdf_footer" hidden>' . esc_textarea( $pdf['footer'] ) . '</textarea>';
	}

	/**
	 * The e-mail settings as hidden fields, so that saving the invoice view form keeps them.
	 *
	 * @param array $settings Settings from the service.
	 * @param array $email    E-mail template.
	 */
	function acfatura_keep_email_fields( $settings, $email ) {
		$fields = array(
			'auto_email'    => ! empty( $settings['autoEmail'] ) ? '1' : '',
			'email_theme'   => $email['theme'],
			'email_subject' => $email['subject'],
			'show_branding' => ! empty( $email['showBranding'] ) ? '1' : '',
		);
		foreach ( $fields as $name => $value ) {
			echo '<input type="hidden" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '">';
		}
		echo '<textarea name="email_body" hidden>' . esc_textarea( $email['body'] ) . '</textarea>';
	}
}

$acfatura_carriers = (array) $acfatura_s['carriers'];
$acfatura_carriers = array_merge( $acfatura_carriers, array_fill( 0, max( 1, 3 - count( $acfatura_carriers ) ), array( 'name' => '', 'taxId' => '' ) ) );
?>

<div class="acfatura-card acfatura-tone-green">
	<h2><?php echo ! empty( $state['setupComplete'] ) ? esc_html__( 'Setup complete', 'ac-fatura-e-arsiv-for-woocommerce' ) : esc_html__( 'Setup status', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></h2>
	<ul class="acfatura-status-list">
		<?php foreach ( $state['setup'] as $acfatura_step ) : ?>
			<li>
				<?php if ( ! empty( $acfatura_step['done'] ) ) : ?>
					<span class="acfatura-badge acfatura-signed"><?php esc_html_e( 'Done', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></span>
				<?php elseif ( ! empty( $acfatura_step['required'] ) ) : ?>
					<span class="acfatura-badge acfatura-awaiting_sms"><?php esc_html_e( 'Missing', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></span>
				<?php else : ?>
					<span class="acfatura-badge acfatura-none"><?php esc_html_e( 'Optional', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></span>
				<?php endif; ?>
				<?php echo esc_html( $acfatura_step['title'] ); ?>
			</li>
		<?php endforeach; ?>
	</ul>
</div>

<div class="acfatura-card acfatura-tone-blue">
	<h2><?php esc_html_e( 'GİB e-Arşiv Portal connection', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></h2>
	<p><?php esc_html_e( 'Invoices are issued from your GİB account, in your name. The user code and password are the same ones you use to log in to the e-Arşiv Portal (Digital Tax Office). Your password is sent to the AC Fatura service and stored there encrypted; it is not stored in WordPress.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
	<?php ACFatura_Admin::form_open( 'connect', 'settings' ); ?>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="acfatura-user"><?php esc_html_e( 'GİB user code', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></label></th>
				<td><input type="text" id="acfatura-user" name="user_code" value="<?php echo esc_attr( $state['userCode'] ); ?>" class="regular-text" autocomplete="off" required></td>
			</tr>
			<tr>
				<th scope="row"><label for="acfatura-pass"><?php esc_html_e( 'GİB password', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></label></th>
				<td>
					<input type="password" id="acfatura-pass" name="password" class="regular-text" autocomplete="new-password" required>
					<?php if ( ! empty( $state['userCode'] ) ) : ?>
						<p class="description"><?php esc_html_e( 'Saved. Enter it again to change it.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
					<?php endif; ?>
				</td>
			</tr>
		</table>
		<p>
			<button type="submit" class="button button-primary"><?php echo ! empty( $state['userCode'] ) ? esc_html__( 'Reconnect', 'ac-fatura-e-arsiv-for-woocommerce' ) : esc_html__( 'Connect and verify', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></button>
			<?php if ( ! empty( $state['userCode'] ) ) : ?>
				<?php ACFatura_Admin::action_button( 'disconnect', __( 'Disconnect', 'ac-fatura-e-arsiv-for-woocommerce' ), array( 'back' => 'settings' ), 'button-link acfatura-danger', __( 'Remove the GİB connection? Your saved password is deleted from the service; you will need to reconnect to issue invoices.', 'ac-fatura-e-arsiv-for-woocommerce' ) ); ?>
			<?php endif; ?>
		</p>
	</form>
	<?php if ( ! empty( $state['company'] ) ) : ?>
		<p class="description">
			<?php
			$acfatura_c = $state['company'];
			/* translators: 1: company title, 2: tax number, 3: tax office */
			echo esc_html( sprintf( __( 'Seller on invoices: %1$s · %2$s · %3$s (from your GİB record).', 'ac-fatura-e-arsiv-for-woocommerce' ), ! empty( $acfatura_c['unvan'] ) ? $acfatura_c['unvan'] : trim( ( isset( $acfatura_c['ad'] ) ? $acfatura_c['ad'] : '' ) . ' ' . ( isset( $acfatura_c['soyad'] ) ? $acfatura_c['soyad'] : '' ) ), isset( $acfatura_c['vknTckn'] ) ? $acfatura_c['vknTckn'] : '', isset( $acfatura_c['vergiDairesi'] ) ? $acfatura_c['vergiDairesi'] : '' ) );
			?>
		</p>
	<?php endif; ?>
</div>

<?php if ( ! empty( $state['userCode'] ) ) : ?>
	<div class="acfatura-card acfatura-tone-violet">
		<h2><?php esc_html_e( 'Signing phone', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></h2>
		<?php ACFatura_Admin::flash_at( 'phone' ); ?>
		<p>
			<?php
			/* translators: %s: masked phone number */
			echo esc_html( sprintf( __( 'For every invoice signature GİB sends an SMS code to this number: %s', 'ac-fatura-e-arsiv-for-woocommerce' ), (string) $state['phoneMasked'] ) );
			?>
			<?php if ( ! empty( $state['phoneConfirmed'] ) ) : ?>
				<span class="acfatura-badge acfatura-signed"><?php esc_html_e( 'Verified', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></span>
			<?php else : ?>
				<span class="acfatura-badge acfatura-awaiting_sms"><?php esc_html_e( 'Not verified', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></span>
			<?php endif; ?>
		</p>
		<?php if ( $acfatura_sms_sent ) : ?>
			<div class="notice notice-info inline">
				<p><strong><?php esc_html_e( 'SMS sent. Did it reach your phone?', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></strong> <?php esc_html_e( 'This is only a delivery test: you do not need to enter the code here, and the code signs nothing.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
				<p><?php ACFatura_Admin::action_button( 'phone-confirmed', __( 'Yes, the SMS arrived', 'ac-fatura-e-arsiv-for-woocommerce' ), array( 'back' => 'settings' ), 'button button-primary' ); ?></p>
			</div>
		<?php endif; ?>
		<p><?php ACFatura_Admin::action_button( 'sms-test', __( 'Send a test SMS', 'ac-fatura-e-arsiv-for-woocommerce' ), array( 'back' => 'settings' ) ); ?></p>
		<p class="description"><?php esc_html_e( 'If the number belongs to your accountant, you will need to get the code from them for every signature; to register your own number, update your contact details in the Digital Tax Office.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
	</div>
<?php endif; ?>

<div class="acfatura-card acfatura-tone-pink">
	<h2><?php esc_html_e( 'Invoice rules', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></h2>
	<p><?php esc_html_e( 'At the moment you choose, the order is queued as "Ready to sign". Because signing needs an SMS code, invoices are not issued by themselves; on the Invoices page you select the queued ones and sign them together with a single SMS code.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
	<?php ACFatura_Admin::form_open( 'rules', 'settings' ); ?>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="acfatura-trigger"><?php esc_html_e( 'When should the invoice be prepared?', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></label></th>
				<td>
					<select id="acfatura-trigger" name="invoice_trigger">
						<option value="fulfilled" <?php selected( $acfatura_s['invoiceTrigger'], 'fulfilled' ); ?>><?php esc_html_e( 'When the order becomes "Completed" (handed to the carrier; recommended)', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></option>
						<option value="paid" <?php selected( $acfatura_s['invoiceTrigger'], 'paid' ); ?>><?php esc_html_e( 'When payment is received', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></option>
						<option value="manual" <?php selected( $acfatura_s['invoiceTrigger'], 'manual' ); ?>><?php esc_html_e( 'Only when I ask', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></option>
					</select>
					<p class="description"><?php esc_html_e( 'If the invoice is issued before shipping, you must also put a dispatch note in the parcel.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="acfatura-vat"><?php esc_html_e( 'VAT rate for items without calculated tax', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></label></th>
				<td>
					<select id="acfatura-vat" name="default_vat_rate">
						<?php foreach ( array( 20 => '%20 (genel oran)', 10 => '%10', 1 => '%1', 0 => '%0 (KDV\'siz: istisna ya da muafiyet)' ) as $acfatura_rate_value => $acfatura_rate_label ) : ?>
							<option value="<?php echo esc_attr( $acfatura_rate_value ); ?>" <?php selected( (int) $acfatura_s['defaultVatRate'], $acfatura_rate_value ); ?>><?php echo esc_html( $acfatura_rate_label ); ?></option>
						<?php endforeach; ?>
					</select>
					<p class="description"><?php esc_html_e( 'For orders with taxes set up in WooCommerce, each line is calculated at its own rate. If no tax is set up, this rate is used and prices are treated as VAT-inclusive.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="acfatura-exempt"><?php esc_html_e( 'Legal basis for sales without VAT', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></label></th>
				<td>
					<input type="text" id="acfatura-exempt" name="vat_exempt_note" value="<?php echo esc_attr( $acfatura_s['vatExemptNote'] ); ?>" class="large-text" maxlength="300" placeholder="<?php esc_attr_e( 'E.g. Exempt from VAT under VAT Law article 17/4-a.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?>">
					<p class="description"><?php esc_html_e( 'Required if you choose 0%, and written in the invoice note. 0% is only correct if there is a legal exception or exemption; the decision and the responsibility are yours.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
				</td>
			</tr>
		</table>
		<p><button type="submit" class="button button-primary"><?php esc_html_e( 'Save rules', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></button></p>
	</form>
	<p class="description"><?php esc_html_e( 'Customer\'s TR identity number: the plugin does not touch your checkout page and does not ask the customer for a number. If the order has a valid TR identity or tax number, that number goes on the invoice; otherwise the final-consumer number 11111111111 is used.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
</div>

<div class="acfatura-card acfatura-tone-green">
	<h2><?php esc_html_e( 'Shipping companies', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></h2>
	<p><?php esc_html_e( 'An internet sale invoice must show the name and tax number of the company carrying the shipment. If the order does not name a shipping company, the first company in the list is used; put the one you work with most at the top.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
	<?php ACFatura_Admin::form_open( 'carriers', 'settings' ); ?>
		<table class="widefat acfatura-table acfatura-carriers">
			<thead><tr><th><?php esc_html_e( 'Company name', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></th><th><?php esc_html_e( 'Tax number', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></th></tr></thead>
			<tbody>
				<?php foreach ( $acfatura_carriers as $acfatura_carrier ) : ?>
					<tr>
						<td data-label="<?php esc_attr_e( 'Company name', 'ac-fatura-e-arsiv-for-woocommerce' ); ?>"><input type="text" name="carrier_name[]" aria-label="<?php esc_attr_e( 'Company name', 'ac-fatura-e-arsiv-for-woocommerce' ); ?>" value="<?php echo esc_attr( $acfatura_carrier['name'] ); ?>" class="regular-text" maxlength="100" placeholder="<?php esc_attr_e( 'E.g. Yurtiçi Kargo', 'ac-fatura-e-arsiv-for-woocommerce' ); ?>"></td>
						<td data-label="<?php esc_attr_e( 'Tax number', 'ac-fatura-e-arsiv-for-woocommerce' ); ?>"><input type="text" name="carrier_tax_id[]" aria-label="<?php esc_attr_e( 'Tax number', 'ac-fatura-e-arsiv-for-woocommerce' ); ?>" value="<?php echo esc_attr( $acfatura_carrier['taxId'] ); ?>" maxlength="11" inputmode="numeric"></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<p class="description"><?php esc_html_e( 'To delete a company, empty its row. New empty rows are added when you save.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
		<p><button type="submit" class="button button-primary"><?php esc_html_e( 'Save shipping companies', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></button></p>
	</form>
</div>

<div class="acfatura-card acfatura-tone-blue">
	<h2><?php esc_html_e( 'Invoice e-mail to the customer', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></h2>
	<p><?php esc_html_e( 'The e-mail is sent with your store\'s name; if the customer replies, the reply arrives at your store\'s WooCommerce e-mail address. The invoice issued by GİB is attached to the e-mail as a PDF.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
	<?php ACFatura_Admin::form_open( 'templates', 'settings' ); ?>
		<p>
			<label><input type="checkbox" name="auto_email" value="1" <?php checked( ! empty( $acfatura_s['autoEmail'] ) ); ?>> <?php esc_html_e( 'E-mail the customer automatically when the invoice is signed', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></label>
		</p>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="acfatura-theme"><?php esc_html_e( 'E-mail design', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></label></th>
				<td>
					<select id="acfatura-theme" name="email_theme">
						<?php foreach ( (array) $state['options']['themes'] as $acfatura_key => $acfatura_label ) : ?>
							<option value="<?php echo esc_attr( $acfatura_key ); ?>" <?php selected( $acfatura_tpl['email']['theme'], $acfatura_key ); ?>><?php echo esc_html( $acfatura_label ); ?></option>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
		</table>

		<?php if ( ! empty( $acfatura_preview['ok'] ) ) : ?>
			<h3><?php esc_html_e( 'Preview (with sample details and your saved settings)', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></h3>
			<p><strong><?php esc_html_e( 'Subject:', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></strong> <?php echo esc_html( $acfatura_preview['subject'] ); ?></p>
			<div class="acfatura-fit" data-width="360"><iframe class="acfatura-preview" title="<?php esc_attr_e( 'E-mail preview', 'ac-fatura-e-arsiv-for-woocommerce' ); ?>" sandbox="allow-same-origin" srcdoc="<?php echo esc_attr( $acfatura_preview['html'] ); ?>"></iframe></div>
		<?php endif; ?>

		<h3><?php esc_html_e( 'E-mail text and look', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></h3>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="acfatura-subject"><?php esc_html_e( 'Subject', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></label></th>
				<td><textarea id="acfatura-subject" name="email_subject" rows="1" class="large-text" maxlength="200"><?php echo esc_textarea( $acfatura_tpl['email']['subject'] ); ?></textarea></td>
			</tr>
			<tr>
				<th scope="row"><label for="acfatura-body"><?php esc_html_e( 'Text', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></label></th>
				<td>
					<textarea id="acfatura-body" name="email_body" rows="9" class="large-text" maxlength="4000"><?php echo esc_textarea( $acfatura_tpl['email']['body'] ); ?></textarea>
					<p class="description">
						<?php esc_html_e( 'Fields you can use:', 'ac-fatura-e-arsiv-for-woocommerce' ); ?>
						<?php foreach ( (array) $state['options']['placeholders'] as $acfatura_key => $acfatura_label ) : ?>
							<code>{{<?php echo esc_html( $acfatura_key ); ?>}}</code> <?php echo esc_html( $acfatura_label ); ?>;
						<?php endforeach; ?>
					</p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Footer line', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></th>
				<td><label><input type="checkbox" name="show_branding" value="1" <?php checked( ! empty( $acfatura_tpl['email']['showBranding'] ) ); ?>> <?php esc_html_e( 'Show the line "AC Fatura Servisi ile gönderildi" (sent with AC Fatura) at the bottom of the e-mail', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></label></td>
			</tr>
		</table>
		<?php acfatura_keep_pdf_fields( $acfatura_tpl['pdf'] ); ?>
		<p class="description"><?php esc_html_e( 'The logo and accent colour come from the "Invoice look template" section below.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
		<p><button type="submit" class="button button-primary"><?php esc_html_e( 'Save e-mail settings', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></button></p>
	</form>
</div>

<div class="acfatura-card acfatura-tone-violet" id="acfatura-template">
	<h2><?php esc_html_e( 'Invoice look template', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></h2>
	<p><?php esc_html_e( 'Settings for the invoice look that is printed and saved as PDF. You see the result in the "Invoice look" section on any order\'s page. Seller details come from your GİB record.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
	<?php ACFatura_Admin::form_open( 'pdf-template', 'settings' ); ?>
		<?php acfatura_keep_email_fields( $acfatura_s, $acfatura_tpl['email'] ); ?>
		<div class="acfatura-field">
			<span class="acfatura-label"><?php esc_html_e( 'Logo', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></span>
			<div class="acfatura-logo-row">
				<img id="acfatura-logo-img" src="<?php echo esc_url( $acfatura_tpl['pdf']['logoUrl'] ); ?>" alt="<?php esc_attr_e( 'Your logo', 'ac-fatura-e-arsiv-for-woocommerce' ); ?>" <?php echo '' === $acfatura_tpl['pdf']['logoUrl'] ? 'hidden' : ''; ?>>
				<span id="acfatura-logo-none" class="description" <?php echo '' !== $acfatura_tpl['pdf']['logoUrl'] ? 'hidden' : ''; ?>><?php esc_html_e( 'No logo yet; your store name is shown in the e-mail and on the invoice.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></span>
				<button type="button" class="button" id="acfatura-logo-pick"><?php esc_html_e( 'Choose from the media library', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></button>
				<button type="button" class="button-link acfatura-danger" id="acfatura-logo-clear" <?php echo '' === $acfatura_tpl['pdf']['logoUrl'] ? 'hidden' : ''; ?>><?php esc_html_e( 'Remove logo', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></button>
			</div>
			<input type="hidden" id="acfatura-logo" name="logo_url" value="<?php echo esc_attr( $acfatura_tpl['pdf']['logoUrl'] ); ?>">
			<p class="description" id="acfatura-logo-hint"><?php esc_html_e( 'PNG, JPG or WebP. The logo comes from your site\'s media library; its address must start with https://. After choosing it, press "Save templates".', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
		</div>
		<div class="acfatura-field">
			<label class="acfatura-label" for="acfatura-pdf-theme"><?php esc_html_e( 'Template', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></label>
			<select id="acfatura-pdf-theme" name="pdf_theme">
				<?php foreach ( (array) ( isset( $state['options']['pdfThemes'] ) ? $state['options']['pdfThemes'] : $state['options']['themes'] ) as $acfatura_key => $acfatura_label ) : ?>
					<option value="<?php echo esc_attr( $acfatura_key ); ?>" <?php selected( $acfatura_tpl['pdf']['theme'], $acfatura_key ); ?>><?php echo esc_html( $acfatura_label ); ?></option>
				<?php endforeach; ?>
			</select>
		</div>
		<div class="acfatura-field">
			<span class="acfatura-label" id="acfatura-palette-label"><?php esc_html_e( 'Colour palette', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></span>
			<div class="acfatura-palette" role="group" aria-labelledby="acfatura-palette-label">
				<?php
				$acfatura_palette = array(
					'#1f2937' => __( 'Anthracite', 'ac-fatura-e-arsiv-for-woocommerce' ),
					'#111827' => __( 'Black', 'ac-fatura-e-arsiv-for-woocommerce' ),
					'#1e3a8a' => __( 'Navy', 'ac-fatura-e-arsiv-for-woocommerce' ),
					'#2563eb' => __( 'Blue', 'ac-fatura-e-arsiv-for-woocommerce' ),
					'#0d9488' => __( 'Turquoise', 'ac-fatura-e-arsiv-for-woocommerce' ),
					'#15803d' => __( 'Green', 'ac-fatura-e-arsiv-for-woocommerce' ),
					'#e8913a' => __( 'Orange', 'ac-fatura-e-arsiv-for-woocommerce' ),
					'#dc2626' => __( 'Red', 'ac-fatura-e-arsiv-for-woocommerce' ),
					'#9f1239' => __( 'Burgundy', 'ac-fatura-e-arsiv-for-woocommerce' ),
					'#7c3aed' => __( 'Purple', 'ac-fatura-e-arsiv-for-woocommerce' ),
					'#db2777' => __( 'Pink', 'ac-fatura-e-arsiv-for-woocommerce' ),
					'#92400e' => __( 'Brown', 'ac-fatura-e-arsiv-for-woocommerce' ),
				);
				foreach ( $acfatura_palette as $acfatura_hex => $acfatura_name ) :
					?>
					<button type="button" class="acfatura-swatch" data-color="<?php echo esc_attr( $acfatura_hex ); ?>" title="<?php echo esc_attr( $acfatura_name ); ?>" aria-label="<?php echo esc_attr( $acfatura_name ); ?>" aria-pressed="<?php echo strtolower( $acfatura_tpl['pdf']['accentColor'] ) === $acfatura_hex ? 'true' : 'false'; ?>" style="background:<?php echo esc_attr( $acfatura_hex ); ?>"></button>
				<?php endforeach; ?>
				<label class="acfatura-custom-color"><?php esc_html_e( 'Custom colour', 'ac-fatura-e-arsiv-for-woocommerce' ); ?> <input type="color" id="acfatura-color-pick" value="<?php echo esc_attr( $acfatura_tpl['pdf']['accentColor'] ); ?>"></label>
			</div>
		</div>
		<div class="acfatura-field">
			<label class="acfatura-label" for="acfatura-color"><?php esc_html_e( 'Accent colour', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></label>
			<input type="text" id="acfatura-color" name="accent_color" value="<?php echo esc_attr( $acfatura_tpl['pdf']['accentColor'] ); ?>" maxlength="7" pattern="#[0-9a-fA-F]{6}">
			<p class="description"><?php esc_html_e( 'Pick from the palette, set a custom colour or type its code (in the form #1f2937). Used in the e-mail and the invoice look.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
		</div>
		<div class="acfatura-field">
			<label class="acfatura-label" for="acfatura-pdf-footer"><?php esc_html_e( 'Footer note', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></label>
			<textarea id="acfatura-pdf-footer" name="pdf_footer" rows="2" maxlength="500" class="large-text"><?php echo esc_textarea( $acfatura_tpl['pdf']['footer'] ); ?></textarea>
		</div>
		<p><label><input type="checkbox" name="show_return" value="1" <?php checked( ! empty( $acfatura_tpl['pdf']['showReturnSection'] ) ); ?>> <?php esc_html_e( 'Print the return section (the customer fills it in and signs it for a return)', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></label></p>
		<p><label><input type="checkbox" name="show_note" value="1" <?php checked( ! empty( $acfatura_tpl['pdf']['showNote'] ) ); ?>> <?php esc_html_e( 'Print the invoice note', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></label></p>
		<p class="acfatura-actions">
			<button type="submit" class="button button-primary"><?php esc_html_e( 'Save templates', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></button>
			<button type="button" class="button-link" id="acfatura-template-reset" data-footer="<?php echo esc_attr( isset( $state['options']['defaultPdfFooter'] ) ? $state['options']['defaultPdfFooter'] : '' ); ?>"><?php esc_html_e( 'Back to the default look', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></button>
		</p>
	</form>
</div>

<?php if ( ! empty( $state['kankai'] ) ) : ?>
<div class="acfatura-card acfatura-tone-violet" id="acfatura-kankai">
	<h2><?php esc_html_e( 'KankAI™ assistant', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></h2>
	<p><?php esc_html_e( 'KankAI is your invoice assistant at the bottom right: you can ask about your invoices and ask for a signing card for the invoices ready to sign. It does not sign the invoice itself; you request the SMS from the card and you enter the code in the field on the card. The code never goes to KankAI. It is free on every plan, 30 messages a day.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
	<p class="description"><?php esc_html_e( 'Replies are generated with Google Cloud Vertex AI (EU). With each message the number, date, status and amount of your last 30 orders are sent; no customer data is sent and the chat is not saved.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
	<?php ACFatura_Admin::form_open( 'kankai-pref', 'settings' ); ?>
		<p><label><input type="checkbox" name="kankai_on" value="1" <?php checked( ! empty( $state['settings']['kankaiOn'] ) ); ?>> <?php esc_html_e( 'Show KankAI', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></label></p>
		<p class="acfatura-actions"><button type="submit" class="button"><?php esc_html_e( 'Save', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></button></p>
	</form>
</div>
<?php endif; ?>

<div class="acfatura-card acfatura-tone-amber">
	<h2><?php esc_html_e( 'Site connection', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></h2>
	<p>
		<?php
		/* translators: %s: site address */
		echo esc_html( sprintf( __( 'This site is connected to AC Fatura as %s.', 'ac-fatura-e-arsiv-for-woocommerce' ), (string) $state['site'] ) );
		?>
	</p>
	<p><?php ACFatura_Admin::action_button( 'forget', __( 'Disconnect this site and delete its data', 'ac-fatura-e-arsiv-for-woocommerce' ), array( 'back' => 'invoices' ), 'button-link acfatura-danger', __( 'Disconnect the site? Your GİB password, settings, templates, signing queue and unpaid requests are deleted from the service. Invoices already issued stay at GİB. This cannot be undone.', 'ac-fatura-e-arsiv-for-woocommerce' ) ); ?></p>
	<p class="description"><?php esc_html_e( 'Your GİB user code and password, company details, settings and unpaid plan requests on the service are deleted. So that the same order is not invoiced twice if you reconnect the site, only the number, invoice number, ETTN, amount and status of orders that were invoiced or marked "not needed" are kept, and the record of the plans you paid for is kept for the invoice we issued to you. No customer data is kept. Your paid plan period continues where it left off when you reconnect.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
</div>
