<?php
/**
 * Help: quick start, common questions, contact.
 *
 * @package ACFatura
 * @var array $state Service state.
 */

defined( 'ABSPATH' ) || exit;

$acfatura_steps = array(
	__( 'Connect your GİB account', 'ac-fatura-e-arsiv-for-woocommerce' )    => __( 'User code and password, once', 'ac-fatura-e-arsiv-for-woocommerce' ),
	__( 'Verify the signing phone', 'ac-fatura-e-arsiv-for-woocommerce' ) => __( 'With a test SMS', 'ac-fatura-e-arsiv-for-woocommerce' ),
	__( 'Add your shipping company', 'ac-fatura-e-arsiv-for-woocommerce' ) => __( 'Name and tax number', 'ac-fatura-e-arsiv-for-woocommerce' ),
	__( 'Complete the order', 'ac-fatura-e-arsiv-for-woocommerce' )        => __( 'The invoice joins the signing queue', 'ac-fatura-e-arsiv-for-woocommerce' ),
	__( 'Sign with the SMS code', 'ac-fatura-e-arsiv-for-woocommerce' )      => __( 'Preview, enter the code', 'ac-fatura-e-arsiv-for-woocommerce' ),
	__( 'The invoice goes to the customer', 'ac-fatura-e-arsiv-for-woocommerce' )     => __( 'By e-mail, with the PDF attached', 'ac-fatura-e-arsiv-for-woocommerce' ),
);

