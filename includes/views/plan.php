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
	<h2><?php esc_html_e( 'Paketiniz', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></h2>
	<p>
		<strong><?php echo esc_html( $acfatura_plan['label'] ); ?></strong> ·
		<?php
		/* translators: 1: invoices used, 2: monthly limit */
		echo esc_html( sprintf( __( 'bu ay %1$d / %2$d fatura', 'ac-fatura-e-arsiv-for-woocommerce' ), (int) $acfatura_plan['used'], (int) $acfatura_plan['limit'] ) );
		?>
		<?php if ( ! empty( $acfatura_current['until'] ) && ! empty( $acfatura_current['provisional'] ) ) : ?>
			<span class="acfatura-badge acfatura-awaiting_sms">
				<?php
				/* translators: %s: date */
				echo esc_html( sprintf( __( 'Ödeme kontrol ediliyor; %s tarihine kadar geçici olarak açık', 'ac-fatura-e-arsiv-for-woocommerce' ), $acfatura_date( $acfatura_current['until'] ) ) );
				?>
			</span>
		<?php elseif ( ! empty( $acfatura_current['until'] ) ) : ?>
			<span class="acfatura-badge <?php echo ! empty( $acfatura_current['inGrace'] ) ? 'acfatura-cancelled' : 'acfatura-signed'; ?>">
				<?php
				if ( ! empty( $acfatura_current['inGrace'] ) ) {
					// The plan stays open for the grace days after its end; the merchant renews within them.
					$acfatura_grace_end = strtotime( $acfatura_current['until'] ) + (int) $acfatura_b['graceDays'] * DAY_IN_SECONDS;
					/* translators: %s: date */
					echo esc_html( sprintf( __( 'Paketiniz doldu; %s tarihine kadar yenilemeniz gerekli', 'ac-fatura-e-arsiv-for-woocommerce' ), wp_date( get_option( 'date_format' ), $acfatura_grace_end ) ) );
				} else {
					/* translators: %s: date */
					echo esc_html( sprintf( __( '%s tarihine kadar', 'ac-fatura-e-arsiv-for-woocommerce' ), $acfatura_date( $acfatura_current['until'] ) ) );
				}
				?>
			</span>
		<?php endif; ?>
	</p>
	<?php if ( $acfatura_pack ) : ?>
		<div class="acfatura-promo" role="status">
			<p><strong><?php esc_html_e( 'AC Pazaryerleri paketinize dahil', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></strong></p>
			<p>
				<?php
				/* translators: %s: date */
				echo esc_html( sprintf( __( 'AC Pazaryerleri\'deki faturalı paketiniz sürdükçe AC Fatura Standart 1000 sizde: ayda 1.000 fatura ve bütün özellikler. AC Fatura için ayrıca ödeme yapmazsınız. Paketiniz %s tarihine kadar ödenmiş; yenilendikçe bu tarih kendiliğinden uzar.', 'ac-fatura-e-arsiv-for-woocommerce' ), $acfatura_date( $acfatura_pack['until'] ) ) );
				?>
			</p>
			<?php if ( ! empty( $acfatura_pack['own'] ) ) : ?>
				<p>
					<?php
					$acfatura_own = $acfatura_pack['own'];
					/* translators: 1: plan name, 2: date */
					echo esc_html( sprintf( __( 'Ayrıca kendi ödediğiniz %1$s paketiniz %2$s tarihine kadar geçerli. Pazaryerleri paketiniz bundan önce biterse kendi paketinizle devam edersiniz.', 'ac-fatura-e-arsiv-for-woocommerce' ), isset( $acfatura_labels[ $acfatura_own['plan'] ] ) ? $acfatura_labels[ $acfatura_own['plan'] ] : $acfatura_own['plan'], $acfatura_date( $acfatura_own['until'] ) ) );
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
				echo esc_html( sprintf( __( 'Promosyon kodunuz tanımlı: Standart 1000 paketi %s tarihine kadar ücretsiz', 'ac-fatura-e-arsiv-for-woocommerce' ), $acfatura_date( $acfatura_promo['until'] ) ) );
				?>
			</strong></p>
			<p><?php esc_html_e( 'Bu süre için sizden ücret alınmaz ve sonra kendiliğinden ücret çekilmez. Devam etmek isterseniz süre bitmeden aşağıdan paketinizi kartla ya da havale / EFT ile alabilirsiniz; almazsanız siteniz kısa bir ek sürenin ardından Ücretsiz pakete döner.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
		</div>
	<?php elseif ( $acfatura_free && ! $acfatura_payment ) : ?>
		<div class="acfatura-promo-form">
			<?php ACFatura_Admin::form_open( 'promo-redeem', 'plan' ); ?>
				<label for="acfatura-promo"><?php esc_html_e( 'Promosyon kodunuz var mı?', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></label>
				<span class="acfatura-inline">
					<input type="text" id="acfatura-promo" name="promo_code" placeholder="ACF-XXXX-XXXX" maxlength="20" autocomplete="off" required>
					<button type="submit" class="button"><?php esc_html_e( 'Kodu uygula', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></button>
				</span>
			</form>
		</div>
	<?php endif; ?>
	<?php if ( ! empty( $acfatura_b['perks'] ) ) : ?>
		<p class="acfatura-perks"><?php echo esc_html( $acfatura_b['perks'] ); ?></p>
	<?php endif; ?>
	<p class="description"><?php esc_html_e( 'Sayaç her ayın başında sıfırlanır; iptal edilen fatura da sayılır. Bütün özellikler Ücretsiz paket dahil her pakette açıktır; paketler yalnızca aylık fatura adediyle ayrılır.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
</div>

<?php
// The Shopify app's plan cards: name, who it is for, price, monthly limit, what it includes.
$acfatura_tagline = array(
	'free'  => __( 'Denemek için', 'ac-fatura-e-arsiv-for-woocommerce' ),
	's100'  => __( 'Düzenli satış yapan mağazalar', 'ac-fatura-e-arsiv-for-woocommerce' ),
	's1000' => __( 'Yoğun mağazalar', 'ac-fatura-e-arsiv-for-woocommerce' ),
	's2000' => __( 'Çok yoğun mağazalar', 'ac-fatura-e-arsiv-for-woocommerce' ),
);
$acfatura_points  = array(
	__( 'Fatura kesme, SMS ile imza, iptal', 'ac-fatura-e-arsiv-for-woocommerce' ),
	__( 'İmzalanınca müşteriye otomatik e-posta (PDF ekli)', 'ac-fatura-e-arsiv-for-woocommerce' ),
	__( 'Logolu, tasarımlı e-posta; metni düzenleyebilirsiniz', 'ac-fatura-e-arsiv-for-woocommerce' ),
	__( 'Tek SMS koduyla toplu imza', 'ac-fatura-e-arsiv-for-woocommerce' ),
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
				<span class="acfatura-pill"><?php esc_html_e( 'Pazaryerleri paketinize dahil', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></span>
			<?php elseif ( $acfatura_is_current ) : ?>
				<span class="acfatura-pill"><?php esc_html_e( 'Paketiniz', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></span>
			<?php elseif ( $acfatura_is_founder ) : ?>
				<span class="acfatura-pill acfatura-pill-grad"><?php echo esc_html( $acfatura_founder['badge'] ); ?></span>
			<?php elseif ( $acfatura_is_popular ) : ?>
				<span class="acfatura-pill acfatura-pill-grad"><?php esc_html_e( 'Önerilen', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></span>
			<?php endif; ?>
			<div>
				<h3><?php echo esc_html( $acfatura_item['label'] ); ?></h3>
				<p class="acfatura-plan-tag"><?php echo esc_html( isset( $acfatura_tagline[ $acfatura_item['key'] ] ) ? $acfatura_tagline[ $acfatura_item['key'] ] : '' ); ?></p>
			</div>
			<p class="price">
				<?php if ( $acfatura_paid ) : ?>
					<strong><?php echo esc_html( $acfatura_tl( $acfatura_item['price'] ) ); ?></strong> <span><?php esc_html_e( '/ ay, KDV dahil', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></span>
				<?php else : ?>
					<strong>0 TL</strong> <span><?php esc_html_e( 'ücretsiz', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></span>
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
					<li><?php esc_html_e( 'Ücretsiz paketteki her şey', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></li>
				<?php else : ?>
					<?php foreach ( $acfatura_points as $acfatura_point ) : ?>
						<li><?php echo esc_html( $acfatura_point ); ?></li>
					<?php endforeach; ?>
				<?php endif; ?>
			</ul>
			<?php if ( $acfatura_included ) : ?>
				<span class="button" aria-disabled="true"><?php esc_html_e( 'Pazaryerleri paketinize dahil', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></span>
			<?php elseif ( $acfatura_covered ) : ?>
				<span class="button" aria-disabled="true"><?php esc_html_e( 'Gerekmez', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></span>
			<?php elseif ( ! $acfatura_paid || $acfatura_is_current ) : ?>
				<span class="button" aria-disabled="true"><?php echo $acfatura_is_current ? esc_html__( 'Paketiniz', 'ac-fatura-e-arsiv-for-woocommerce' ) : esc_html__( 'Ücretsiz paket', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></span>
			<?php elseif ( $acfatura_can_buy && $acfatura_is_founder ) : ?>
				<span class="acfatura-plan-buttons">
					<a class="button button-primary" href="<?php echo esc_url( ACFatura_Admin::url( 'plan', array( 'buy' => 'founder' ) ) . '#acfatura-buy' ); ?>"><?php echo esc_html( $acfatura_founder['button'] ); ?></a>
					<a class="button" href="<?php echo esc_url( ACFatura_Admin::url( 'plan', array( 'buy' => $acfatura_item['key'] ) ) . '#acfatura-buy' ); ?>"><?php esc_html_e( 'Aylık seç', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></a>
				</span>
			<?php elseif ( $acfatura_can_buy ) : ?>
				<a class="button<?php echo $acfatura_is_popular ? ' button-primary' : ''; ?>" href="<?php echo esc_url( ACFatura_Admin::url( 'plan', array( 'buy' => $acfatura_item['key'] ) ) . '#acfatura-buy' ); ?>"><?php esc_html_e( 'Bu paketi seç', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></a>
			<?php endif; ?>
		</div>
	<?php endforeach; ?>
</div>
<p class="description"><?php esc_html_e( 'Ayda 2.000 faturadan fazlası için bizimle iletişime geçin (Yardım sekmesi).', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>

<?php if ( $acfatura_payment && 'card' === ( isset( $acfatura_payment['method'] ) ? $acfatura_payment['method'] : '' ) ) : ?>
	<div class="acfatura-card acfatura-sms acfatura-tone-violet" id="acfatura-buy">
		<?php ACFatura_Admin::flash_at( 'billing' ); ?>
		<?php ACFatura_Admin::flash_at( 'billing-request' ); ?>
		<h2><?php esc_html_e( 'Kartla ödeme', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></h2>
		<table class="acfatura-bank">
			<tr><th><?php esc_html_e( 'Paket', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></th><td><?php echo esc_html( ( isset( $acfatura_labels[ $acfatura_payment['plan'] ] ) ? $acfatura_labels[ $acfatura_payment['plan'] ] : $acfatura_payment['plan'] ) . ' · ' . (int) $acfatura_payment['months'] . ' ' . __( 'ay', 'ac-fatura-e-arsiv-for-woocommerce' ) ); ?></td></tr>
			<tr><th><?php esc_html_e( 'Tutar', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></th><td><strong><?php echo esc_html( $acfatura_tl( $acfatura_payment['amount'] ) ); ?></strong> (<?php esc_html_e( 'KDV dahil', 'ac-fatura-e-arsiv-for-woocommerce' ); ?>)</td></tr>
		</table>
		<?php if ( ! empty( $acfatura_payment['closed'] ) ) : ?>
			<div class="notice notice-warning inline"><p><?php echo esc_html( $acfatura_payment['closed'] ); ?></p></div>
		<?php endif; ?>
		<?php if ( ! empty( $acfatura_payment['failed'] ) ) : ?>
			<div class="notice notice-error inline"><p><?php esc_html_e( 'Son deneme tamamlanmadı; kartınızdan para çekilmedi. Yeniden deneyebilir ya da talebi iptal edip havaleyle ödeyebilirsiniz.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p></div>
		<?php endif; ?>
		<p><?php esc_html_e( 'Ödeme sayfası yeni sekmede açılır. Kart bilgileriniz PayTR güvenli ödeme sayfasına girilir, bize ulaşmaz. Taksit seçeneklerinde bankanın vade farkı alıcıya aittir. Ödeme onaylanınca paketiniz hemen açılır; bu sayfayı yenileyin.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
		<p>
			<?php if ( empty( $acfatura_payment['closed'] ) ) : ?>
				<a class="button button-primary" href="<?php echo esc_url( $acfatura_payment['payUrl'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Ödeme sayfasını aç', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></a>
			<?php endif; ?>
			<?php ACFatura_Admin::action_button( 'billing-cancel', __( 'Talebi iptal et', 'ac-fatura-e-arsiv-for-woocommerce' ), array( 'payment_id' => $acfatura_payment['id'], 'back' => 'plan' ), 'button-link acfatura-danger', __( 'Ödeme talebi iptal edilsin mi? Ödemeyi yaptıysanız iptal etmeyin.', 'ac-fatura-e-arsiv-for-woocommerce' ) ); ?>
		</p>
	</div>
<?php elseif ( $acfatura_payment && $acfatura_bank ) : ?>
	<div class="acfatura-card acfatura-sms acfatura-tone-violet">
		<?php ACFatura_Admin::flash_at( 'billing' ); ?>
		<?php ACFatura_Admin::flash_at( 'billing-request' ); ?>
		<h2><?php echo 'claimed' === $acfatura_payment['status'] ? esc_html__( 'Ödemeniz kontrol ediliyor', 'ac-fatura-e-arsiv-for-woocommerce' ) : esc_html__( 'Havale / EFT bilgileri', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></h2>
		<table class="acfatura-bank">
			<tr><th><?php esc_html_e( 'Paket', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></th><td><?php echo esc_html( ( isset( $acfatura_labels[ $acfatura_payment['plan'] ] ) ? $acfatura_labels[ $acfatura_payment['plan'] ] : $acfatura_payment['plan'] ) . ' · ' . (int) $acfatura_payment['months'] . ' ' . __( 'ay', 'ac-fatura-e-arsiv-for-woocommerce' ) ); ?></td></tr>
			<tr><th><?php esc_html_e( 'Alıcı', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></th><td><?php echo esc_html( $acfatura_bank['name'] . ( ! empty( $acfatura_bank['bank'] ) ? ' · ' . $acfatura_bank['bank'] : '' ) ); ?></td></tr>
			<tr><th>IBAN</th><td><code><?php echo esc_html( $acfatura_bank['iban'] ); ?></code></td></tr>
			<tr><th><?php esc_html_e( 'Tutar', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></th><td><strong><?php echo esc_html( $acfatura_tl( $acfatura_payment['amount'] ) ); ?></strong> (<?php esc_html_e( 'KDV dahil', 'ac-fatura-e-arsiv-for-woocommerce' ); ?>)</td></tr>
			<tr><th><?php esc_html_e( 'Açıklama', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></th><td><code><?php echo esc_html( $acfatura_payment['code'] ); ?></code> <span class="description"><?php esc_html_e( 'Havale açıklamasına yalnızca bu kodu yazın.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></span></td></tr>
		</table>
		<?php if ( 'requested' === $acfatura_payment['status'] ) : ?>
			<?php if ( ! empty( $acfatura_payment['closed'] ) ) : ?>
				<div class="notice notice-warning inline"><p><?php echo esc_html( $acfatura_payment['closed'] . ' ' . __( 'Havaleyi daha önce yaptıysanız "Ödemeyi yaptım"a basın; yapmadıysanız bu talebe ödeme yapmayın.', 'ac-fatura-e-arsiv-for-woocommerce' ) ); ?></p></div>
			<?php endif; ?>
			<p>
				<?php
				/* translators: %d: hours */
				echo esc_html( sprintf( __( 'Havaleyi yaptıktan sonra aşağıdaki düğmeye basın. Bu GİB hesabının ilk bildiriminde paketiniz hemen geçici olarak (%d saat) açılır; diğerlerinde ödemeniz kontrol edilince açılır (genellikle 1 iş günü). Faturanız e-postayla gönderilir.', 'ac-fatura-e-arsiv-for-woocommerce' ), (int) $acfatura_b['provisionalHours'] ) );
				?>
			</p>
			<p>
				<?php
				ACFatura_Admin::action_button( 'billing-claim', __( 'Ödemeyi yaptım', 'ac-fatura-e-arsiv-for-woocommerce' ), array( 'payment_id' => $acfatura_payment['id'], 'back' => 'plan' ), 'button button-primary', __( 'Havaleyi yaptığınızı bildiriyorsunuz. Devam edilsin mi?', 'ac-fatura-e-arsiv-for-woocommerce' ) );
				ACFatura_Admin::action_button( 'billing-cancel', __( 'Talebi iptal et', 'ac-fatura-e-arsiv-for-woocommerce' ), array( 'payment_id' => $acfatura_payment['id'], 'back' => 'plan' ), 'button-link acfatura-danger', __( 'Ödeme talebi iptal edilsin mi? Havaleyi yaptıysanız iptal etmeyin.', 'ac-fatura-e-arsiv-for-woocommerce' ) );
				?>
			</p>
		<?php else : ?>
			<p><?php esc_html_e( 'Bildiriminiz bize ulaştı. Ödemeniz genellikle 1 iş günü içinde kontrol edilir; sonucu e-postayla bildiririz.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
		<?php endif; ?>
	</div>
<?php elseif ( ! $acfatura_bank && ! $acfatura_card ) : ?>
	<div class="acfatura-card acfatura-tone-blue">
		<h2><?php esc_html_e( 'Paket satın alma', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></h2>
		<p><?php esc_html_e( 'Ücretli paketler çok yakında açılıyor. O zamana kadar Ücretsiz paketi bütün özellikleriyle kullanabilirsiniz; daha fazla fatura hakkına ihtiyacınız varsa Yardım sekmesinden bize yazın.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
	</div>
<?php else : ?>
	<div class="acfatura-card acfatura-tone-blue" id="acfatura-buy">
		<h2><?php echo $acfatura_card && $acfatura_bank ? esc_html__( 'Paket satın al ya da yenile (kart ya da havale)', 'ac-fatura-e-arsiv-for-woocommerce' ) : ( $acfatura_card ? esc_html__( 'Paket satın al ya da yenile (kart)', 'ac-fatura-e-arsiv-for-woocommerce' ) : esc_html__( 'Paket satın al ya da yenile (havale / EFT)', 'ac-fatura-e-arsiv-for-woocommerce' ) ); ?></h2>
		<?php if ( ! empty( $acfatura_b['change'] ) ) : ?>
			<div class="notice notice-info inline"><p><?php echo esc_html( $acfatura_b['change'] ); ?></p></div>
		<?php endif; ?>
		<?php ACFatura_Admin::form_open( 'billing-request', 'plan', 'founder' === $acfatura_pick && $acfatura_founder ? array( 'founder' => '1' ) : array() ); ?>
		<?php if ( 'founder' === $acfatura_pick && $acfatura_founder ) : ?>
			<div class="acfatura-founder acfatura-founder-pick">
				<strong>
					<?php
					echo esc_html( ( isset( $acfatura_labels[ $acfatura_founder['plan'] ] ) ? $acfatura_labels[ $acfatura_founder['plan'] ] : $acfatura_founder['plan'] ) . ' · ' . (int) $acfatura_founder['months'] . ' ' . __( 'ay', 'ac-fatura-e-arsiv-for-woocommerce' ) . ' · ' . $acfatura_tl( $acfatura_founder['amount'] ) );
					?>
					(<?php esc_html_e( 'KDV dahil', 'ac-fatura-e-arsiv-for-woocommerce' ); ?>)
				</strong>
				<span><?php echo esc_html( $acfatura_founder['badge'] . '. ' . $acfatura_founder['line'] ); ?></span>
				<a href="<?php echo esc_url( ACFatura_Admin::url( 'plan' ) . '#acfatura-buy' ); ?>"><?php esc_html_e( 'Başka bir paket seçin', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></a>
			</div>
		<?php else : ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="acfatura-plan"><?php esc_html_e( 'Paket', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></label></th>
					<td>
						<select id="acfatura-plan" name="plan">
							<?php foreach ( $acfatura_b['plans'] as $acfatura_item ) : ?>
								<?php if ( (int) $acfatura_item['price'] > 0 && ! in_array( $acfatura_item['key'], $acfatura_covers, true ) ) : ?>
									<option value="<?php echo esc_attr( $acfatura_item['key'] ); ?>" <?php selected( $acfatura_pick, $acfatura_item['key'] ); ?>><?php echo esc_html( $acfatura_item['label'] . ' · ' . $acfatura_tl( $acfatura_item['price'] ) . ' / ' . __( 'ay', 'ac-fatura-e-arsiv-for-woocommerce' ) ); ?></option>
								<?php endif; ?>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="acfatura-months"><?php esc_html_e( 'Dönem', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></label></th>
					<td>
						<select id="acfatura-months" name="months">
							<?php foreach ( (array) $acfatura_b['months'] as $acfatura_m ) : ?>
								<option value="<?php echo esc_attr( $acfatura_m ); ?>"><?php echo esc_html( (int) $acfatura_m . ' ' . __( 'ay', 'ac-fatura-e-arsiv-for-woocommerce' ) ); ?></option>
							<?php endforeach; ?>
						</select>
						<p class="description"><?php esc_html_e( 'Tutar, aylık fiyatın seçtiğiniz ay sayısıyla çarpımıdır.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
					</td>
				</tr>
			</table>
		<?php endif; ?>
			<h3><?php esc_html_e( 'Size keseceğimiz faturanın bilgileri', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></h3>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="acfatura-bname"><?php esc_html_e( 'Ad soyad / unvan', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></label></th>
					<td><input type="text" id="acfatura-bname" name="billing_name" class="regular-text" maxlength="200" required value="<?php echo esc_attr( ! empty( $state['company']['unvan'] ) ? $state['company']['unvan'] : '' ); ?>"></td>
				</tr>
				<tr>
					<th scope="row"><label for="acfatura-btax"><?php esc_html_e( 'VKN / TCKN', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></label></th>
					<td><input type="text" id="acfatura-btax" name="billing_tax_id" maxlength="11" inputmode="numeric" required value="<?php echo esc_attr( ! empty( $state['company']['vknTckn'] ) ? $state['company']['vknTckn'] : '' ); ?>"></td>
				</tr>
				<tr>
					<th scope="row"><label for="acfatura-boffice"><?php esc_html_e( 'Vergi dairesi', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></label></th>
					<td><input type="text" id="acfatura-boffice" name="billing_tax_office" class="regular-text" maxlength="100" value="<?php echo esc_attr( ! empty( $state['company']['vergiDairesi'] ) ? $state['company']['vergiDairesi'] : '' ); ?>"></td>
				</tr>
				<tr>
					<th scope="row"><label for="acfatura-baddr"><?php esc_html_e( 'Adres', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></label></th>
					<td><input type="text" id="acfatura-baddr" name="billing_address" class="large-text" maxlength="400" required value="<?php echo esc_attr( trim( WC()->countries->get_base_address() . ' ' . WC()->countries->get_base_city() ) ); ?>"></td>
				</tr>
				<tr>
					<th scope="row"><label for="acfatura-bmail"><?php esc_html_e( 'E-posta', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></label></th>
					<td><input type="email" id="acfatura-bmail" name="billing_email" class="regular-text" required value="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>"></td>
				</tr>
				<?php if ( $acfatura_card ) : ?>
					<tr>
						<th scope="row"><label for="acfatura-bphone"><?php esc_html_e( 'Telefon', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></label></th>
						<td><input type="tel" id="acfatura-bphone" name="billing_phone" maxlength="20" inputmode="tel" value="<?php echo esc_attr( get_option( 'woocommerce_store_phone', '' ) ); ?>"><p class="description"><?php esc_html_e( 'Kartla ödemede gerekir (PayTR).', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p></td>
					</tr>
				<?php endif; ?>
			</table>
			<p>
				<?php if ( $acfatura_card ) : ?>
					<button type="submit" name="method" value="card" class="button button-primary"><?php esc_html_e( 'Kartla öde', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></button>
				<?php endif; ?>
				<?php if ( $acfatura_bank ) : ?>
					<button type="submit" name="method" value="transfer" class="button<?php echo $acfatura_card ? '' : ' button-primary'; ?>"><?php esc_html_e( 'Havale bilgilerini göster', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></button>
				<?php endif; ?>
			</p>
			<p class="description">
				<?php
				/* translators: %d: days */
				echo esc_html( sprintf( __( 'Süre bitiminden 7 ve 1 gün önce e-postayla hatırlatırız. Yenilenmezse %d günlük ek sürenin ardından siteniz Ücretsiz pakete döner; verileriniz silinmez.', 'ac-fatura-e-arsiv-for-woocommerce' ), (int) $acfatura_b['graceDays'] ) );
				?>
			</p>
		</form>
	</div>
<?php endif; ?>
