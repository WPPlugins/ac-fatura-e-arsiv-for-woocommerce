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
$acfatura_result = wc_get_orders(
	array(
		'type'     => 'shop_order',
		'limit'    => 30,
		'paged'    => $acfatura_paged,
		'orderby'  => 'date',
		'order'    => 'DESC',
		'paginate' => true,
		'status'   => array_diff( array_keys( wc_get_order_statuses() ), array( 'wc-checkout-draft' ) ),
	)
);
$acfatura_orders = $acfatura_result->orders;

// The service is the source of truth for invoice status; the orders' meta is brought in line with it.
if ( $acfatura_orders ) {
	$acfatura_ids    = array_map(
		static function ( $o ) {
			return (string) $o->get_id();
		},
		$acfatura_orders
	);
	$acfatura_answer = ACFatura_Api::call( array( 'action' => 'statuses', 'orderIds' => $acfatura_ids ), 20 );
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
		<h2><?php esc_html_e( 'Kurulum', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></h2>
		<p><?php esc_html_e( 'Fatura kesmek şu an kapalı: aşağıdaki adımlar tamamlanınca açılır.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
		<ol class="acfatura-steps">
			<?php foreach ( $state['setup'] as $acfatura_step ) : ?>
				<?php if ( ! empty( $acfatura_step['required'] ) ) : ?>
					<li class="<?php echo ! empty( $acfatura_step['done'] ) ? 'done' : ''; ?>">
						<strong><?php echo esc_html( $acfatura_step['title'] ); ?></strong>
						<?php echo ! empty( $acfatura_step['done'] ) ? '<span class="acfatura-badge acfatura-signed">' . esc_html__( 'Tamam', 'ac-fatura-e-arsiv-for-woocommerce' ) . '</span>' : ''; ?>
						<br><span class="description"><?php echo esc_html( $acfatura_step['text'] ); ?></span>
					</li>
				<?php endif; ?>
			<?php endforeach; ?>
		</ol>
		<p><a class="button button-primary" href="<?php echo esc_url( ACFatura_Admin::url( 'settings' ) ); ?>"><?php esc_html_e( 'Ayarlara git', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></a></p>
	</div>
<?php endif; ?>

<?php if ( $acfatura_pending ) : ?>
	<div class="acfatura-card acfatura-sms acfatura-tone-violet">
		<?php ACFatura_Admin::flash_at( 'sign-start' ); ?>
		<h2>
			<?php
			/* translators: %d: number of invoices */
			echo esc_html( sprintf( _n( '%d fatura SMS kodu bekliyor', '%d fatura SMS kodu bekliyor', (int) $acfatura_pending['count'], 'ac-fatura-e-arsiv-for-woocommerce' ), (int) $acfatura_pending['count'] ) );
			?>
		</h2>
		<p>
			<?php
			/* translators: 1: masked phone number, 2: order numbers */
			echo esc_html( sprintf( __( 'GİB, %1$s numaralı telefona bir kod gönderdi. Kodu girince %2$s için hazırlanan faturalar imzalanır ve geri alınamaz.', 'ac-fatura-e-arsiv-for-woocommerce' ), (string) $state['phoneMasked'], implode( ', ', (array) $acfatura_pending['orderNames'] ) ) );
			?>
		</p>
		<?php ACFatura_Admin::form_open( 'sign-finish' ); ?>
			<p>
				<label for="acfatura-code"><strong><?php esc_html_e( 'SMS kodu', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></strong></label><br>
				<input type="text" id="acfatura-code" name="code" maxlength="8" autocomplete="one-time-code" required class="regular-text">
			</p>
			<p>
				<button type="submit" class="button button-primary"><?php esc_html_e( 'İmzala', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></button>
				<a class="button" href="<?php echo esc_url( ACFatura_Admin::action_url( 'sign-resend' ) ); ?>"><?php esc_html_e( 'Kodu yeniden gönder', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></a>
				<a class="button-link acfatura-danger" href="<?php echo esc_url( ACFatura_Admin::action_url( 'sign-abort' ) ); ?>"><?php esc_html_e( 'Vazgeç, taslakları sil', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></a>
			</p>
		</form>
	</div>
<?php endif; ?>

<p class="acfatura-usage">
	<?php
	/* translators: 1: plan name, 2: invoices used, 3: monthly limit */
	echo esc_html( sprintf( __( 'Paketiniz %1$s: bu ay %2$d / %3$d fatura.', 'ac-fatura-e-arsiv-for-woocommerce' ), $acfatura_plan['label'], (int) $acfatura_plan['used'], (int) $acfatura_plan['limit'] ) );
	?>
	<?php if ( (int) $acfatura_plan['remaining'] <= 3 ) : ?>
		<a href="<?php echo esc_url( ACFatura_Admin::url( 'plan' ) ); ?>"><?php esc_html_e( 'Paketlere bak', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></a>
	<?php endif; ?>
</p>

<?php ACFatura_Admin::form_open( 'sign-start' ); ?>
	<?php if ( $acfatura_ready && ! $acfatura_pending ) : ?>
		<p>
			<button type="submit" class="button button-primary"><?php esc_html_e( 'Seçilenleri kes ve SMS iste', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></button>
			<button type="button" class="button" id="acfatura-select-ready"><?php esc_html_e( 'İmzaya hazır olanları seç', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></button>
			<span class="description">
				<?php
				/* translators: %d: maximum number of invoices in one signing */
				echo esc_html( sprintf( __( 'Seçtiğiniz siparişlerin faturaları tek SMS koduyla birlikte imzalanır (bir seferde en fazla %d).', 'ac-fatura-e-arsiv-for-woocommerce' ), (int) $state['options']['maxBatch'] ) );
				?>
			</span>
		</p>
	<?php endif; ?>

	<table class="widefat striped acfatura-table acfatura-invoices">
		<thead>
			<tr>
				<td class="check-column"><input type="checkbox" id="acfatura-all" aria-label="<?php esc_attr_e( 'Tümünü seç', 'ac-fatura-e-arsiv-for-woocommerce' ); ?>"></td>
				<th><?php esc_html_e( 'Sipariş', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></th>
				<th><?php esc_html_e( 'Tarih', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></th>
				<th><?php esc_html_e( 'Müşteri', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></th>
				<th class="acfatura-num"><?php esc_html_e( 'Toplam', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></th>
				<th><?php esc_html_e( 'Sipariş durumu', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></th>
				<th><?php esc_html_e( 'Fatura', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></th>
				<th><?php esc_html_e( 'İşlem', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php if ( ! $acfatura_orders ) : ?>
				<tr><td colspan="8"><?php esc_html_e( 'Henüz sipariş yok.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></td></tr>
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
							<input type="checkbox" name="order_ids[]" value="<?php echo esc_attr( $acfatura_order->get_id() ); ?>" data-status="<?php echo esc_attr( $acfatura_status ); ?>">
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
							<?php echo in_array( $acfatura_status, array( '', 'ready', 'cancelled' ), true ) ? esc_html__( 'Faturayı kes', 'ac-fatura-e-arsiv-for-woocommerce' ) : esc_html__( 'Faturayı aç', 'ac-fatura-e-arsiv-for-woocommerce' ); ?>
						</a>
						<a class="button button-small" href="<?php echo esc_url( $acfatura_order->get_edit_order_url() ); ?>"><?php esc_html_e( 'Siparişe git', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></a>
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
