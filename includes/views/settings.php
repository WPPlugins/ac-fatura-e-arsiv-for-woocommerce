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
				<?php ACFatura_Admin::action_button( 'disconnect', __( 'Bağlantıyı kaldır', 'ac-fatura-e-arsiv-for-woocommerce' ), array( 'back' => 'settings' ), 'button-link acfatura-danger', __( 'GİB bağlantısı kaldırılsın mı? Kayıtlı şifreniz servisten silinir; fatura kesmek için yeniden bağlamanız gerekir.', 'ac-fatura-e-arsiv-for-woocommerce' ) ); ?>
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
				<p><?php ACFatura_Admin::action_button( 'phone-confirmed', __( 'Evet, SMS geldi', 'ac-fatura-e-arsiv-for-woocommerce' ), array( 'back' => 'settings' ), 'button button-primary' ); ?></p>
			</div>
		<?php endif; ?>
		<p><?php ACFatura_Admin::action_button( 'sms-test', __( 'Deneme SMS\'i gönder', 'ac-fatura-e-arsiv-for-woocommerce' ), array( 'back' => 'settings' ) ); ?></p>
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
						<td data-label="<?php esc_attr_e( 'Firma adı', 'ac-fatura-e-arsiv-for-woocommerce' ); ?>"><input type="text" name="carrier_name[]" aria-label="<?php esc_attr_e( 'Firma adı', 'ac-fatura-e-arsiv-for-woocommerce' ); ?>" value="<?php echo esc_attr( $acfatura_carrier['name'] ); ?>" class="regular-text" maxlength="100" placeholder="<?php esc_attr_e( 'Örn. Yurtiçi Kargo', 'ac-fatura-e-arsiv-for-woocommerce' ); ?>"></td>
						<td data-label="<?php esc_attr_e( 'Vergi numarası', 'ac-fatura-e-arsiv-for-woocommerce' ); ?>"><input type="text" name="carrier_tax_id[]" aria-label="<?php esc_attr_e( 'Vergi numarası', 'ac-fatura-e-arsiv-for-woocommerce' ); ?>" value="<?php echo esc_attr( $acfatura_carrier['taxId'] ); ?>" maxlength="11" inputmode="numeric"></td>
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
			<div class="acfatura-fit" data-width="360"><iframe class="acfatura-preview" title="<?php esc_attr_e( 'E-posta önizlemesi', 'ac-fatura-e-arsiv-for-woocommerce' ); ?>" sandbox="allow-same-origin" srcdoc="<?php echo esc_attr( $acfatura_preview['html'] ); ?>"></iframe></div>
		<?php endif; ?>

		<h3><?php esc_html_e( 'E-posta metni ve görünümü', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></h3>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="acfatura-subject"><?php esc_html_e( 'Konu', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></label></th>
				<td><textarea id="acfatura-subject" name="email_subject" rows="1" class="large-text" maxlength="200"><?php echo esc_textarea( $acfatura_tpl['email']['subject'] ); ?></textarea></td>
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
				<th scope="row"><?php esc_html_e( 'Alt satır', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></th>
				<td><label><input type="checkbox" name="show_branding" value="1" <?php checked( ! empty( $acfatura_tpl['email']['showBranding'] ) ); ?>> <?php esc_html_e( 'E-postanın altında "AC Fatura Servisi ile gönderildi" satırını göster', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></label></td>
			</tr>
		</table>
		<?php acfatura_keep_pdf_fields( $acfatura_tpl['pdf'] ); ?>
		<p class="description"><?php esc_html_e( 'Logo ve vurgu rengi aşağıdaki "Fatura görünümü şablonu" bölümünden gelir.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
		<p><button type="submit" class="button button-primary"><?php esc_html_e( 'E-posta ayarlarını kaydet', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></button></p>
	</form>
</div>

<div class="acfatura-card acfatura-tone-violet" id="acfatura-template">
	<h2><?php esc_html_e( 'Fatura görünümü şablonu', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></h2>
	<p><?php esc_html_e( 'Yazdırılan ve PDF olarak kaydedilen fatura görünümünün ayarları. Sonucu herhangi bir siparişin sayfasındaki "Fatura görünümü" bölümünde görürsünüz. Satıcı bilgileri GİB kaydınızdan gelir.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
	<?php ACFatura_Admin::form_open( 'pdf-template', 'settings' ); ?>
		<?php acfatura_keep_email_fields( $acfatura_s, $acfatura_tpl['email'] ); ?>
		<div class="acfatura-field">
			<span class="acfatura-label"><?php esc_html_e( 'Logo', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></span>
			<div class="acfatura-logo-row">
				<img id="acfatura-logo-img" src="<?php echo esc_url( $acfatura_tpl['pdf']['logoUrl'] ); ?>" alt="<?php esc_attr_e( 'Logonuz', 'ac-fatura-e-arsiv-for-woocommerce' ); ?>" <?php echo '' === $acfatura_tpl['pdf']['logoUrl'] ? 'hidden' : ''; ?>>
				<span id="acfatura-logo-none" class="description" <?php echo '' !== $acfatura_tpl['pdf']['logoUrl'] ? 'hidden' : ''; ?>><?php esc_html_e( 'Henüz logo yok; e-postada ve faturada mağaza adınız yazar.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></span>
				<button type="button" class="button" id="acfatura-logo-pick"><?php esc_html_e( 'Ortam kütüphanesinden seç', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></button>
				<button type="button" class="button-link acfatura-danger" id="acfatura-logo-clear" <?php echo '' === $acfatura_tpl['pdf']['logoUrl'] ? 'hidden' : ''; ?>><?php esc_html_e( 'Logoyu kaldır', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></button>
			</div>
			<input type="hidden" id="acfatura-logo" name="logo_url" value="<?php echo esc_attr( $acfatura_tpl['pdf']['logoUrl'] ); ?>">
			<p class="description" id="acfatura-logo-hint"><?php esc_html_e( 'PNG, JPG ya da WebP. Logo sitenizin ortam kütüphanesinden gelir; adresi https:// ile başlamalıdır. Seçtikten sonra "Şablonları kaydet"e basın.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
		</div>
		<div class="acfatura-field">
			<label class="acfatura-label" for="acfatura-pdf-theme"><?php esc_html_e( 'Şablon', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></label>
			<select id="acfatura-pdf-theme" name="pdf_theme">
				<?php foreach ( (array) ( isset( $state['options']['pdfThemes'] ) ? $state['options']['pdfThemes'] : $state['options']['themes'] ) as $acfatura_key => $acfatura_label ) : ?>
					<option value="<?php echo esc_attr( $acfatura_key ); ?>" <?php selected( $acfatura_tpl['pdf']['theme'], $acfatura_key ); ?>><?php echo esc_html( $acfatura_label ); ?></option>
				<?php endforeach; ?>
			</select>
		</div>
		<div class="acfatura-field">
			<span class="acfatura-label" id="acfatura-palette-label"><?php esc_html_e( 'Renk paleti', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></span>
			<div class="acfatura-palette" role="group" aria-labelledby="acfatura-palette-label">
				<?php
				$acfatura_palette = array(
					'#1f2937' => __( 'Antrasit', 'ac-fatura-e-arsiv-for-woocommerce' ),
					'#111827' => __( 'Siyah', 'ac-fatura-e-arsiv-for-woocommerce' ),
					'#1e3a8a' => __( 'Lacivert', 'ac-fatura-e-arsiv-for-woocommerce' ),
					'#2563eb' => __( 'Mavi', 'ac-fatura-e-arsiv-for-woocommerce' ),
					'#0d9488' => __( 'Turkuaz', 'ac-fatura-e-arsiv-for-woocommerce' ),
					'#15803d' => __( 'Yeşil', 'ac-fatura-e-arsiv-for-woocommerce' ),
					'#e8913a' => __( 'Turuncu', 'ac-fatura-e-arsiv-for-woocommerce' ),
					'#dc2626' => __( 'Kırmızı', 'ac-fatura-e-arsiv-for-woocommerce' ),
					'#9f1239' => __( 'Bordo', 'ac-fatura-e-arsiv-for-woocommerce' ),
					'#7c3aed' => __( 'Mor', 'ac-fatura-e-arsiv-for-woocommerce' ),
					'#db2777' => __( 'Pembe', 'ac-fatura-e-arsiv-for-woocommerce' ),
					'#92400e' => __( 'Kahve', 'ac-fatura-e-arsiv-for-woocommerce' ),
				);
				foreach ( $acfatura_palette as $acfatura_hex => $acfatura_name ) :
					?>
					<button type="button" class="acfatura-swatch" data-color="<?php echo esc_attr( $acfatura_hex ); ?>" title="<?php echo esc_attr( $acfatura_name ); ?>" aria-label="<?php echo esc_attr( $acfatura_name ); ?>" aria-pressed="<?php echo strtolower( $acfatura_tpl['pdf']['accentColor'] ) === $acfatura_hex ? 'true' : 'false'; ?>" style="background:<?php echo esc_attr( $acfatura_hex ); ?>"></button>
				<?php endforeach; ?>
				<label class="acfatura-custom-color"><?php esc_html_e( 'Özel renk', 'ac-fatura-e-arsiv-for-woocommerce' ); ?> <input type="color" id="acfatura-color-pick" value="<?php echo esc_attr( $acfatura_tpl['pdf']['accentColor'] ); ?>"></label>
			</div>
		</div>
		<div class="acfatura-field">
			<label class="acfatura-label" for="acfatura-color"><?php esc_html_e( 'Vurgu rengi', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></label>
			<input type="text" id="acfatura-color" name="accent_color" value="<?php echo esc_attr( $acfatura_tpl['pdf']['accentColor'] ); ?>" maxlength="7" pattern="#[0-9a-fA-F]{6}">
			<p class="description"><?php esc_html_e( 'Paletten seçin, özel renk belirleyin ya da kodunu yazın (#1f2937 biçiminde). E-postada ve fatura görünümünde kullanılır.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
		</div>
		<div class="acfatura-field">
			<label class="acfatura-label" for="acfatura-pdf-footer"><?php esc_html_e( 'Alt not', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></label>
			<textarea id="acfatura-pdf-footer" name="pdf_footer" rows="2" maxlength="500" class="large-text"><?php echo esc_textarea( $acfatura_tpl['pdf']['footer'] ); ?></textarea>
		</div>
		<p><label><input type="checkbox" name="show_return" value="1" <?php checked( ! empty( $acfatura_tpl['pdf']['showReturnSection'] ) ); ?>> <?php esc_html_e( 'İade bölümünü yazdır (müşteri iadede doldurup imzalar)', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></label></p>
		<p><label><input type="checkbox" name="show_note" value="1" <?php checked( ! empty( $acfatura_tpl['pdf']['showNote'] ) ); ?>> <?php esc_html_e( 'Fatura notunu yazdır', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></label></p>
		<p class="acfatura-actions">
			<button type="submit" class="button button-primary"><?php esc_html_e( 'Şablonları kaydet', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></button>
			<button type="button" class="button-link" id="acfatura-template-reset" data-footer="<?php echo esc_attr( isset( $state['options']['defaultPdfFooter'] ) ? $state['options']['defaultPdfFooter'] : '' ); ?>"><?php esc_html_e( 'Varsayılan görünüme dön', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></button>
		</p>
	</form>
</div>

<?php if ( ! empty( $state['kankai'] ) ) : ?>
<div class="acfatura-card acfatura-tone-violet" id="acfatura-kankai">
	<h2><?php esc_html_e( 'KankAI asistanı', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></h2>
	<p><?php esc_html_e( 'KankAI, sağ alttaki fatura yardımcınızdır: faturalarınızı sorabilir, imzaya hazır faturalar için imza kartı isteyebilirsiniz. Faturayı kendisi imzalamaz; SMS\'i karttan siz istersiniz, kodu karttaki alana siz girersiniz. Kod KankAI\'ye gitmez. Her pakette ücretsizdir, günde 30 mesaj.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
	<p class="description"><?php esc_html_e( 'Yanıtlar Google Cloud Vertex AI (AB) ile üretilir. Her mesajla son 30 siparişinizin numarası, tarihi, durumu ve tutarı gider; müşteri bilgisi gitmez, sohbet kaydedilmez.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
	<?php ACFatura_Admin::form_open( 'kankai-pref', 'settings' ); ?>
		<p><label><input type="checkbox" name="kankai_on" value="1" <?php checked( ! empty( $state['settings']['kankaiOn'] ) ); ?>> <?php esc_html_e( 'KankAI\'yi göster', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></label></p>
		<p class="acfatura-actions"><button type="submit" class="button"><?php esc_html_e( 'Kaydet', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></button></p>
	</form>
</div>
<?php endif; ?>

<div class="acfatura-card acfatura-tone-amber">
	<h2><?php esc_html_e( 'Site bağlantısı', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></h2>
	<p>
		<?php
		/* translators: %s: site address */
		echo esc_html( sprintf( __( 'Bu site AC Fatura\'ya %s olarak bağlı.', 'ac-fatura-e-arsiv-for-woocommerce' ), (string) $state['site'] ) );
		?>
	</p>
	<p><?php ACFatura_Admin::action_button( 'forget', __( 'Bu sitenin bağlantısını kaldır ve verileri sil', 'ac-fatura-e-arsiv-for-woocommerce' ), array( 'back' => 'invoices' ), 'button-link acfatura-danger', __( 'Sitenin bağlantısı kaldırılsın mı? GİB şifreniz, ayarlarınız, şablonlarınız, imza sırası ve ödenmemiş talepler servisten silinir. Kesilmiş faturalarınız GİB\'de durur. Bu işlem geri alınamaz.', 'ac-fatura-e-arsiv-for-woocommerce' ) ); ?></p>
	<p class="description"><?php esc_html_e( 'Servisteki GİB kullanıcı kodunuz ve şifreniz, firma bilgileriniz, ayarlarınız ve ödenmemiş paket talepleriniz silinir. Siteyi yeniden bağlarsanız aynı siparişe ikinci kez fatura kesilmesin diye yalnızca faturası kesilmiş ya da "gerekmiyor" işaretli siparişlerin numarası, fatura numarası, ETTN\'si, tutarı ve durumu; ödediğiniz paketlerin kaydı da size kestiğimiz fatura için tutulur. Müşteri bilgisi tutulmaz. Ödenmiş paket süreniz, yeniden bağlandığınızda kaldığı yerden sürer.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
</div>