$acfatura_faq = array(
	__( 'How does the plugin work?', 'ac-fatura-e-arsiv-for-woocommerce' ) => array(
		__( 'AC Fatura issues your e-Arşiv invoices with your own GİB e-Arşiv Portal account. No private integrator sits in between and no credits are needed. The invoice is created at GİB in your name and also appears in the portal.', 'ac-fatura-e-arsiv-for-woocommerce' ),
		__( 'Order details (buyer, items, discount, VAT, shipping) are read from WooCommerce. The plugin stores none of your customers\' data; it keeps only the order number, the invoice number and the status.', 'ac-fatura-e-arsiv-for-woocommerce' ),
	),
	__( 'Who can use it? Are credits or e-Fatura needed?', 'ac-fatura-e-arsiv-for-woocommerce' ) => array(
		__( 'GİB e-Arşiv Portal users can use it. There are no credits, no integrator contract and no fee per invoice; there is only the monthly fee of the plan you choose.', 'ac-fatura-e-arsiv-for-woocommerce' ),
		__( 'e-Fatura is not needed: invoices are issued as e-Arşiv. They can be issued to individual customers and to companies; for a company order the invoice is made out in the company\'s name, with its tax number and title.', 'ac-fatura-e-arsiv-for-woocommerce' ),
	),
	__( 'Where do I get my GİB user code and password?', 'ac-fatura-e-arsiv-for-woocommerce' ) => array(
		__( 'They are the user code and password you use to log in to the e-Arşiv Portal (your Digital Tax Office / Interactive Tax Office details). If you do not have them, you can ask your tax office or your accountant.', 'ac-fatura-e-arsiv-for-woocommerce' ),
		__( 'Your password is stored encrypted on the AC Fatura service and is never shown on any screen. It is deleted at once with "Disconnect" or "Disconnect this site and delete its data" in Settings. When you delete the plugin in WordPress a delete request also goes to the service; if the site cannot reach the service at that moment nothing is deleted, so we recommend removing it in Settings first.', 'ac-fatura-e-arsiv-for-woocommerce' ),
	),
	__( 'Why is an SMS code needed, and which phone does it go to?', 'ac-fatura-e-arsiv-for-woocommerce' ) => array(
		__( 'GİB requires every invoice issued from the portal to be signed with an SMS code. The code goes to the mobile phone registered at GİB; the plugin cannot change that number.', 'ac-fatura-e-arsiv-for-woocommerce' ),
		__( 'If the number belongs to your accountant, you will need to get the code from them each time. To register your own number, update your contact details in the Digital Tax Office or apply to your tax office.', 'ac-fatura-e-arsiv-for-woocommerce' ),
		__( 'If the code does not arrive or expires, you can ask for a new one with "Resend the code"; the previous code then becomes invalid.', 'ac-fatura-e-arsiv-for-woocommerce' ),
	),
	__( 'When is the invoice issued?', 'ac-fatura-e-arsiv-for-woocommerce' ) => array(
		__( 'Settings has three options: when the order becomes "Completed" (handed to the carrier; recommended), when payment is received, or only when you ask. With the first two the order joins the "Ready to sign" queue by itself.', 'ac-fatura-e-arsiv-for-woocommerce' ),
		__( 'Because signing needs an SMS code, invoices are not issued by themselves. On the Invoices page you select the queued ones and sign them together with a single SMS code.', 'ac-fatura-e-arsiv-for-woocommerce' ),
		__( 'If the invoice is issued before shipping, you must also put a dispatch note in the parcel; a printout of an invoice issued together with the shipment replaces the dispatch note.', 'ac-fatura-e-arsiv-for-woocommerce' ),
	),
	__( 'Bulk signing: several invoices with one SMS code', 'ac-fatura-e-arsiv-for-woocommerce' ) => array(
		__( 'On the Invoices page you press "Select those ready to sign" or click individual orders, then press "Issue selected and request SMS"; all of them are signed with the single code GİB sends. Up to 20 invoices can be selected at a time. Bulk signing is open on every plan.', 'ac-fatura-e-arsiv-for-woocommerce' ),
	),
	__( 'The customer\'s TR identity or tax number', 'ac-fatura-e-arsiv-for-woocommerce' ) => array(
		__( 'The plugin does not add fields to your checkout page. If the order has a valid TR identity or tax number saved by an invoice-fields plugin, that number goes on the invoice; otherwise the final-consumer number 11111111111 is used. You can also enter the number by hand on the invoice page.', 'ac-fatura-e-arsiv-for-woocommerce' ),
	),
	__( 'VAT rates', 'ac-fatura-e-arsiv-for-woocommerce' ) => array(
		__( 'Each line is invoiced at the tax rate WooCommerce calculated for that order. If your site has no taxes set up, the rate in Settings is used and prices are treated as VAT-inclusive. 0% should only be chosen if you have a legal exception or exemption; its legal basis is written in the invoice note.', 'ac-fatura-e-arsiv-for-woocommerce' ),
	),
	__( 'Internet sale details and shipping', 'ac-fatura-e-arsiv-for-woocommerce' ) => array(
		__( 'An internet sale invoice must show the web address, the payment method and date, the carrier\'s name and tax number, and the shipping date. The plugin writes these in the invoice note itself.', 'ac-fatura-e-arsiv-for-woocommerce' ),
		__( 'You add the carrier\'s name and tax number once under Settings → Shipping companies. If the order does not name a shipping company, the first company in the list is used; put the one you work with most at the top.', 'ac-fatura-e-arsiv-for-woocommerce' ),
	),
	__( 'Cancellation and returns', 'ac-fatura-e-arsiv-for-woocommerce' ) => array(
		__( 'Cancellation is for an invoice issued by mistake or a shipment that never reached the customer. The cancellation request is made within 8 days of the invoice being delivered to the buyer. For an invoice issued to an individual customer the request is settled at once; for a company customer the buyer\'s approval may be needed.', 'ac-fatura-e-arsiv-for-woocommerce' ),
		__( 'A product return does not cancel the invoice. You process the return on the order page in WooCommerce; the plugin shows the status as "Refunded". An individual customer signs the return section on the invoice printout and sends it back with the product; a company customer issues a return invoice to you.', 'ac-fatura-e-arsiv-for-woocommerce' ),
	),
	__( 'How does the invoice reach the customer?', 'ac-fatura-e-arsiv-for-woocommerce' ) => array(
		__( 'When the invoice is signed, an e-mail goes to the customer automatically; you can turn this off in Settings and resend it from the order page. The e-mail goes out with your store\'s name, your logo and your own text; the GİB invoice is attached as a PDF. If the customer replies, the reply arrives at your store\'s WooCommerce e-mail address.', 'ac-fatura-e-arsiv-for-woocommerce' ),
	),
	__( 'Foreign-currency orders', 'ac-fatura-e-arsiv-for-woocommerce' ) => array(
		__( 'For orders in a currency other than TRY, invoice amounts stay in that currency and the TRY exchange rate is written on the invoice. The plugin fetches the Central Bank\'s daily buying rate; you can change it on the invoice page.', 'ac-fatura-e-arsiv-for-woocommerce' ),
	),
	__( 'Orders that need no invoice', 'ac-fatura-e-arsiv-for-woocommerce' ) => array(
		__( 'For cases such as a test order, an order cancelled before shipping, a sample or a free warranty replacement, you can mark the order as "No invoice needed". Whether an order may stay without an invoice is your decision.', 'ac-fatura-e-arsiv-for-woocommerce' ),
	),
	__( 'How do I change the e-mail and invoice look?', 'ac-fatura-e-arsiv-for-woocommerce' ) => array(
		__( 'Under Settings → E-mail text and look you choose the e-mail design, subject and text. The logo and colour come from Settings → Invoice look template; there you also choose the template, colour, footer note and the sections to show. All of this is open on every plan.', 'ac-fatura-e-arsiv-for-woocommerce' ),
		__( 'GİB\'s official invoice file does not change; this look is for the page the customer opens and prints.', 'ac-fatura-e-arsiv-for-woocommerce' ),
	),
	__( 'Plans and the monthly invoice limit', 'ac-fatura-e-arsiv-for-woocommerce' ) => array(
		__( 'The Free plan signs 10 invoices a month; the Standart 100, Standart 1000 and Standart 1000+ plans sign 100, 1,000 and 2,000 invoices a month. Every feature is open on every plan; plans differ only in the number of invoices. The counter resets on the 1st of each month.', 'ac-fatura-e-arsiv-for-woocommerce' ),
		__( 'When the limit is reached no new invoice is signed, but no order is lost: they wait in the "Ready to sign" queue. You can buy a bigger plan on the Plans page and continue at once, or wait for the 1st of the month.', 'ac-fatura-e-arsiv-for-woocommerce' ),
		__( 'You buy a plan on the Plans page for the period you choose, by card (PayTR secure payment page) or by bank transfer/EFT; it does not renew by itself. We remind you by e-mail 7 days and 1 day before it ends.', 'ac-fatura-e-arsiv-for-woocommerce' ),
	),
	__( 'Promo code', 'ac-fatura-e-arsiv-for-woocommerce' ) => array(
		__( 'Enter the code in the "Have a promo code?" box on the Plans page. On a site with no paid plan, the code opens the Standart 1000 plan free for 30 days.', 'ac-fatura-e-arsiv-for-woocommerce' ),
		__( 'Nothing is charged when the period ends; if you do not buy a plan within a 3-day grace period, the site returns to the Free plan.', 'ac-fatura-e-arsiv-for-woocommerce' ),
	),
	__( 'What does KankAI™ do?', 'ac-fatura-e-arsiv-for-woocommerce' ) => array(
		__( 'KankAI is the AI assistant inside the plugin. It explains how to use the plugin and tells you this month\'s summary, the orders ready to sign and the invoice status of an order.', 'ac-fatura-e-arsiv-for-woocommerce' ),
		__( 'If you say "Sign the invoices", it prepares a signing card with the invoices ready to sign. It does not sign the invoice itself: you press "Request SMS" on the card and you enter GİB\'s code in the field on the card. Do not write the SMS code in the chat.', 'ac-fatura-e-arsiv-for-woocommerce' ),
		__( 'KankAI does not see your customers\' names, addresses or contact details, and the chat is not saved. It does not make tax or accounting decisions. 30 messages a day are free on every plan; you can turn it off in Settings.', 'ac-fatura-e-arsiv-for-woocommerce' ),
	),
	__( 'Common problems', 'ac-fatura-e-arsiv-for-woocommerce' ) => array(
		__( 'The GİB connection cannot be set up: make sure the user code and password are the ones you use to log in to the e-Arşiv Portal, and try logging in to the portal yourself once. After repeated wrong attempts GİB may lock the account for a while. If it says "The GİB portal could not be reached", the portal is not responding at that moment; try again in a few minutes.', 'ac-fatura-e-arsiv-for-woocommerce' ),
		__( 'The SMS code is wrong or has expired: ask for a new code with "Resend the code" and enter only the latest code; earlier codes are invalid.', 'ac-fatura-e-arsiv-for-woocommerce' ),
		__( 'The invoice allowance is used up: orders wait in the "Ready to sign" queue. Upgrade your plan on the Plans page or wait for the 1st of the month.', 'ac-fatura-e-arsiv-for-woocommerce' ),
		__( 'The order did not join the queue: depending on the option in Settings, an order joins the queue when it is handed to the carrier or when payment is received. If "Only when I ask" is selected, you start the invoice yourself on the order page.', 'ac-fatura-e-arsiv-for-woocommerce' ),
	),
	__( 'My customer says the invoice did not arrive', 'ac-fatura-e-arsiv-for-woocommerce' ) => array(
		__( 'First check on the order page that the invoice is "Signed"; no e-mail goes out for an unsigned invoice. Check the e-mail address on the order and ask the customer to look in their junk (spam) folder.', 'ac-fatura-e-arsiv-for-woocommerce' ),
		__( 'You can resend the invoice e-mail from the order page, or download the invoice PDF and forward it yourself.', 'ac-fatura-e-arsiv-for-woocommerce' ),
	),
	__( 'How do I reach you?', 'ac-fatura-e-arsiv-for-woocommerce' ) => array(
		__( 'Use the "Write to us" form at the bottom of the Help page; we reply to the e-mail address in the form. We usually answer within 1 business day (Monday–Friday).', 'ac-fatura-e-arsiv-for-woocommerce' ),
	),
);
?>

