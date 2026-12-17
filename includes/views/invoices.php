<?php
/**
 * The invoice list: recent orders with their invoice status, and signing.
 *
 * @package ACFatura
 * @var array $state Service state.
 */

defined( 'ABSPATH' ) || exit;

// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- paging only.
$acfatura_paged  = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
$acfatura_result = ACFatura_Admin::list_orders();
$acfatura_orders = $acfatura_result->orders;

// The service is the source of truth for invoice status; the orders' meta is brought in line with it.
if ( $acfatura_orders ) {
	$acfatura_ids    = array_map(
		static function ( $o ) {
			return (string) $o->get_id();
		},
		$acfatura_orders
	);
	// The statuses came with the state; they are asked for on their own only when they did not.
	$acfatura_answer = isset( $state['invoices'] ) ? $state : ACFatura_Api::call( array( 'action' => 'statuses', 'orderIds' => $acfatura_ids ), 10 );
	if ( ! empty( $acfatura_answer['invoices'] ) ) {
		ACFatura_Orders::store_statuses( $acfatura_answer['invoices'] );
		$acfatura_orders = array_map( 'wc_get_order', $acfatura_ids );
	}
}

$acfatura_ready   = ! empty( $state['setupComplete'] );
$acfatura_pending = ! empty( $state['pending'] ) ? $state['pending'] : null;
$acfatura_plan    = $state['plan'];
?>

