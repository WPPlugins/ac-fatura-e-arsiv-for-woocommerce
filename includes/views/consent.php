<?php
/**
 * First screen: what the plugin sends where, and the administrator's consent.
 *
 * @package ACFatura
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="acfatura-card acfatura-hero">
	<h2><?php esc_html_e( 'Invoice your orders from your own GİB e-Arşiv account', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></h2>
	<p><?php esc_html_e( 'No integrator and no credits: invoices are issued from your own GİB e-Arşiv Portal account, in your name, and signed with GİB\'s SMS code. 10 invoices a month are free; every feature is open on the free plan too.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
</div>

<div class="acfatura-card">
	<h2><?php esc_html_e( 'Before you start: which data goes where?', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></h2>
	<p><?php esc_html_e( 'To issue invoices this plugin uses the AC Fatura service (AC Studio, servers in the European Union). No data is sent from your site until you give your consent below.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
	<ul class="acfatura-list">
		<li><strong><?php esc_html_e( 'Your GİB user code and password:', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></strong> <?php esc_html_e( 'are sent to the service so that invoices can be issued in your name on the GİB e-Arşiv Portal, and are stored there encrypted. They are not stored in WordPress.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></li>
		<li><strong><?php esc_html_e( 'Order details:', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></strong> <?php esc_html_e( 'when you preview, issue or e-mail an invoice, that order\'s number and date, the buyer\'s name, address, phone, e-mail, tax/TR identity number if any, items, amounts, payment and shipping details are sent to the service. The service uses them for the invoice and does not store them; it keeps the order number, invoice number, ETTN, amount, signing date, status and the code of the signing GİB account.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></li>
		<li><strong><?php esc_html_e( 'Your site address and administrator e-mail:', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></strong> <?php esc_html_e( 'are recorded to recognise your site and for notices about your plan.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></li>
		<li><strong><?php esc_html_e( 'Invoice e-mail:', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></strong> <?php esc_html_e( 'the invoice e-mail to the customer is sent through the service (via Resend).', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></li>
		<li><strong><?php esc_html_e( 'When an order is completed or paid:', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></strong> <?php esc_html_e( 'only the order number is sent, so that its invoice joins the signing queue.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></li>
		<li><strong><?php esc_html_e( 'Once a day:', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></strong> <?php esc_html_e( 'your site\'s plan details are requested from the service so that you can be told in time when your plan ends. When you open the AC Fatura screens, connection, plan and invoice statuses are requested too (only the ID of the orders shown in the list is sent).', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></li>
		<li><strong><?php esc_html_e( 'When you write to KankAI™:', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></strong> <?php esc_html_e( 'your message, the last few messages and the number, date, status and amount of your last 30 orders are sent; the buyer\'s name, address, e-mail, phone and identity number are not. The reply is generated with Google Cloud Vertex AI (European Union). The SMS code never goes to KankAI. KankAI can be turned off in Settings.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></li>
		<li><strong><?php esc_html_e( 'When you buy a plan or use the Help form:', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></strong> <?php esc_html_e( 'the details for the invoice we issue to you, or your message and reply address, are sent. Card payments are made on PayTR\'s secure page; these details and your IP address are passed to PayTR, and your card details never reach us.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></li>
		<li><strong><?php esc_html_e( 'If you want to leave:', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></strong> <?php esc_html_e( '"Disconnect this site and delete its data" in Settings, or deleting the plugin, deletes your GİB password and settings on the service.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></li>
	</ul>
	<p>
		<a href="https://alpercengiz.com/acfatura/privacy/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Privacy policy', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></a> ·
		<a href="https://alpercengiz.com/acfatura/terms/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Terms of use', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></a> ·
		<a href="https://alpercengiz.com/acfatura/dpa/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Data processing agreement', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></a>
	</p>
	<?php ACFatura_Admin::form_open( 'register', 'settings' ); ?>
		<p>
			<label>
				<input type="checkbox" name="consent" value="1" required>
				<?php esc_html_e( 'I agree that the data above is sent to the AC Fatura service for issuing invoices.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?>
			</label>
		</p>
		<p><button type="submit" class="button button-primary button-hero"><?php esc_html_e( 'Agree and connect', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></button></p>
		<p class="description"><?php esc_html_e( 'While connecting, the service accesses your site\'s REST API once to verify that the request really comes from this site. Your site must be reachable from the internet.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
	</form>
</div>
