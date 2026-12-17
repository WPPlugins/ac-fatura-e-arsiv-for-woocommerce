<?php
/**
 * One order: invoice preview, signing, the signed invoice and what can be done with it.
 *
 * @package ACFatura
 * @var array $state Service state.
 */

defined( 'ABSPATH' ) || exit;

// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only.
$acfatura_order = wc_get_order( isset( $_GET['order_id'] ) ? absint( $_GET['order_id'] ) : 0 );
if ( ! $acfatura_order ) {
	echo '<div class="notice notice-error inline"><p>' . esc_html__( 'Order not found.', 'ac-fatura-e-arsiv-for-woocommerce' ) . '</p></div>';
	return;
}
$acfatura_id = $acfatura_order->get_id();
// phpcs:ignore WordPress.Security.NonceVerification.Recommended
$acfatura_typed = isset( $_GET['typed_id'] ) ? preg_replace( '/\D/', '', sanitize_text_field( wp_unslash( $_GET['typed_id'] ) ) ) : '';
// phpcs:ignore WordPress.Security.NonceVerification.Recommended
$acfatura_rate = isset( $_GET['rate'] ) ? sanitize_text_field( wp_unslash( $_GET['rate'] ) ) : '';

$acfatura_answer = ACFatura_Api::call(
	array(
		'action'  => 'preview',
		'order'   => ACFatura_Orders::payload( $acfatura_order ),
		'typedId' => $acfatura_typed,
		'rate'    => $acfatura_rate,
	),
	30
);
if ( empty( $acfatura_answer['ok'] ) ) {
	echo '<div class="notice notice-error inline"><p>' . esc_html( isset( $acfatura_answer['message'] ) ? $acfatura_answer['message'] : '' ) . '</p></div>';
	return;
}
ACFatura_Orders::store_statuses( $acfatura_answer['invoices'] );
$acfatura_order   = wc_get_order( $acfatura_id );
$acfatura_p       = $acfatura_answer['preview'];
$acfatura_inv     = isset( $acfatura_answer['invoices'][ (string) $acfatura_id ] ) ? $acfatura_answer['invoices'][ (string) $acfatura_id ] : null;
$acfatura_status  = is_array( $acfatura_inv ) ? (string) $acfatura_inv['status'] : '';
$acfatura_cur     = $acfatura_order->get_currency();
$acfatura_money   = static function ( $n ) use ( $acfatura_cur ) {
	return wp_strip_all_tags( wc_price( (float) $n, array( 'currency' => $acfatura_cur ) ) );
};
$acfatura_ready   = ! empty( $state['setupComplete'] );
$acfatura_pending = ! empty( $state['pending'] );
$acfatura_kinds   = array(
	'consumer'           => __( 'Individual (final consumer)', 'ac-fatura-e-arsiv-for-woocommerce' ),
	'consumer_with_tckn' => __( 'Individual (with TR identity number)', 'ac-fatura-e-arsiv-for-woocommerce' ),
	'company'            => __( 'Company', 'ac-fatura-e-arsiv-for-woocommerce' ),
);
$acfatura_can_issue = in_array( $acfatura_status, array( '', 'ready', 'cancelled' ), true );
?>

