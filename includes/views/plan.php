<?php
/**
 * Plan and payment by bank transfer.
 *
 * @package ACFatura
 * @var array $state Service state.
 */

defined( 'ABSPATH' ) || exit;

$acfatura_b = ACFatura_Api::call( array( 'action' => 'billing' ), 20 );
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
				/* translators: %s: date */
				echo esc_html( sprintf( ! empty( $acfatura_current['inGrace'] ) ? __( 'Süresi %s tarihinde doldu; ek süre içindesiniz', 'ac-fatura-e-arsiv-for-woocommerce' ) : __( '%s tarihine kadar', 'ac-fatura-e-arsiv-for-woocommerce' ), $acfatura_date( $acfatura_current['until'] ) ) );
				?>
			</span>
		<?php endif; ?>
	</p>
	<p class="description"><?php esc_html_e( 'Sayaç her ayın başında sıfırlanır; iptal edilen fatura da sayılır. Bütün özellikler Ücretsiz paket dahil her pakette açıktır; paketler yalnızca aylık fatura adediyle ayrılır.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
</div>

<div class="acfatura-plans">
	<?php foreach ( $acfatura_b['plans'] as $acfatura_item ) : ?>
		<div class="acfatura-plan <?php echo $acfatura_item['key'] === $acfatura_current['key'] ? 'current' : ''; ?>">
			<?php if ( $acfatura_item['key'] === $acfatura_current['key'] ) : ?>
				<span class="acfatura-pill"><?php esc_html_e( 'Paketiniz', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></span>
			<?php endif; ?>
			<h3><?php echo esc_html( $acfatura_item['label'] ); ?></h3>
			<p class="price">
				<?php if ( (int) $acfatura_item['price'] > 0 ) : ?>
					<strong><?php echo esc_html( $acfatura_tl( $acfatura_item['price'] ) ); ?></strong> <span><?php esc_html_e( '/ ay, KDV dahil', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></span>
				<?php else : ?>
					<strong>0 TL</strong>
				<?php endif; ?>
			</p>
			<p><?php echo esc_html( $acfatura_item['text'] ); ?></p>
		</div>
	<?php endforeach; ?>
</div>
<p class="description"><?php esc_html_e( 'Ayda 2.000 faturadan fazlası için bizimle iletişime geçin (Yardım sekmesi).', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>

<?php if ( $acfatura_payment && $acfatura_bank ) : ?>
	<div class="acfatura-card acfatura-sms">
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
			<p>
				<?php
				/* translators: %d: hours */
				echo esc_html( sprintf( __( 'Havaleyi yaptıktan sonra aşağıdaki düğmeye basın: paketiniz %d saatliğine hemen açılır, ödemeniz kontrol edilince kalıcı olur ve faturanız e-postayla gönderilir.', 'ac-fatura-e-arsiv-for-woocommerce' ), (int) $acfatura_b['provisionalHours'] ) );
				?>
			</p>
			<p>
				<a class="button button-primary" href="<?php echo esc_url( ACFatura_Admin::action_url( 'billing-claim', array( 'payment_id' => $acfatura_payment['id'], 'back' => 'plan' ) ) ); ?>"><?php esc_html_e( 'Ödemeyi yaptım', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></a>
				<a class="button-link acfatura-danger" href="<?php echo esc_url( ACFatura_Admin::action_url( 'billing-cancel', array( 'payment_id' => $acfatura_payment['id'], 'back' => 'plan' ) ) ); ?>"><?php esc_html_e( 'Talebi iptal et', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></a>
			</p>
		<?php else : ?>
			<p><?php esc_html_e( 'Bildiriminiz bize ulaştı. Ödemeniz genellikle 1 iş günü içinde kontrol edilir; sonucu e-postayla bildiririz.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
		<?php endif; ?>
	</div>
<?php elseif ( ! $acfatura_bank ) : ?>
	<div class="acfatura-card">
		<h2><?php esc_html_e( 'Paket satın alma', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></h2>
		<p><?php esc_html_e( 'Ücretli paketler çok yakında açılıyor. O zamana kadar Ücretsiz paketi bütün özellikleriyle kullanabilirsiniz; daha fazla fatura hakkına ihtiyacınız varsa Yardım sekmesinden bize yazın.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
	</div>
<?php else : ?>
	<div class="acfatura-card">
		<h2><?php esc_html_e( 'Paket satın al ya da yenile (havale / EFT)', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></h2>
		<?php ACFatura_Admin::form_open( 'billing-request', 'plan' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="acfatura-plan"><?php esc_html_e( 'Paket', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></label></th>
					<td>
						<select id="acfatura-plan" name="plan">
							<?php foreach ( $acfatura_b['plans'] as $acfatura_item ) : ?>
								<?php if ( (int) $acfatura_item['price'] > 0 ) : ?>
									<option value="<?php echo esc_attr( $acfatura_item['key'] ); ?>" <?php selected( $acfatura_current['key'], $acfatura_item['key'] ); ?>><?php echo esc_html( $acfatura_item['label'] . ' · ' . $acfatura_tl( $acfatura_item['price'] ) . ' / ' . __( 'ay', 'ac-fatura-e-arsiv-for-woocommerce' ) ); ?></option>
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
			</table>
			<p><button type="submit" class="button button-primary"><?php esc_html_e( 'Havale bilgilerini göster', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></button></p>
			<p class="description">
				<?php
				/* translators: %d: days */
				echo esc_html( sprintf( __( 'Süre bitiminden 7 ve 1 gün önce e-postayla hatırlatırız. Yenilenmezse %d günlük ek sürenin ardından siteniz Ücretsiz pakete döner; verileriniz silinmez.', 'ac-fatura-e-arsiv-for-woocommerce' ), (int) $acfatura_b['graceDays'] ) );
				?>
			</p>
		</form>
	</div>
<?php endif; ?>