<?php if ( ! $acfatura_ready ) : ?>
	<div class="acfatura-card acfatura-tone-green">
		<h2><?php esc_html_e( 'Setup', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></h2>
		<p><?php esc_html_e( 'Issuing invoices is off for now: it opens once the steps below are done.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
		<ol class="acfatura-steps">
			<?php foreach ( $state['setup'] as $acfatura_step ) : ?>
				<?php if ( ! empty( $acfatura_step['required'] ) ) : ?>
					<li class="<?php echo ! empty( $acfatura_step['done'] ) ? 'done' : ''; ?>">
						<strong><?php echo esc_html( $acfatura_step['title'] ); ?></strong>
						<?php echo ! empty( $acfatura_step['done'] ) ? '<span class="acfatura-badge acfatura-signed">' . esc_html__( 'Done', 'ac-fatura-e-arsiv-for-woocommerce' ) . '</span>' : ''; ?>
						<br><span class="description"><?php echo esc_html( $acfatura_step['text'] ); ?></span>
					</li>
				<?php endif; ?>
			<?php endforeach; ?>
		</ol>
		<p><a class="button button-primary" href="<?php echo esc_url( ACFatura_Admin::url( 'settings' ) ); ?>"><?php esc_html_e( 'Go to Settings', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></a></p>
	</div>
<?php endif; ?>

<?php if ( $acfatura_pending ) : ?>
	<div class="acfatura-card acfatura-sms acfatura-tone-violet">
		<?php ACFatura_Admin::flash_at( 'sign-start' ); ?>
		<h2>
			<?php
			/* translators: %d: number of invoices */
			echo esc_html( sprintf( _n( '%d invoice is waiting for the SMS code', '%d invoices are waiting for the SMS code', (int) $acfatura_pending['count'], 'ac-fatura-e-arsiv-for-woocommerce' ), (int) $acfatura_pending['count'] ) );
			?>
		</h2>
		<p>
			<?php
			/* translators: 1: masked phone number, 2: order numbers */
			echo esc_html( sprintf( __( 'GİB sent a code to the phone number %1$s. When you enter the code, the invoices prepared for %2$s are signed and this cannot be undone.', 'ac-fatura-e-arsiv-for-woocommerce' ), (string) $state['phoneMasked'], implode( ', ', (array) $acfatura_pending['orderNames'] ) ) );
			?>
		</p>
		<?php ACFatura_Admin::form_open( 'sign-finish' ); ?>
			<p>
				<label for="acfatura-code"><strong><?php esc_html_e( 'SMS code', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></strong></label><br>
				<input type="text" id="acfatura-code" name="code" maxlength="8" autocomplete="one-time-code" required class="regular-text">
			</p>
			<p>
				<button type="submit" class="button button-primary"><?php esc_html_e( 'Sign', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></button>
				<?php
				ACFatura_Admin::action_button( 'sign-resend', __( 'Resend the code', 'ac-fatura-e-arsiv-for-woocommerce' ) );
				ACFatura_Admin::action_button( 'sign-abort', __( 'Cancel, delete the drafts', 'ac-fatura-e-arsiv-for-woocommerce' ), array(), 'button-link acfatura-danger', __( 'Stop signing? The drafts at GİB will be deleted.', 'ac-fatura-e-arsiv-for-woocommerce' ) );
				?>
			</p>
		</form>
	</div>
<?php endif; ?>

<p class="acfatura-usage">
	<?php
	/* translators: 1: plan name, 2: invoices used, 3: monthly limit */
	echo esc_html( sprintf( __( 'Your plan is %1$s: %2$d / %3$d invoices this month.', 'ac-fatura-e-arsiv-for-woocommerce' ), $acfatura_plan['label'], (int) $acfatura_plan['used'], (int) $acfatura_plan['limit'] ) );
	?>
	<?php if ( (int) $acfatura_plan['remaining'] <= 3 ) : ?>
		<a href="<?php echo esc_url( ACFatura_Admin::url( 'plan' ) ); ?>"><?php esc_html_e( 'See plans', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></a>
	<?php endif; ?>
</p>

<?php ACFatura_Admin::form_open( 'sign-start' ); ?>
	<?php if ( $acfatura_ready && ! $acfatura_pending ) : ?>
		<p>
			<button type="submit" class="button button-primary"><?php esc_html_e( 'Issue selected and request SMS', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></button>
			<button type="button" class="button" id="acfatura-select-ready"><?php esc_html_e( 'Select those ready to sign', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></button>
			<span class="description">
				<?php
				/* translators: %d: maximum number of invoices in one signing */
				echo esc_html( sprintf( __( 'The invoices of the orders you select are signed together with a single SMS code (at most %d at a time).', 'ac-fatura-e-arsiv-for-woocommerce' ), (int) $state['options']['maxBatch'] ) );
				?>
			</span>
		</p>
	<?php endif; ?>

	<table class="widefat striped acfatura-table acfatura-invoices">
		<thead>
			<tr>
				<td class="check-column"><input type="checkbox" id="acfatura-all" aria-label="<?php esc_attr_e( 'Select all', 'ac-fatura-e-arsiv-for-woocommerce' ); ?>"></td>
				<th><?php esc_html_e( 'Order', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></th>
				<th><?php esc_html_e( 'Date', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></th>
				<th><?php esc_html_e( 'Customer', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></th>
				<th class="acfatura-num"><?php esc_html_e( 'Total', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></th>
				<th><?php esc_html_e( 'Order status', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></th>
				<th><?php esc_html_e( 'Invoice', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></th>
				<th><?php esc_html_e( 'Action', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php if ( ! $acfatura_orders ) : ?>
				<tr><td colspan="8"><?php esc_html_e( 'No orders yet.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></td></tr>
			<?php endif; ?>
			<?php foreach ( $acfatura_orders as $acfatura_order ) : ?>
				<?php
				if ( ! $acfatura_order ) {
					continue;
				}
				$acfatura_status     = (string) $acfatura_order->get_meta( '_acfatura_status' );
				$acfatura_selectable = $acfatura_ready && ! $acfatura_pending && in_array( $acfatura_status, array( '', 'ready', 'cancelled' ), true );
				$acfatura_view       = ACFatura_Admin::url( 'order', array( 'order_id' => $acfatura_order->get_id() ) );
				$acfatura_created    = $acfatura_order->get_date_created();
				?>
				<tr data-acfatura-href="<?php echo esc_url( $acfatura_view ); ?>">
					<th class="check-column">
						<?php if ( $acfatura_selectable ) : ?>
							<input type="checkbox" name="order_ids[]" value="<?php echo esc_attr( $acfatura_order->get_id() ); ?>" aria-label="<?php /* translators: %s: order number */ echo esc_attr( sprintf( __( 'Select order #%s', 'ac-fatura-e-arsiv-for-woocommerce' ), $acfatura_order->get_order_number() ) ); ?>" data-status="<?php echo esc_attr( $acfatura_status ); ?>">
						<?php endif; ?>
					</th>
					<td><a href="<?php echo esc_url( $acfatura_view ); ?>"><strong>#<?php echo esc_html( $acfatura_order->get_order_number() ); ?></strong></a></td>
					<td><?php echo esc_html( $acfatura_created ? wc_format_datetime( $acfatura_created, get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ) : '' ); ?></td>
					<td><?php echo esc_html( trim( $acfatura_order->get_formatted_billing_full_name() ) ? $acfatura_order->get_formatted_billing_full_name() : $acfatura_order->get_billing_company() ); ?></td>
					<td class="acfatura-num"><?php echo wp_kses_post( $acfatura_order->get_formatted_order_total() ); ?></td>
					<td><?php echo esc_html( wc_get_order_status_name( $acfatura_order->get_status() ) ); ?></td>
					<td><?php echo wp_kses_post( ACFatura_Orders::badge( $acfatura_order ) ); ?></td>
					<td>
						<a class="button button-small" href="<?php echo esc_url( $acfatura_view ); ?>">
							<?php echo in_array( $acfatura_status, array( '', 'ready', 'cancelled' ), true ) ? esc_html__( 'Issue invoice', 'ac-fatura-e-arsiv-for-woocommerce' ) : esc_html__( 'Open invoice', 'ac-fatura-e-arsiv-for-woocommerce' ); ?>
						</a>
						<a class="button button-small" href="<?php echo esc_url( $acfatura_order->get_edit_order_url() ); ?>"><?php esc_html_e( 'Go to order', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></a>
					</td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
</form>

<?php
$acfatura_links = paginate_links(
	array(
		'base'    => add_query_arg( 'paged', '%#%', ACFatura_Admin::url() ),
		'format'  => '',
		'current' => $acfatura_paged,
		'total'   => max( 1, (int) $acfatura_result->max_num_pages ),
	)
);
if ( $acfatura_links ) {
	echo '<div class="tablenav"><div class="tablenav-pages">' . wp_kses_post( $acfatura_links ) . '</div></div>';
}
