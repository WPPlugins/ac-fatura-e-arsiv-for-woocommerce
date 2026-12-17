<?php
/**
 * Plans, and paying for one by card or bank transfer.
 *
 * @package ACFatura
 * @var array $state Service state.
 */

defined( 'ABSPATH' ) || exit;

// The plans came with the state; they are asked for on their own only when they did not.
$acfatura_b = isset( $state['billing'] ) ? $state['billing'] : ACFatura_Api::call( array( 'action' => 'billing' ), 10 );
if ( empty( $acfatura_b['ok'] ) ) {
	echo '<div class="notice notice-error inline"><p>' . esc_html( isset( $acfatura_b['message'] ) ? $acfatura_b['message'] : '' ) . '</p></div>';
	return;
}
$acfatura_plan    = $state['plan'];
$acfatura_current = $acfatura_b['current'];
$acfatura_payment = ! empty( $acfatura_b['payment'] ) ? $acfatura_b['payment'] : null;
$acfatura_bank    = ! empty( $acfatura_b['bank'] ) ? $acfatura_b['bank'] : null;
$acfatura_labels  = array();
foreach ( $acfatura_b['plans'] as $acfatura_item ) {
	$acfatura_labels[ $acfatura_item['key'] ] = $acfatura_item['label'];
}
$acfatura_tl   = static function ( $n ) {
	return number_format_i18n( (float) $n ) . ' TL';
};
$acfatura_date = static function ( $iso ) {
	return wp_date( get_option( 'date_format' ), strtotime( $iso ) );
};
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only preselects a plan in the form.
$acfatura_pick = isset( $_GET['buy'] ) ? sanitize_key( wp_unslash( $_GET['buy'] ) ) : $acfatura_current['key'];
// Promotion code (same pool as the Shopify app): opens Standart 1000 free for the code's days.
$acfatura_promo = ! empty( $acfatura_b['promo'] ) && is_array( $acfatura_b['promo'] ) ? $acfatura_b['promo'] : null;
$acfatura_free  = 'free' === $acfatura_current['key'];
// AC Pazaryerleri's invoice add-on gives the plan in force; the plans it covers are not sold meanwhile.
$acfatura_pack   = ! empty( $acfatura_b['pack'] ) && is_array( $acfatura_b['pack'] ) ? $acfatura_b['pack'] : null;
$acfatura_covers = $acfatura_pack && ! empty( $acfatura_pack['covers'] ) ? (array) $acfatura_pack['covers'] : array();
?>