<p class="acfatura-back">
	<a class="button" href="<?php echo esc_url( ACFatura_Admin::url() ); ?>">&larr; <?php esc_html_e( 'Back to invoices', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></a>
	<a class="button" href="<?php echo esc_url( $acfatura_order->get_edit_order_url() ); ?>"><?php esc_html_e( 'Go to order', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></a>
</p>
<h2>
	<?php
	/* translators: %s: order number */
	echo esc_html( sprintf( __( 'Order #%s', 'ac-fatura-e-arsiv-for-woocommerce' ), $acfatura_order->get_order_number() ) );
	?>
	<?php echo wp_kses_post( ACFatura_Orders::badge( $acfatura_order ) ); ?>
</h2>

<?php foreach ( (array) $acfatura_p['blockers'] as $acfatura_text ) : ?>
	<div class="notice notice-error inline"><p><?php echo esc_html( $acfatura_text ); ?></p></div>
<?php endforeach; ?>
<?php if ( $acfatura_can_issue ) : ?>
	<?php foreach ( (array) $acfatura_p['warnings'] as $acfatura_text ) : ?>
		<div class="notice notice-warning inline"><p><?php echo esc_html( $acfatura_text ); ?></p></div>
	<?php endforeach; ?>
	<?php if ( ! empty( $acfatura_answer['mismatch'] ) ) : ?>
		<div class="notice notice-warning inline"><p>
			<?php
			/* translators: 1: invoice total, 2: order total */
			echo esc_html( sprintf( __( 'The invoice total (%1$s) differs from the order total (%2$s). A refund may have been made without selecting items. Check the order; if the invoice is correct with this amount, tick the confirmation box below and sign.', 'ac-fatura-e-arsiv-for-woocommerce' ), $acfatura_money( $acfatura_p['total'] ), $acfatura_money( $acfatura_answer['orderTotal'] ) ) );
			?>
		</p></div>
	<?php endif; ?>
<?php endif; ?>

<?php if ( 'awaiting_sms' === $acfatura_status ) : ?>
	<div class="acfatura-card acfatura-sms acfatura-tone-violet">
		<?php ACFatura_Admin::flash_at( 'sign-start' ); ?>
		<h2><?php esc_html_e( 'Waiting for the SMS code', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></h2>
		<p>
			<?php
			/* translators: %s: masked phone number */
			echo esc_html( sprintf( __( 'GİB sent a code to the phone number %s. When you enter the code, the invoice is signed and this cannot be undone; to cancel it you would have to file a separate request.', 'ac-fatura-e-arsiv-for-woocommerce' ), (string) $state['phoneMasked'] ) );
			?>
		</p>
		<?php ACFatura_Admin::form_open( 'sign-finish', 'order', array( 'order_id' => $acfatura_id ) ); ?>
			<p>
				<label for="acfatura-code"><strong><?php esc_html_e( 'SMS code', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></strong></label><br>
				<input type="text" id="acfatura-code" name="code" maxlength="8" autocomplete="one-time-code" required class="regular-text">
			</p>
			<p>
				<button type="submit" class="button button-primary"><?php esc_html_e( 'Sign', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></button>
				<?php
				ACFatura_Admin::action_button( 'sign-resend', __( 'Resend the code', 'ac-fatura-e-arsiv-for-woocommerce' ), array( 'back' => 'order', 'order_id' => $acfatura_id ) );
				ACFatura_Admin::action_button( 'sign-abort', __( 'Cancel, delete the draft', 'ac-fatura-e-arsiv-for-woocommerce' ), array( 'back' => 'order', 'order_id' => $acfatura_id ), 'button-link acfatura-danger', __( 'Stop signing? All pending drafts at GİB will be deleted.', 'ac-fatura-e-arsiv-for-woocommerce' ) );
				?>
			</p>
		</form>
	</div>
<?php endif; ?>

<?php if ( in_array( $acfatura_status, array( 'signed', 'returned', 'partially_returned', 'cancelled' ), true ) ) : ?>
	<div class="acfatura-card">
		<h2>
			<?php
			/* translators: %s: invoice number */
			echo esc_html( sprintf( __( 'Invoice %s', 'ac-fatura-e-arsiv-for-woocommerce' ), (string) $acfatura_inv['number'] ) );
			?>
		</h2>
		<?php if ( ! empty( $acfatura_inv['signedAt'] ) ) : ?>
			<p class="description">
				<?php
				/* translators: %s: date and time */
				echo esc_html( sprintf( __( 'Signed: %s', 'ac-fatura-e-arsiv-for-woocommerce' ), wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $acfatura_inv['signedAt'] ) ) ) );
				if ( ! empty( $acfatura_inv['emailSentAt'] ) ) {
					/* translators: %s: date and time */
					echo ' · ' . esc_html( sprintf( __( 'E-mailed to the customer: %s', 'ac-fatura-e-arsiv-for-woocommerce' ), wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $acfatura_inv['emailSentAt'] ) ) ) );
				}
				?>
			</p>
		<?php endif; ?>
		<?php if ( 'cancelled' !== $acfatura_status && ! empty( $acfatura_answer['emailFailed'] ) ) : ?>
			<div class="notice notice-warning inline"><p><strong><?php esc_html_e( 'The automatic invoice e-mail could not be sent.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></strong> <?php esc_html_e( 'It was to be sent to the customer automatically after the invoice was signed, but the attempts failed. You can send it by hand with the button below.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p></div>
		<?php endif; ?>
		<p>
			<a class="button button-primary" target="_blank" href="<?php echo esc_url( ACFatura_Admin::document_url( array( 'order_id' => $acfatura_id, 'format' => 'html', 'back' => 'order' ) ) ); ?>"><?php esc_html_e( 'View / print invoice', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></a>
			<a class="button" href="<?php echo esc_url( ACFatura_Admin::document_url( array( 'order_id' => $acfatura_id, 'format' => 'pdf', 'back' => 'order' ) ) ); ?>"><?php esc_html_e( 'Download PDF', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></a>
			<a class="button" href="<?php echo esc_url( ACFatura_Admin::document_url( array( 'order_id' => $acfatura_id, 'format' => 'zip', 'back' => 'order' ) ) ); ?>"><?php esc_html_e( 'Download GİB\'s official file (ZIP)', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></a>
			<?php if ( 'cancelled' !== $acfatura_status && ! empty( $state['mailReady'] ) ) : ?>
				<?php ACFatura_Admin::action_button( 'email', __( 'E-mail to the customer', 'ac-fatura-e-arsiv-for-woocommerce' ), array( 'order_id' => $acfatura_id, 'back' => 'order' ), 'button', __( 'Send the invoice to the customer by e-mail?', 'ac-fatura-e-arsiv-for-woocommerce' ) ); ?>
			<?php endif; ?>
		</p>
		<?php if ( 'signed' === $acfatura_status ) : ?>
			<hr>
			<h3><?php esc_html_e( 'Cancel invoice', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></h3>
			<p class="description"><?php esc_html_e( 'Cancellation is for an invoice issued by mistake or a shipment that never reached the customer, and is made within 8 days of the invoice being delivered to the buyer. A product return does not cancel the invoice.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
			<?php ACFatura_Admin::form_open( 'cancel', 'order', array( 'order_id' => $acfatura_id ) ); ?>
				<p>
					<label for="acfatura-reason"><?php esc_html_e( 'Reason for cancellation', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></label><br>
					<input type="text" id="acfatura-reason" name="reason" class="regular-text" maxlength="300" required>
				</p>
				<p><button type="submit" class="button acfatura-danger" data-acfatura-confirm="<?php esc_attr_e( 'Send a cancellation request to GİB? If GİB accepts, the invoice is cancelled and this cannot be undone.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?>"><?php esc_html_e( 'Create cancellation request', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></button></p>
			</form>
		<?php endif; ?>
	</div>
<?php endif; ?>

<?php if ( 'not_required' === $acfatura_status ) : ?>
	<div class="acfatura-card">
		<p>
			<?php
			$acfatura_reasons = (array) $state['options']['skipReasons'];
			$acfatura_reason  = isset( $acfatura_reasons[ $acfatura_inv['skipReason'] ] ) ? $acfatura_reasons[ $acfatura_inv['skipReason'] ] : '';
			/* translators: %s: reason */
			echo esc_html( sprintf( __( 'This order is marked as "no invoice needed": %s', 'ac-fatura-e-arsiv-for-woocommerce' ), $acfatura_reason ) );
			?>
		</p>
		<p><?php ACFatura_Admin::action_button( 'unskip', __( 'Remove the mark', 'ac-fatura-e-arsiv-for-woocommerce' ), array( 'order_id' => $acfatura_id, 'back' => 'order' ) ); ?></p>
	</div>
<?php endif; ?>

<div class="acfatura-card">
	<h2><?php echo $acfatura_can_issue ? esc_html__( 'Invoice preview', 'ac-fatura-e-arsiv-for-woocommerce' ) : esc_html__( 'Current state of the order', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></h2>
	<p>
		<strong><?php esc_html_e( 'Buyer:', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></strong>
		<?php
		$acfatura_name = trim( $acfatura_order->get_formatted_billing_full_name() );
		// A company invoice is issued to the company name, so show that name, not the person's.
		if ( 'company' === $acfatura_p['recipientKind'] && ! empty( $acfatura_p['recipientName'] ) ) {
			$acfatura_name = (string) $acfatura_p['recipientName'];
		}
		echo esc_html( ( '' !== $acfatura_name ? $acfatura_name : $acfatura_order->get_billing_company() ) . ' · ' . ( isset( $acfatura_kinds[ $acfatura_p['recipientKind'] ] ) ? $acfatura_kinds[ $acfatura_p['recipientKind'] ] : '' ) . ' · ' . $acfatura_p['recipientId'] );
		?>
	</p>
	<table class="widefat striped acfatura-table acfatura-lines">
		<thead>
			<tr>
				<th><?php esc_html_e( 'Goods / service', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></th>
				<th class="acfatura-num"><?php esc_html_e( 'Quantity', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></th>
				<th class="acfatura-num"><?php esc_html_e( 'Unit price', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></th>
				<th class="acfatura-num"><?php esc_html_e( 'Discount', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></th>
				<th class="acfatura-num"><?php esc_html_e( 'VAT', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></th>
				<th class="acfatura-num"><?php esc_html_e( 'Amount (excl. VAT)', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( (array) $acfatura_p['lines'] as $acfatura_line ) : ?>
				<tr>
					<td data-label="<?php esc_attr_e( 'Goods / service', 'ac-fatura-e-arsiv-for-woocommerce' ); ?>"><?php echo esc_html( $acfatura_line['name'] ); ?></td>
					<td class="acfatura-num" data-label="<?php esc_attr_e( 'Quantity', 'ac-fatura-e-arsiv-for-woocommerce' ); ?>"><?php echo esc_html( wc_format_localized_decimal( $acfatura_line['quantity'] ) ); ?></td>
					<td class="acfatura-num" data-label="<?php esc_attr_e( 'Unit price', 'ac-fatura-e-arsiv-for-woocommerce' ); ?>"><?php echo esc_html( $acfatura_money( $acfatura_line['unitPrice'] ) ); ?></td>
					<td class="acfatura-num" data-label="<?php esc_attr_e( 'Discount', 'ac-fatura-e-arsiv-for-woocommerce' ); ?>"><?php echo esc_html( $acfatura_money( $acfatura_line['discount'] ) ); ?></td>
					<td class="acfatura-num" data-label="<?php esc_attr_e( 'VAT', 'ac-fatura-e-arsiv-for-woocommerce' ); ?>">%<?php echo esc_html( wc_format_localized_decimal( $acfatura_line['vatRate'] ) . ' · ' . $acfatura_money( $acfatura_line['vat'] ) ); ?></td>
					<td class="acfatura-num" data-label="<?php esc_attr_e( 'Amount (excl. VAT)', 'ac-fatura-e-arsiv-for-woocommerce' ); ?>"><?php echo esc_html( $acfatura_money( $acfatura_line['net'] ) ); ?></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<p>
		<?php esc_html_e( 'Tax base:', 'ac-fatura-e-arsiv-for-woocommerce' ); ?> <?php echo esc_html( $acfatura_money( $acfatura_p['net'] ) ); ?><br>
		<?php esc_html_e( 'Calculated VAT:', 'ac-fatura-e-arsiv-for-woocommerce' ); ?> <?php echo esc_html( $acfatura_money( $acfatura_p['vat'] ) ); ?><br>
		<strong><?php esc_html_e( 'Amount payable:', 'ac-fatura-e-arsiv-for-woocommerce' ); ?> <?php echo esc_html( $acfatura_money( $acfatura_p['total'] ) ); ?></strong>
	</p>
	<p class="acfatura-note"><strong><?php esc_html_e( 'Note:', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></strong> <?php echo esc_html( $acfatura_p['note'] ); ?></p>
</div>

<?php if ( ! empty( $acfatura_answer['sheet'] ) ) : ?>
	<div class="acfatura-card" id="acfatura-sheet-card">
		<h2><?php esc_html_e( 'Invoice look', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></h2>
		<p>
			<?php
			esc_html_e( 'The invoice as prepared with your template in Settings. You can print it, or save it as a PDF from the print window.', 'ac-fatura-e-arsiv-for-woocommerce' );
			if ( 'signed' !== $acfatura_status ) {
				echo ' ' . esc_html__( 'The invoice has no number yet because it is not signed; this is a preview.', 'ac-fatura-e-arsiv-for-woocommerce' );
			}
			?>
		</p>
		<p class="acfatura-actions">
			<button type="button" class="button" id="acfatura-sheet-print"><?php esc_html_e( 'Print / save as PDF', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></button>
			<a class="button-link" href="<?php echo esc_url( ACFatura_Admin::url( 'settings' ) . '#acfatura-template' ); ?>"><?php esc_html_e( 'Edit template', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></a>
		</p>
		<p class="acfatura-fit-toggle" hidden>
			<button type="button" class="button" data-zoom="<?php esc_attr_e( 'Zoom in', 'ac-fatura-e-arsiv-for-woocommerce' ); ?>" data-fit="<?php esc_attr_e( 'Fit to screen', 'ac-fatura-e-arsiv-for-woocommerce' ); ?>"><?php esc_html_e( 'Zoom in', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></button>
		</p>
		<div class="acfatura-fit" data-width="720"><iframe id="acfatura-sheet" class="acfatura-sheet" title="<?php esc_attr_e( 'Invoice look', 'ac-fatura-e-arsiv-for-woocommerce' ); ?>" sandbox="allow-same-origin allow-modals" srcdoc="<?php echo esc_attr( $acfatura_answer['sheet'] ); ?>"></iframe></div>
	</div>
<?php endif; ?>

<?php if ( $acfatura_can_issue ) : ?>
	<div class="acfatura-card">
		<h2><?php esc_html_e( 'Action', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></h2>
		<?php if ( ! $acfatura_ready ) : ?>
			<p><?php esc_html_e( 'To issue invoices, first complete the setup.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?> <a href="<?php echo esc_url( ACFatura_Admin::url( 'settings' ) ); ?>"><?php esc_html_e( 'Go to Settings', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></a></p>
		<?php elseif ( $acfatura_pending ) : ?>
			<p><?php esc_html_e( 'An invoice is waiting for its SMS code. Sign it or cancel it first.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?> <a href="<?php echo esc_url( ACFatura_Admin::url() ); ?>"><?php esc_html_e( 'Go to Invoices', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></a></p>
		<?php else : ?>
			<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="acfatura-inline">
				<input type="hidden" name="page" value="<?php echo esc_attr( ACFatura_Admin::SLUG ); ?>">
				<input type="hidden" name="tab" value="order">
				<input type="hidden" name="order_id" value="<?php echo esc_attr( $acfatura_id ); ?>">
				<p>
					<label for="acfatura-typed"><?php esc_html_e( 'Buyer\'s TR identity no. / tax no. (optional; if not on the order)', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></label><br>
					<input type="text" id="acfatura-typed" name="typed_id" value="<?php echo esc_attr( $acfatura_typed ); ?>" maxlength="11" inputmode="numeric" class="regular-text">
				</p>
				<?php if ( 'TRY' !== $acfatura_cur ) : ?>
					<p>
						<label for="acfatura-rate">
							<?php
							/* translators: %s: currency code */
							echo esc_html( sprintf( __( 'Exchange rate (TRY per 1 %s)', 'ac-fatura-e-arsiv-for-woocommerce' ), $acfatura_cur ) );
							?>
						</label><br>
						<input type="text" id="acfatura-rate" name="rate" value="<?php echo esc_attr( '' !== $acfatura_rate ? $acfatura_rate : ( ! empty( $acfatura_answer['tcmb']['rate'] ) ? $acfatura_answer['tcmb']['rate'] : '' ) ); ?>" class="small-text">
						<?php if ( ! empty( $acfatura_answer['tcmb']['date'] ) ) : ?>
							<span class="description">
								<?php
								/* translators: %s: date */
								echo esc_html( sprintf( __( 'CBRT foreign-exchange buying rate, %s', 'ac-fatura-e-arsiv-for-woocommerce' ), $acfatura_answer['tcmb']['date'] ) );
								?>
							</span>
						<?php endif; ?>
					</p>
				<?php endif; ?>
				<p><button type="submit" class="button"><?php esc_html_e( 'Update preview', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></button></p>
			</form>

			<?php if ( empty( $acfatura_p['blockers'] ) && ! empty( $acfatura_p['lines'] ) ) : ?>
				<?php
				ACFatura_Admin::form_open(
					'sign-start',
					'order',
					array(
						'order_id' => $acfatura_id,
						'typed_id' => $acfatura_typed,
						'rate'     => '' !== $acfatura_rate ? $acfatura_rate : ( ! empty( $acfatura_answer['tcmb']['rate'] ) ? $acfatura_answer['tcmb']['rate'] : '' ),
					)
				);
				?>
					<?php if ( ! empty( $acfatura_answer['mismatch'] ) && ! empty( $acfatura_answer['consent'] ) ) : ?>
						<p>
							<label>
								<input type="checkbox" name="manual" value="1" required>
								<?php
								/* translators: 1: invoice total, 2: order total */
								echo esc_html( sprintf( __( 'Invoice %1$s, order %2$s.', 'ac-fatura-e-arsiv-for-woocommerce' ), $acfatura_money( $acfatura_p['total'] ), $acfatura_money( $acfatura_answer['orderTotal'] ) ) . ' ' . $acfatura_answer['consent'] );
								?>
							</label>
						</p>
					<?php endif; ?>
					<p>
						<button type="submit" class="button button-primary button-large"><?php esc_html_e( 'Issue invoice and request SMS code', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></button>
						<span class="description"><?php esc_html_e( 'A draft is created at GİB and a code is sent to your phone; the invoice is signed when you enter the code.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></span>
					</p>
				</form>
			<?php endif; ?>
		<?php endif; ?>

		<hr>
		<h3><?php esc_html_e( 'No invoice is needed for this order', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></h3>
		<p class="description"><?php esc_html_e( 'Whether an order may stay without an invoice is your decision, and the responsibility is yours.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
		<?php ACFatura_Admin::form_open( 'skip', 'order', array( 'order_id' => $acfatura_id ) ); ?>
			<p>
				<select name="skip_reason" aria-label="<?php esc_attr_e( 'Reason no invoice is needed', 'ac-fatura-e-arsiv-for-woocommerce' ); ?>">
					<?php foreach ( (array) $state['options']['skipReasons'] as $acfatura_key => $acfatura_label ) : ?>
						<option value="<?php echo esc_attr( $acfatura_key ); ?>"><?php echo esc_html( $acfatura_label ); ?></option>
					<?php endforeach; ?>
				</select>
				<button type="submit" class="button"><?php esc_html_e( 'Mark as no invoice needed', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></button>
			</p>
		</form>
	</div>
<?php endif; ?>