<div class="acfatura-card acfatura-hero acfatura-hero-row">
	<img src="<?php echo esc_url( plugins_url( 'assets/icon.png', ACFATURA_FILE ) ); ?>" alt="" width="52" height="52">
	<div>
		<h2>AC Fatura – Yapay Zekâ Destekli e-Arşiv Fatura</h2>
		<p><?php esc_html_e( 'Invoice your WooCommerce orders from your own GİB e-Arşiv account. Developed by AC Studio.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
	</div>
</div>

<div class="acfatura-card">
	<h2><?php esc_html_e( 'Quick start', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></h2>
	<div class="acfatura-quick">
		<?php $acfatura_i = 0; ?>
		<?php foreach ( $acfatura_steps as $acfatura_title => $acfatura_hint ) : ?>
			<div><span><?php echo esc_html( ++$acfatura_i ); ?></span><strong><?php echo esc_html( $acfatura_title ); ?></strong><small><?php echo esc_html( $acfatura_hint ); ?></small></div>
		<?php endforeach; ?>
	</div>
	<p class="acfatura-actions">
		<a class="button button-primary" href="<?php echo esc_url( ACFatura_Admin::url( 'settings' ) ); ?>"><?php esc_html_e( 'Go to Settings', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></a>
		<a class="button" href="<?php echo esc_url( ACFatura_Admin::url() ); ?>"><?php esc_html_e( 'Go to Invoices', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></a>
	</p>
</div>

<div class="acfatura-card">
	<h2><?php esc_html_e( 'Frequently asked', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></h2>
	<p><label class="screen-reader-text" for="acfatura-faq-search"><?php esc_html_e( 'Search help', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></label>
	<input type="search" id="acfatura-faq-search" class="acfatura-faq-search" placeholder="<?php esc_attr_e( 'Search help: SMS, cancellation, plan…', 'ac-fatura-e-arsiv-for-woocommerce' ); ?>"></p>
	<div class="acfatura-faq-list">
	<?php foreach ( $acfatura_faq as $acfatura_q => $acfatura_a ) : ?>
		<details class="acfatura-faq"><summary><?php echo esc_html( $acfatura_q ); ?></summary><div class="acfatura-faq-a"><?php foreach ( $acfatura_a as $acfatura_p ) : ?><p><?php echo esc_html( $acfatura_p ); ?></p><?php endforeach; ?></div></details>
	<?php endforeach; ?>
	</div>
	<p class="acfatura-faq-empty" hidden><?php esc_html_e( 'No results. You can ask through the "Write to us" form below or write to KankAI.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
</div>

<div class="acfatura-card">
	<h2><?php esc_html_e( 'Write to us', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></h2>
	<p class="description"><?php esc_html_e( 'We usually answer within 1 business day. Please do not share your customers\' personal data in your message; the order number is enough.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
	<?php ACFatura_Admin::form_open( 'support', 'help', array( 'kind' => 'contact' ) ); ?>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="acfatura-topic"><?php esc_html_e( 'Topic', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></label></th>
				<td>
					<select id="acfatura-topic" name="topic">
						<?php foreach ( (array) $state['options']['supportTopics'] as $acfatura_topic ) : ?>
							<option value="<?php echo esc_attr( $acfatura_topic['id'] ); ?>"><?php echo esc_html( $acfatura_topic['label'] ); ?></option>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="acfatura-ssubject"><?php esc_html_e( 'Subject', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></label></th>
				<td><input type="text" id="acfatura-ssubject" name="subject" class="large-text" maxlength="150" required></td>
			</tr>
			<tr>
				<th scope="row"><label for="acfatura-smessage"><?php esc_html_e( 'Your message', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></label></th>
				<td><textarea id="acfatura-smessage" name="message" rows="6" class="large-text" maxlength="5000" required></textarea></td>
			</tr>
			<tr>
				<th scope="row"><label for="acfatura-semail"><?php esc_html_e( 'Your reply address', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></label></th>
				<td><input type="email" id="acfatura-semail" name="email" class="regular-text" required value="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>"></td>
			</tr>
		</table>
		<p><button type="submit" class="button button-primary"><?php esc_html_e( 'Send message', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></button></p>
	</form>
</div>

<p class="description">
	<a href="https://alpercengiz.com/acfatura/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Support page', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></a> ·
	<a href="https://alpercengiz.com/acfatura/privacy/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Privacy policy', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></a> ·
	<a href="https://alpercengiz.com/acfatura/terms/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Terms of use', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></a> ·
	<a href="https://alpercengiz.com/acfatura/dpa/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Data processing agreement', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></a>
</p>
