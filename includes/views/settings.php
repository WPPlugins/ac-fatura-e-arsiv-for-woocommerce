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
$acfatura_preview  = ACFatura_Api::call(
	array(
		'action'    => 'email-preview',
		'templates' => $acfatura_tpl,
		'store'     => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
	),
	20
);
$acfatura_carriers = (array) $acfatura_s['carriers'];
$acfatura_carriers = array_merge( $acfatura_carriers, array_fill( 0, max( 1, 3 - count( $acfatura_carriers ) ), array( 'name' => '', 'taxId' => '' ) ) );
?>

<div class="acfatura-card acfatura-tone-green">
	<h2><?php echo ! empty( $state['setupComplete'] ) ? esc_html__( 'Kurulum tamam', 'ac-fatura-e-arsiv-for-woocommerce' ) : esc_html__( 'Kurulum durumu', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></h2>
	<ul class="acfatura-status-list">
		<?php foreach ( $state['setup'] as $acfatura_step ) : ?>
			<li>
				<?php if ( ! empty( $acfatura_step['done'] ) ) : ?>
					<span class="acfatura-badge acfatura-signed"><?php esc_html_e( 'Tamam', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></span>
				<?php elseif ( ! empty( $acfatura_step['required'] ) ) : ?>
					<span class="acfatura-badge acfatura-awaiting_sms"><?php esc_html_e( 'Eksik', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></span>
				<?php else : ?>
					<span class="acfatura-badge acfatura-none"><?php esc_html_e( 'İsteğe bağlı', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></span>
				<?php endif; ?>
				<?php echo esc_html( $acfatura_step['title'] ); ?>
			</li>
		<?php endforeach; ?>
	</ul>
</div>

<div class="acfatura-card acfatura-tone-blue">
	<h2><?php esc_html_e( 'GİB e-Arşiv Portal bağlantısı', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></h2>
	<p><?php esc_html_e( 'Faturalar sizin GİB hesabınızdan, sizin adınıza kesilir. Kullanıcı kodu ve şifre, e-Arşiv Portal\'a (Dijital Vergi Dairesi) girerken kullandıklarınızla aynıdır. Şifreniz AC Fatura servisine gönderilir ve orada şifrelenerek saklanır; WordPress\'te saklanmaz.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
	<?php ACFatura_Admin::form_open( 'connect', 'settings' ); ?>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="acfatura-user"><?php esc_html_e( 'GİB kullanıcı kodu', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></label></th>
				<td><input type="text" id="acfatura-user" name="user_code" value="<?php echo esc_attr( $state['userCode'] ); ?>" class="regular-text" autocomplete="off" required></td>
			</tr>
			<tr>
				<th scope="row"><label for="acfatura-pass"><?php esc_html_e( 'GİB şifresi', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></label></th>
				<td>
					<input type="password" id="acfatura-pass" name="password" class="regular-text" autocomplete="new-password" required>
					<?php if ( ! empty( $state['userCode'] ) ) : ?>
						<p class="description"><?php esc_html_e( 'Kayıtlı. Değiştirmek için yeniden girin.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
					<?php endif; ?>
				</td>
			</tr>
		</table>
		<p>
			<button type="submit" class="button button-primary"><?php echo ! empty( $state['userCode'] ) ? esc_html__( 'Yeniden bağla', 'ac-fatura-e-arsiv-for-woocommerce' ) : esc_html__( 'Bağla ve doğrula', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></button>
			<?php if ( ! empty( $state['userCode'] ) ) : ?>
				<a class="button-link acfatura-danger" href="<?php echo esc_url( ACFatura_Admin::action_url( 'disconnect', array( 'back' => 'settings' ) ) ); ?>"><?php esc_html_e( 'Bağlantıyı kaldır', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></a>
			<?php endif; ?>
		</p>
	</form>
	<?php if ( ! empty( $state['company'] ) ) : ?>
		<p class="description">
			<?php
			$acfatura_c = $state['company'];
			/* translators: 1: company title, 2: tax number, 3: tax office */
			echo esc_html( sprintf( __( 'Faturalarda satıcı: %1$s · %2$s · %3$s (GİB kaydınızdan).', 'ac-fatura-e-arsiv-for-woocommerce' ), ! empty( $acfatura_c['unvan'] ) ? $acfatura_c['unvan'] : trim( ( isset( $acfatura_c['ad'] ) ? $acfatura_c['ad'] : '' ) . ' ' . ( isset( $acfatura_c['soyad'] ) ? $acfatura_c['soyad'] : '' ) ), isset( $acfatura_c['vknTckn'] ) ? $acfatura_c['vknTckn'] : '', isset( $acfatura_c['vergiDairesi'] ) ? $acfatura_c['vergiDairesi'] : '' ) );
			?>
		</p>
	<?php endif; ?>
</div>

<?php if ( ! empty( $state['userCode'] ) ) : ?>
	<div class="acfatura-card acfatura-tone-violet">
		<h2><?php esc_html_e( 'İmza telefonu', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></h2>
		<?php ACFatura_Admin::flash_at( 'phone' ); ?>
		<p>
			<?php
			/* translators: %s: masked phone number */
			echo esc_html( sprintf( __( 'Her fatura imzasında GİB şu numaraya bir SMS kodu gönderir: %s', 'ac-fatura-e-arsiv-for-woocommerce' ), (string) $state['phoneMasked'] ) );
			?>
			<?php if ( ! empty( $state['phoneConfirmed'] ) ) : ?>
				<span class="acfatura-badge acfatura-signed"><?php esc_html_e( 'Doğrulandı', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></span>
			<?php else : ?>
				<span class="acfatura-badge acfatura-awaiting_sms"><?php esc_html_e( 'Doğrulanmadı', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></span>
			<?php endif; ?>
		</p>
		<?php if ( $acfatura_sms_sent ) : ?>
			<div class="notice notice-info inline">
				<p><strong><?php esc_html_e( 'SMS gönderildi. Telefonunuza ulaştı mı?', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></strong> <?php esc_html_e( 'Bu yalnızca bir ulaşma denemesidir: gelen kodu buraya girmeniz gerekmez ve kod hiçbir şeyi imzalamaz.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
				<p><a class="button button-primary" href="<?php echo esc_url( ACFatura_Admin::action_url( 'phone-confirmed', array( 'back' => 'settings' ) ) ); ?>"><?php esc_html_e( 'Evet, SMS geldi', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></a></p>
			</div>
		<?php endif; ?>
		<p><a class="button" href="<?php echo esc_url( ACFatura_Admin::action_url( 'sms-test', array( 'back' => 'settings' ) ) ); ?>"><?php esc_html_e( 'Deneme SMS\'i gönder', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></a></p>
		<p class="description"><?php esc_html_e( 'Numara mali müşavirinize aitse kodu her imzada ondan almanız gerekir; kendi numaranızı tanımlatmak için Dijital Vergi Dairesi\'nde iletişim bilgilerinizi güncelleyin.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
	</div>
<?php endif; ?>

<div class="acfatura-card acfatura-tone-pink">
	<h2><?php esc_html_e( 'Fatura kuralları', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></h2>
	<p><?php esc_html_e( 'Seçtiğiniz anda sipariş "İmzaya hazır" olarak sıraya alınır. İmza SMS kodu gerektirdiği için fatura kendiliğinden kesilmez; Faturalar sayfasında sıradakileri seçip tek SMS koduyla birlikte imzalarsınız.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
	<?php ACFatura_Admin::form_open( 'rules', 'settings' ); ?>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="acfatura-trigger"><?php esc_html_e( 'Fatura ne zaman hazırlansın?', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></label></th>
				<td>
					<select id="acfatura-trigger" name="invoice_trigger">
						<option value="fulfilled" <?php selected( $acfatura_s['invoiceTrigger'], 'fulfilled' ); ?>><?php esc_html_e( 'Sipariş "Tamamlandı" olunca (kargoya verilince; önerilen)', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></option>
						<option value="paid" <?php selected( $acfatura_s['invoiceTrigger'], 'paid' ); ?>><?php esc_html_e( 'Ödeme alınınca', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></option>
						<option value="manual" <?php selected( $acfatura_s['invoiceTrigger'], 'manual' ); ?>><?php esc_html_e( 'Yalnızca ben istediğimde', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></option>
					</select>
					<p class="description"><?php esc_html_e( 'Fatura kargodan önce kesilirse koliye ayrıca sevk irsaliyesi koymanız gerekir.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="acfatura-vat"><?php esc_html_e( 'Vergisi hesaplanmamış ürünler için KDV oranı', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></label></th>
				<td>
					<select id="acfatura-vat" name="default_vat_rate">
						<?php foreach ( array( 20 => '%20 (genel oran)', 10 => '%10', 1 => '%1', 0 => '%0 (KDV\'siz: istisna ya da muafiyet)' ) as $acfatura_rate_value => $acfatura_rate_label ) : ?>
							<option value="<?php echo esc_attr( $acfatura_rate_value ); ?>" <?php selected( (int) $acfatura_s['defaultVatRate'], $acfatura_rate_value ); ?>><?php echo esc_html( $acfatura_rate_label ); ?></option>
						<?php endforeach; ?>
					</select>
					<p class="description"><?php esc_html_e( 'WooCommerce\'te vergi tanımlı siparişlerde her kalem kendi oranıyla hesaplanır. Vergi tanımlı değilse bu oran kullanılır ve fiyat KDV dahil sayılır.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="acfatura-exempt"><?php esc_html_e( 'KDV\'siz satışın dayanağı', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></label></th>
				<td>
					<input type="text" id="acfatura-exempt" name="vat_exempt_note" value="<?php echo esc_attr( $acfatura_s['vatExemptNote'] ); ?>" class="large-text" maxlength="300" placeholder="<?php esc_attr_e( 'Örn. KDV Kanunu 17/4-a uyarınca KDV\'den istisnadır.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?>">
					<p class="description"><?php esc_html_e( '%0 seçerseniz zorunludur ve fatura notuna yazılır. %0 yalnızca kanuni bir istisna ya da muafiyet varsa doğrudur; karar ve sorumluluk size aittir.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
				</td>
			</tr>
		</table>
		<p><button type="submit" class="button button-primary"><?php esc_html_e( 'Kuralları kaydet', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></button></p>
	</form>
	<p class="description"><?php esc_html_e( 'Müşterinin TC kimlik numarası: eklenti ödeme sayfanıza karışmaz ve müşteriden numara istemez. Siparişte geçerli bir TC kimlik ya da vergi numarası varsa faturaya o yazılır; yoksa nihai tüketici numarası olan 11111111111 yazılır.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
</div>

<div class="acfatura-card acfatura-tone-green">
	<h2><?php esc_html_e( 'Kargo firmaları', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></h2>
	<p><?php esc_html_e( 'İnternet satışı faturasında gönderiyi taşıyan firmanın adı ve vergi numarası yer almalıdır. Siparişte kargo firması yazmıyorsa listedeki ilk firma kullanılır; en çok çalıştığınız firmayı en üste yazın.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
	<?php ACFatura_Admin::form_open( 'carriers', 'settings' ); ?>
		<table class="widefat acfatura-table acfatura-carriers">
			<thead><tr><th><?php esc_html_e( 'Firma adı', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></th><th><?php esc_html_e( 'Vergi numarası', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></th></tr></thead>
			<tbody>
				<?php foreach ( $acfatura_carriers as $acfatura_carrier ) : ?>
					<tr>
						<td><input type="text" name="carrier_name[]" value="<?php echo esc_attr( $acfatura_carrier['name'] ); ?>" class="regular-text" maxlength="100" placeholder="<?php esc_attr_e( 'Örn. Yurtiçi Kargo', 'ac-fatura-e-arsiv-for-woocommerce' ); ?>"></td>
						<td><input type="text" name="carrier_tax_id[]" value="<?php echo esc_attr( $acfatura_carrier['taxId'] ); ?>" maxlength="11" inputmode="numeric"></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<p class="description"><?php esc_html_e( 'Bir firmayı silmek için satırını boşaltın. Kaydedince yeni boş satırlar eklenir.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
		<p><button type="submit" class="button button-primary"><?php esc_html_e( 'Kargo firmalarını kaydet', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></button></p>
	</form>
</div>

<div class="acfatura-card acfatura-tone-blue">
	<h2><?php esc_html_e( 'Müşteriye giden fatura e-postası', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></h2>
	<p><?php esc_html_e( 'E-posta mağazanızın adıyla gönderilir; müşteri yanıtlarsa yanıt mağazanızın WooCommerce e-posta adresine gelir. GİB\'in düzenlediği fatura e-postaya PDF olarak eklenir.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
	<?php ACFatura_Admin::form_open( 'templates', 'settings' ); ?>
		<p>
			<label><input type="checkbox" name="auto_email" value="1" <?php checked( ! empty( $acfatura_s['autoEmail'] ) ); ?>> <?php esc_html_e( 'Fatura imzalanınca müşteriye kendiliğinden e-posta gönder', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></label>
		</p>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="acfatura-theme"><?php esc_html_e( 'E-posta tasarımı', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></label></th>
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
			<h3><?php esc_html_e( 'Önizleme (örnek bilgilerle, kayıtlı ayarlarınızla)', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></h3>
			<p><strong><?php esc_html_e( 'Konu:', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></strong> <?php echo esc_html( $acfatura_preview['subject'] ); ?></p>
			<iframe class="acfatura-preview" title="<?php esc_attr_e( 'E-posta önizlemesi', 'ac-fatura-e-arsiv-for-woocommerce' ); ?>" sandbox="" srcdoc="<?php echo esc_attr( $acfatura_preview['html'] ); ?>"></iframe>
		<?php endif; ?>

		<h3><?php esc_html_e( 'E-posta metni ve görünümü', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></h3>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="acfatura-subject"><?php esc_html_e( 'Konu', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></label></th>
				<td><input type="text" id="acfatura-subject" name="email_subject" value="<?php echo esc_attr( $acfatura_tpl['email']['subject'] ); ?>" class="large-text" maxlength="200"></td>
			</tr>
			<tr>
				<th scope="row"><label for="acfatura-body"><?php esc_html_e( 'Metin', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></label></th>
				<td>
					<textarea id="acfatura-body" name="email_body" rows="9" class="large-text" maxlength="4000"><?php echo esc_textarea( $acfatura_tpl['email']['body'] ); ?></textarea>
					<p class="description">
						<?php esc_html_e( 'Kullanabileceğiniz alanlar:', 'ac-fatura-e-arsiv-for-woocommerce' ); ?>
						<?php foreach ( (array) $state['options']['placeholders'] as $acfatura_key => $acfatura_label ) : ?>
							<code>{{<?php echo esc_html( $acfatura_key ); ?>}}</code> <?php echo esc_html( $acfatura_label ); ?>;
						<?php endforeach; ?>
					</p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="acfatura-logo"><?php esc_html_e( 'Logo adresi', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></label></th>
				<td>
					<input type="url" id="acfatura-logo" name="logo_url" value="<?php echo esc_attr( $acfatura_tpl['pdf']['logoUrl'] ); ?>" class="large-text" placeholder="https://">
					<p class="description"><?php esc_html_e( 'Ortam kütüphanenizdeki logonun https:// ile başlayan adresi. Boş bırakırsanız e-postada mağaza adınız yazar.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="acfatura-color"><?php esc_html_e( 'Vurgu rengi', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></label></th>
				<td><input type="color" id="acfatura-color" name="accent_color" value="<?php echo esc_attr( $acfatura_tpl['pdf']['accentColor'] ); ?>"></td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Alt satır', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></th>
				<td><label><input type="checkbox" name="show_branding" value="1" <?php checked( ! empty( $acfatura_tpl['email']['showBranding'] ) ); ?>> <?php esc_html_e( 'E-postanın altında "AC Fatura Servisi ile gönderildi" satırını göster', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></label></td>
			</tr>
		</table>
		<p><button type="submit" class="button button-primary"><?php esc_html_e( 'E-posta ayarlarını kaydet', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></button></p>
	</form>
</div>

<div class="acfatura-card acfatura-tone-amber">
	<h2><?php esc_html_e( 'Site bağlantısı', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></h2>
	<p>
		<?php
		/* translators: %s: site address */
		echo esc_html( sprintf( __( 'Bu site AC Fatura\'ya %s olarak bağlı.', 'ac-fatura-e-arsiv-for-woocommerce' ), (string) $state['site'] ) );
		?>
	</p>
	<p><a class="button-link acfatura-danger" href="<?php echo esc_url( ACFatura_Admin::action_url( 'forget', array( 'back' => 'invoices' ) ) ); ?>"><?php esc_html_e( 'Bu sitenin bağlantısını kaldır', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></a></p>
	<p class="description"><?php esc_html_e( 'Bağlantıyı kaldırmak eklentinin servisle konuşmasını durdurur. Servisteki GİB şifrenizi silmek için önce yukarıdan "Bağlantıyı kaldır"a basın.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
</div>