<div class="acfatura-card">
	<h2><?php esc_html_e( 'Your plan', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></h2>
	<p>
		<strong><?php echo esc_html( $acfatura_plan['label'] ); ?></strong> ·
		<?php
		/* translators: 1: invoices used, 2: monthly limit */
		echo esc_html( sprintf( __( '%1$d / %2$d invoices this month', 'ac-fatura-e-arsiv-for-woocommerce' ), (int) $acfatura_plan['used'], (int) $acfatura_plan['limit'] ) );
		?>
		<?php if ( ! empty( $acfatura_current['until'] ) && ! empty( $acfatura_current['provisional'] ) ) : ?>
			<span class="acfatura-badge acfatura-awaiting_sms">
				<?php
				/* translators: %s: date */
				echo esc_html( sprintf( __( 'Payment is being checked; open temporarily until %s', 'ac-fatura-e-arsiv-for-woocommerce' ), $acfatura_date( $acfatura_current['until'] ) ) );
				?>
			</span>
		<?php elseif ( ! empty( $acfatura_current['until'] ) ) : ?>
			<span class="acfatura-badge <?php echo ! empty( $acfatura_current['inGrace'] ) ? 'acfatura-cancelled' : 'acfatura-signed'; ?>">
				<?php
				if ( ! empty( $acfatura_current['inGrace'] ) ) {
					// The plan stays open for the grace days after its end; the merchant renews within them.
					$acfatura_grace_end = strtotime( $acfatura_current['until'] ) + (int) $acfatura_b['graceDays'] * DAY_IN_SECONDS;
					/* translators: %s: date */
					echo esc_html( sprintf( __( 'Your plan has expired; you need to renew it by %s', 'ac-fatura-e-arsiv-for-woocommerce' ), wp_date( get_option( 'date_format' ), $acfatura_grace_end ) ) );
				} else {
					/* translators: %s: date */
					echo esc_html( sprintf( __( 'until %s', 'ac-fatura-e-arsiv-for-woocommerce' ), $acfatura_date( $acfatura_current['until'] ) ) );
				}
				?>
			</span>
		<?php endif; ?>
	</p>
	<?php if ( $acfatura_pack ) : ?>
		<div class="acfatura-promo" role="status">
			<p><strong><?php esc_html_e( 'Included in your AC Pazaryerleri plan', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></strong></p>
			<p>
				<?php
				/* translators: %s: date */
				echo esc_html( sprintf( __( 'As long as your plan with invoicing in AC Pazaryerleri runs, you have AC Fatura Standart 1000: 1,000 invoices a month and every feature. You do not pay separately for AC Fatura. Your plan is paid until %s; this date moves on by itself as it renews.', 'ac-fatura-e-arsiv-for-woocommerce' ), $acfatura_date( $acfatura_pack['until'] ) ) );
				?>
			</p>
			<?php if ( ! empty( $acfatura_pack['own'] ) ) : ?>
				<p>
					<?php
					$acfatura_own = $acfatura_pack['own'];
					/* translators: 1: plan name, 2: date */
					echo esc_html( sprintf( __( 'Your own paid %1$s plan is also valid until %2$s. If your Pazaryerleri plan ends before that, you continue with your own plan.', 'ac-fatura-e-arsiv-for-woocommerce' ), isset( $acfatura_labels[ $acfatura_own['plan'] ] ) ? $acfatura_labels[ $acfatura_own['plan'] ] : $acfatura_own['plan'], $acfatura_date( $acfatura_own['until'] ) ) );
					?>
				</p>
			<?php endif; ?>
		</div>
	<?php endif; ?>
	<?php if ( $acfatura_promo && empty( $acfatura_current['inGrace'] ) ) : ?>
		<?php ACFatura_Admin::flash_at( 'promo-redeem' ); ?>
		<div class="acfatura-promo" role="status">
			<p><strong>
				<?php
				/* translators: %s: date */
				echo esc_html( sprintf( __( 'Your promo code is active: the Standart 1000 plan is free until %s', 'ac-fatura-e-arsiv-for-woocommerce' ), $acfatura_date( $acfatura_promo['until'] ) ) );
				?>
			</strong></p>
			<p><?php esc_html_e( 'You are not charged for this period and nothing is charged automatically afterwards. If you want to continue, you can buy your plan below by card or by bank transfer / EFT before the period ends; if you do not, your site returns to the Free plan after a short grace period.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
		</div>
	<?php elseif ( $acfatura_free && ! $acfatura_payment ) : ?>
		<div class="acfatura-promo-form">
			<?php ACFatura_Admin::form_open( 'promo-redeem', 'plan' ); ?>
				<label for="acfatura-promo"><?php esc_html_e( 'Have a promo code?', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></label>
				<span class="acfatura-inline">
					<input type="text" id="acfatura-promo" name="promo_code" placeholder="ACF-XXXX-XXXX" maxlength="20" autocomplete="off" required>
					<button type="submit" class="button"><?php esc_html_e( 'Apply code', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></button>
				</span>
			</form>
		</div>
	<?php endif; ?>
	<?php if ( ! empty( $acfatura_b['perks'] ) ) : ?>
		<p class="acfatura-perks"><?php echo esc_html( $acfatura_b['perks'] ); ?></p>
	<?php endif; ?>
	<p class="description"><?php esc_html_e( 'The counter resets at the start of each month; cancelled invoices count too. Every feature is open on every plan, the Free plan included; plans differ only in the number of invoices a month.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
</div>

<?php
// The Shopify app's plan cards: name, who it is for, price, monthly limit, what it includes.
$acfatura_tagline = array(
	'free'  => __( 'For trying it out', 'ac-fatura-e-arsiv-for-woocommerce' ),
	's100'  => __( 'Stores with regular sales', 'ac-fatura-e-arsiv-for-woocommerce' ),
	's1000' => __( 'Busy stores', 'ac-fatura-e-arsiv-for-woocommerce' ),
	's2000' => __( 'Very busy stores', 'ac-fatura-e-arsiv-for-woocommerce' ),
);
$acfatura_points  = array(
	__( 'Issuing invoices, signing by SMS, cancellation', 'ac-fatura-e-arsiv-for-woocommerce' ),
	__( 'Automatic e-mail to the customer once signed (PDF attached)', 'ac-fatura-e-arsiv-for-woocommerce' ),
	__( 'E-mail with your logo and design; you can edit the text', 'ac-fatura-e-arsiv-for-woocommerce' ),
	__( 'Bulk signing with a single SMS code', 'ac-fatura-e-arsiv-for-woocommerce' ),
);
$acfatura_popular = 's100';
// Card payment (PayTR) is offered when the service has it set up; bank transfer stays as the other way.
$acfatura_card    = ! empty( $acfatura_b['card'] );
$acfatura_can_buy = ( $acfatura_bank || $acfatura_card ) && ! $acfatura_payment;
// Founder offer: price, texts and remaining places all come from the service.
$acfatura_founder = ! empty( $acfatura_b['founder'] ) && is_array( $acfatura_b['founder'] ) ? $acfatura_b['founder'] : null;
?>
<div class="acfatura-plans">
	<?php foreach ( $acfatura_b['plans'] as $acfatura_item ) : ?>
		<?php
		$acfatura_is_current = $acfatura_item['key'] === $acfatura_current['key'];
		// Not recommended while the Pazaryerleri add-on makes buying it unnecessary ("Gerekmez").
		$acfatura_is_popular = $acfatura_popular === $acfatura_item['key'] && ! $acfatura_is_current && ! in_array( $acfatura_item['key'], $acfatura_covers, true );
		$acfatura_paid       = (int) $acfatura_item['price'] > 0;
		$acfatura_is_founder = $acfatura_founder && $acfatura_founder['plan'] === $acfatura_item['key'];
		$acfatura_covered    = in_array( $acfatura_item['key'], $acfatura_covers, true );
		$acfatura_included   = $acfatura_covered && $acfatura_is_current;
		?>
		<div class="acfatura-plan<?php echo $acfatura_is_current ? ' current' : ''; ?><?php echo $acfatura_is_popular || $acfatura_is_founder ? ' popular' : ''; ?>">
			<?php if ( $acfatura_included ) : ?>
				<span class="acfatura-pill"><?php esc_html_e( 'Included in your Pazaryerleri plan', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></span>
			<?php elseif ( $acfatura_is_current ) : ?>
				<span class="acfatura-pill"><?php esc_html_e( 'Your plan', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></span>
			<?php elseif ( $acfatura_is_founder ) : ?>
				<span class="acfatura-pill acfatura-pill-grad"><?php echo esc_html( $acfatura_founder['badge'] ); ?></span>
			<?php elseif ( $acfatura_is_popular ) : ?>
				<span class="acfatura-pill acfatura-pill-grad"><?php esc_html_e( 'Recommended', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></span>
			<?php endif; ?>
			<div>
				<h3><?php echo esc_html( $acfatura_item['label'] ); ?></h3>
				<p class="acfatura-plan-tag"><?php echo esc_html( isset( $acfatura_tagline[ $acfatura_item['key'] ] ) ? $acfatura_tagline[ $acfatura_item['key'] ] : '' ); ?></p>
			</div>
			<p class="price">
				<?php if ( $acfatura_paid ) : ?>
					<strong><?php echo esc_html( $acfatura_tl( $acfatura_item['price'] ) ); ?></strong> <span><?php esc_html_e( '/ month, VAT included', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></span>
				<?php else : ?>
					<strong>0 TL</strong> <span><?php esc_html_e( 'free', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></span>
				<?php endif; ?>
			</p>
			<?php if ( $acfatura_is_founder ) : ?>
				<div class="acfatura-founder">
					<strong><?php echo esc_html( $acfatura_founder['price'] ); ?></strong>
					<span><?php echo esc_html( $acfatura_founder['line'] ); ?></span>
				</div>
			<?php endif; ?>
			<p class="acfatura-plan-limit"><?php echo esc_html( $acfatura_item['text'] ); ?></p>
			<ul>
				<?php if ( $acfatura_paid ) : ?>
					<li><?php esc_html_e( 'Everything in the Free plan', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></li>
				<?php else : ?>
					<?php foreach ( $acfatura_points as $acfatura_point ) : ?>
						<li><?php echo esc_html( $acfatura_point ); ?></li>
					<?php endforeach; ?>
				<?php endif; ?>
			</ul>
			<?php if ( $acfatura_included ) : ?>
				<span class="button" aria-disabled="true"><?php esc_html_e( 'Included in your Pazaryerleri plan', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></span>
			<?php elseif ( $acfatura_covered ) : ?>
				<span class="button" aria-disabled="true"><?php esc_html_e( 'Not needed', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></span>
			<?php elseif ( ! $acfatura_paid || $acfatura_is_current ) : ?>
				<span class="button" aria-disabled="true"><?php echo $acfatura_is_current ? esc_html__( 'Your plan', 'ac-fatura-e-arsiv-for-woocommerce' ) : esc_html__( 'Free plan', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></span>
			<?php elseif ( $acfatura_can_buy && $acfatura_is_founder ) : ?>
				<span class="acfatura-plan-buttons">
					<a class="button button-primary" href="<?php echo esc_url( ACFatura_Admin::url( 'plan', array( 'buy' => 'founder' ) ) . '#acfatura-buy' ); ?>"><?php echo esc_html( $acfatura_founder['button'] ); ?></a>
					<a class="button" href="<?php echo esc_url( ACFatura_Admin::url( 'plan', array( 'buy' => $acfatura_item['key'] ) ) . '#acfatura-buy' ); ?>"><?php esc_html_e( 'Choose monthly', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></a>
				</span>
			<?php elseif ( $acfatura_can_buy ) : ?>
				<a class="button<?php echo $acfatura_is_popular ? ' button-primary' : ''; ?>" href="<?php echo esc_url( ACFatura_Admin::url( 'plan', array( 'buy' => $acfatura_item['key'] ) ) . '#acfatura-buy' ); ?>"><?php esc_html_e( 'Choose this plan', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></a>
			<?php endif; ?>
		</div>
	<?php endforeach; ?>
</div>
<p class="description"><?php esc_html_e( 'For more than 2,000 invoices a month, contact us (Help tab).', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>

<?php if ( $acfatura_payment && 'card' === ( isset( $acfatura_payment['method'] ) ? $acfatura_payment['method'] : '' ) ) : ?>
	<div class="acfatura-card acfatura-sms acfatura-tone-violet" id="acfatura-buy">
		<?php ACFatura_Admin::flash_at( 'billing' ); ?>
		<?php ACFatura_Admin::flash_at( 'billing-request' ); ?>
		<h2><?php esc_html_e( 'Card payment', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></h2>
		<table class="acfatura-bank">
			<tr><th><?php esc_html_e( 'Plan', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></th><td><?php echo esc_html( ( isset( $acfatura_labels[ $acfatura_payment['plan'] ] ) ? $acfatura_labels[ $acfatura_payment['plan'] ] : $acfatura_payment['plan'] ) . ' · ' . (int) $acfatura_payment['months'] . ' ' . __( 'month(s)', 'ac-fatura-e-arsiv-for-woocommerce' ) ); ?></td></tr>
			<tr><th><?php esc_html_e( 'Amount', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></th><td><strong><?php echo esc_html( $acfatura_tl( $acfatura_payment['amount'] ) ); ?></strong> (<?php esc_html_e( 'VAT included', 'ac-fatura-e-arsiv-for-woocommerce' ); ?>)</td></tr>
		</table>
		<?php if ( ! empty( $acfatura_payment['closed'] ) ) : ?>
			<div class="notice notice-warning inline"><p><?php echo esc_html( $acfatura_payment['closed'] ); ?></p></div>
		<?php endif; ?>
		<?php if ( ! empty( $acfatura_payment['failed'] ) ) : ?>
			<div class="notice notice-error inline"><p><?php esc_html_e( 'The last attempt was not completed; no money was taken from your card. You can try again, or cancel the request and pay by bank transfer.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p></div>
		<?php endif; ?>
		<p><?php esc_html_e( 'The payment page opens in a new tab. Your card details are entered on PayTR\'s secure payment page and never reach us. For instalment options, the bank\'s instalment charge is paid by the buyer. Once the payment is approved your plan opens at once; refresh this page.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
		<p>
			<?php if ( empty( $acfatura_payment['closed'] ) ) : ?>
				<a class="button button-primary" href="<?php echo esc_url( $acfatura_payment['payUrl'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Open payment page', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></a>
			<?php endif; ?>
			<?php ACFatura_Admin::action_button( 'billing-cancel', __( 'Cancel request', 'ac-fatura-e-arsiv-for-woocommerce' ), array( 'payment_id' => $acfatura_payment['id'], 'back' => 'plan' ), 'button-link acfatura-danger', __( 'Cancel the payment request? Do not cancel if you have already paid.', 'ac-fatura-e-arsiv-for-woocommerce' ) ); ?>
		</p>
	</div>
<?php elseif ( $acfatura_payment && $acfatura_bank ) : ?>
	<div class="acfatura-card acfatura-sms acfatura-tone-violet">
		<?php ACFatura_Admin::flash_at( 'billing' ); ?>
		<?php ACFatura_Admin::flash_at( 'billing-request' ); ?>
		<h2><?php echo 'claimed' === $acfatura_payment['status'] ? esc_html__( 'Your payment is being checked', 'ac-fatura-e-arsiv-for-woocommerce' ) : esc_html__( 'Bank transfer / EFT details', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></h2>
		<table class="acfatura-bank">
			<tr><th><?php esc_html_e( 'Plan', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></th><td><?php echo esc_html( ( isset( $acfatura_labels[ $acfatura_payment['plan'] ] ) ? $acfatura_labels[ $acfatura_payment['plan'] ] : $acfatura_payment['plan'] ) . ' · ' . (int) $acfatura_payment['months'] . ' ' . __( 'month(s)', 'ac-fatura-e-arsiv-for-woocommerce' ) ); ?></td></tr>
			<tr><th><?php esc_html_e( 'Recipient', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></th><td><?php echo esc_html( $acfatura_bank['name'] . ( ! empty( $acfatura_bank['bank'] ) ? ' · ' . $acfatura_bank['bank'] : '' ) ); ?></td></tr>
			<tr><th>IBAN</th><td><code><?php echo esc_html( $acfatura_bank['iban'] ); ?></code></td></tr>
			<tr><th><?php esc_html_e( 'Amount', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></th><td><strong><?php echo esc_html( $acfatura_tl( $acfatura_payment['amount'] ) ); ?></strong> (<?php esc_html_e( 'VAT included', 'ac-fatura-e-arsiv-for-woocommerce' ); ?>)</td></tr>
			<tr><th><?php esc_html_e( 'Reference', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></th><td><code><?php echo esc_html( $acfatura_payment['code'] ); ?></code> <span class="description"><?php esc_html_e( 'Write only this code in the transfer reference.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></span></td></tr>
		</table>
		<?php if ( 'requested' === $acfatura_payment['status'] ) : ?>
			<?php if ( ! empty( $acfatura_payment['closed'] ) ) : ?>
				<div class="notice notice-warning inline"><p><?php echo esc_html( $acfatura_payment['closed'] . ' ' . __( 'If you have already made the transfer, press "I have paid"; if not, do not pay for this request.', 'ac-fatura-e-arsiv-for-woocommerce' ) ); ?></p></div>
			<?php endif; ?>
			<p>
				<?php
				/* translators: %d: hours */
				echo esc_html( sprintf( __( 'After making the transfer, press the button below. On this GİB account\'s first notice your plan opens temporarily at once (%d hours); otherwise it opens once your payment is checked (usually 1 business day). Your invoice is sent by e-mail.', 'ac-fatura-e-arsiv-for-woocommerce' ), (int) $acfatura_b['provisionalHours'] ) );
				?>
			</p>
			<p>
				<?php
				ACFatura_Admin::action_button( 'billing-claim', __( 'I have paid', 'ac-fatura-e-arsiv-for-woocommerce' ), array( 'payment_id' => $acfatura_payment['id'], 'back' => 'plan' ), 'button button-primary', __( 'You are reporting that you have made the transfer. Continue?', 'ac-fatura-e-arsiv-for-woocommerce' ) );
				ACFatura_Admin::action_button( 'billing-cancel', __( 'Cancel request', 'ac-fatura-e-arsiv-for-woocommerce' ), array( 'payment_id' => $acfatura_payment['id'], 'back' => 'plan' ), 'button-link acfatura-danger', __( 'Cancel the payment request? Do not cancel if you have already made the transfer.', 'ac-fatura-e-arsiv-for-woocommerce' ) );
				?>
			</p>
		<?php else : ?>
			<p><?php esc_html_e( 'Your notice has reached us. Your payment is usually checked within 1 business day; we will let you know the result by e-mail.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
		<?php endif; ?>
	</div>
<?php elseif ( ! $acfatura_bank && ! $acfatura_card ) : ?>
	<div class="acfatura-card acfatura-tone-blue">
		<h2><?php esc_html_e( 'Buying a plan', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></h2>
		<p><?php esc_html_e( 'Paid plans open very soon. Until then you can use the Free plan with every feature; if you need more invoices, write to us from the Help tab.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
	</div>
<?php else : ?>
	<div class="acfatura-card acfatura-tone-blue" id="acfatura-buy">
		<h2><?php echo $acfatura_card && $acfatura_bank ? esc_html__( 'Buy or renew a plan (card or bank transfer)', 'ac-fatura-e-arsiv-for-woocommerce' ) : ( $acfatura_card ? esc_html__( 'Buy or renew a plan (card)', 'ac-fatura-e-arsiv-for-woocommerce' ) : esc_html__( 'Buy or renew a plan (bank transfer / EFT)', 'ac-fatura-e-arsiv-for-woocommerce' ) ); ?></h2>
		<?php if ( ! empty( $acfatura_b['change'] ) ) : ?>
			<div class="notice notice-info inline"><p><?php echo esc_html( $acfatura_b['change'] ); ?></p></div>
		<?php endif; ?>
		<?php ACFatura_Admin::form_open( 'billing-request', 'plan', 'founder' === $acfatura_pick && $acfatura_founder ? array( 'founder' => '1' ) : array() ); ?>
		<?php if ( 'founder' === $acfatura_pick && $acfatura_founder ) : ?>
			<div class="acfatura-founder acfatura-founder-pick">
				<strong>
					<?php
					echo esc_html( ( isset( $acfatura_labels[ $acfatura_founder['plan'] ] ) ? $acfatura_labels[ $acfatura_founder['plan'] ] : $acfatura_founder['plan'] ) . ' · ' . (int) $acfatura_founder['months'] . ' ' . __( 'month(s)', 'ac-fatura-e-arsiv-for-woocommerce' ) . ' · ' . $acfatura_tl( $acfatura_founder['amount'] ) );
					?>
					(<?php esc_html_e( 'VAT included', 'ac-fatura-e-arsiv-for-woocommerce' ); ?>)
				</strong>
				<span><?php echo esc_html( $acfatura_founder['badge'] . '. ' . $acfatura_founder['line'] ); ?></span>
				<a href="<?php echo esc_url( ACFatura_Admin::url( 'plan' ) . '#acfatura-buy' ); ?>"><?php esc_html_e( 'Choose another plan', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></a>
			</div>
		<?php else : ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="acfatura-plan"><?php esc_html_e( 'Plan', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></label></th>
					<td>
						<select id="acfatura-plan" name="plan">
							<?php foreach ( $acfatura_b['plans'] as $acfatura_item ) : ?>
								<?php if ( (int) $acfatura_item['price'] > 0 && ! in_array( $acfatura_item['key'], $acfatura_covers, true ) ) : ?>
									<option value="<?php echo esc_attr( $acfatura_item['key'] ); ?>" <?php selected( $acfatura_pick, $acfatura_item['key'] ); ?>><?php echo esc_html( $acfatura_item['label'] . ' · ' . $acfatura_tl( $acfatura_item['price'] ) . ' / ' . __( 'month(s)', 'ac-fatura-e-arsiv-for-woocommerce' ) ); ?></option>
								<?php endif; ?>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="acfatura-months"><?php esc_html_e( 'Period', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></label></th>
					<td>
						<select id="acfatura-months" name="months">
							<?php foreach ( (array) $acfatura_b['months'] as $acfatura_m ) : ?>
								<option value="<?php echo esc_attr( $acfatura_m ); ?>"><?php echo esc_html( (int) $acfatura_m . ' ' . __( 'month(s)', 'ac-fatura-e-arsiv-for-woocommerce' ) ); ?></option>
							<?php endforeach; ?>
						</select>
						<p class="description"><?php esc_html_e( 'The amount is the monthly price times the number of months you choose.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
					</td>
				</tr>
			</table>
		<?php endif; ?>
			<h3><?php esc_html_e( 'Details for the invoice we issue to you', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></h3>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="acfatura-bname"><?php esc_html_e( 'Full name / company title', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></label></th>
					<td><input type="text" id="acfatura-bname" name="billing_name" class="regular-text" maxlength="200" required value="<?php echo esc_attr( ! empty( $state['company']['unvan'] ) ? $state['company']['unvan'] : '' ); ?>"></td>
				</tr>
				<tr>
					<th scope="row"><label for="acfatura-btax"><?php esc_html_e( 'Tax ID / TR identity no.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></label></th>
					<td><input type="text" id="acfatura-btax" name="billing_tax_id" maxlength="11" inputmode="numeric" required value="<?php echo esc_attr( ! empty( $state['company']['vknTckn'] ) ? $state['company']['vknTckn'] : '' ); ?>"></td>
				</tr>
				<tr>
					<th scope="row"><label for="acfatura-boffice"><?php esc_html_e( 'Tax office', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></label></th>
					<td><input type="text" id="acfatura-boffice" name="billing_tax_office" class="regular-text" maxlength="100" value="<?php echo esc_attr( ! empty( $state['company']['vergiDairesi'] ) ? $state['company']['vergiDairesi'] : '' ); ?>"></td>
				</tr>
				<tr>
					<th scope="row"><label for="acfatura-baddr"><?php esc_html_e( 'Address', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></label></th>
					<td><input type="text" id="acfatura-baddr" name="billing_address" class="large-text" maxlength="400" required value="<?php echo esc_attr( trim( WC()->countries->get_base_address() . ' ' . WC()->countries->get_base_city() ) ); ?>"></td>
				</tr>
				<tr>
					<th scope="row"><label for="acfatura-bmail"><?php esc_html_e( 'E-mail', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></label></th>
					<td><input type="email" id="acfatura-bmail" name="billing_email" class="regular-text" required value="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>"></td>
				</tr>
				<?php if ( $acfatura_card ) : ?>
					<tr>
						<th scope="row"><label for="acfatura-bphone"><?php esc_html_e( 'Phone', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></label></th>
						<td><input type="tel" id="acfatura-bphone" name="billing_phone" maxlength="20" inputmode="tel" value="<?php echo esc_attr( get_option( 'woocommerce_store_phone', '' ) ); ?>"><p class="description"><?php esc_html_e( 'Required for card payment (PayTR).', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p></td>
					</tr>
				<?php endif; ?>
			</table>
			<p>
				<?php if ( $acfatura_card ) : ?>
					<button type="submit" name="method" value="card" class="button button-primary"><?php esc_html_e( 'Pay by card', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></button>
				<?php endif; ?>
				<?php if ( $acfatura_bank ) : ?>
					<button type="submit" name="method" value="transfer" class="button<?php echo $acfatura_card ? '' : ' button-primary'; ?>"><?php esc_html_e( 'Show bank transfer details', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></button>
				<?php endif; ?>
			</p>
			<p class="description">
				<?php
				/* translators: %d: days */
				echo esc_html( sprintf( __( 'We remind you by e-mail 7 days and 1 day before the period ends. If it is not renewed, your site returns to the Free plan after a %d-day grace period; your data is not deleted.', 'ac-fatura-e-arsiv-for-woocommerce' ), (int) $acfatura_b['graceDays'] ) );
				?>
			</p>
		</form>
	</div>
<?php endif; ?>
