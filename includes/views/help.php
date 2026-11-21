<?php
/**
 * Help: quick start, common questions, contact.
 *
 * @package ACFatura
 * @var array $state Service state.
 */

defined( 'ABSPATH' ) || exit;

$acfatura_steps = array(
	__( 'GİB hesabınızı bağlayın', 'ac-fatura-e-arsiv-for-woocommerce' )    => __( 'Kullanıcı kodu ve şifre, bir kez', 'ac-fatura-e-arsiv-for-woocommerce' ),
	__( 'İmza telefonunu doğrulayın', 'ac-fatura-e-arsiv-for-woocommerce' ) => __( 'Deneme SMS\'i ile', 'ac-fatura-e-arsiv-for-woocommerce' ),
	__( 'Kargo firmanızı tanımlayın', 'ac-fatura-e-arsiv-for-woocommerce' ) => __( 'Adı ve vergi numarası', 'ac-fatura-e-arsiv-for-woocommerce' ),
	__( 'Siparişi tamamlayın', 'ac-fatura-e-arsiv-for-woocommerce' )        => __( 'Fatura imza sırasına girer', 'ac-fatura-e-arsiv-for-woocommerce' ),
	__( 'SMS koduyla imzalayın', 'ac-fatura-e-arsiv-for-woocommerce' )      => __( 'Önizleyin, kodu girin', 'ac-fatura-e-arsiv-for-woocommerce' ),
	__( 'Fatura müşteriye gider', 'ac-fatura-e-arsiv-for-woocommerce' )     => __( 'E-postayla, PDF ekli', 'ac-fatura-e-arsiv-for-woocommerce' ),
);

$acfatura_faq = array(
	__( 'Eklenti nasıl çalışır?', 'ac-fatura-e-arsiv-for-woocommerce' ) => __( 'AC Fatura, e-Arşiv faturalarınızı kendi GİB e-Arşiv Portal hesabınızla keser. Araya özel entegratör girmez, kontör gerekmez. Fatura GİB\'de sizin adınıza oluşur ve portalda da görünür. Sipariş bilgileri fatura kesilirken servise gönderilir ve saklanmaz; yalnızca sipariş numarası, fatura numarası ve durumu tutulur.', 'ac-fatura-e-arsiv-for-woocommerce' ),
	__( 'Kimler kullanabilir?', 'ac-fatura-e-arsiv-for-woocommerce' ) => __( 'GİB e-Arşiv Portal kullanıcıları. e-Fatura mükellefleri portaldan e-Arşiv fatura kesemez; bu eklenti e-Fatura kesmez.', 'ac-fatura-e-arsiv-for-woocommerce' ),
	__( 'SMS kodu neden gerekiyor, hangi telefona geliyor?', 'ac-fatura-e-arsiv-for-woocommerce' ) => __( 'GİB, portaldan kesilen her faturanın SMS koduyla imzalanmasını ister. Kod, GİB\'de kayıtlı cep telefonuna gelir. Birden çok faturayı seçip tek kodla imzalayabilirsiniz. Kod gelmezse "Kodu yeniden gönder" ile yenisini isteyin.', 'ac-fatura-e-arsiv-for-woocommerce' ),
	__( 'Fatura ne zaman kesilir?', 'ac-fatura-e-arsiv-for-woocommerce' ) => __( 'Ayarlar\'da üç seçenek var: sipariş "Tamamlandı" olunca (önerilen), ödeme alınınca ya da yalnızca siz istediğinizde. İlk ikisinde sipariş kendiliğinden "İmzaya hazır" sırasına girer; imzayı siz SMS koduyla yaparsınız.', 'ac-fatura-e-arsiv-for-woocommerce' ),
	__( 'Müşterinin TC kimlik ya da vergi numarası', 'ac-fatura-e-arsiv-for-woocommerce' ) => __( 'Eklenti ödeme sayfanıza alan eklemez. Siparişte bir fatura alanı eklentisinin kaydettiği geçerli TC kimlik ya da vergi numarası varsa faturaya o yazılır; yoksa nihai tüketici numarası 11111111111 yazılır. Fatura sayfasında numarayı elle de girebilirsiniz.', 'ac-fatura-e-arsiv-for-woocommerce' ),
	__( 'KDV oranları', 'ac-fatura-e-arsiv-for-woocommerce' ) => __( 'Her kalem, WooCommerce\'in o siparişte hesapladığı vergi oranıyla faturalanır. Sitenizde vergi tanımlı değilse Ayarlar\'daki oran kullanılır ve fiyat KDV dahil sayılır.', 'ac-fatura-e-arsiv-for-woocommerce' ),
	__( 'İptal ve iade', 'ac-fatura-e-arsiv-for-woocommerce' ) => __( 'İptal, hatalı kesilen fatura içindir ve 8 gün içinde yapılır. Ürün iadesinde fatura iptal edilmez; iadeyi WooCommerce\'te yaparsınız, eklenti durumu "İade edildi" olarak gösterir.', 'ac-fatura-e-arsiv-for-woocommerce' ),
	__( 'Vergisel kararlar', 'ac-fatura-e-arsiv-for-woocommerce' ) => __( '%0 KDV, "fatura gerekmiyor" işareti ve benzeri kararlar satıcıya aittir. Eklenti bu seçenekleri sunar; doğru olup olmadığına siz ya da mali müşaviriniz karar verir.', 'ac-fatura-e-arsiv-for-woocommerce' ),
);
?>

<div class="acfatura-card acfatura-hero acfatura-hero-row">
	<img src="<?php echo esc_url( plugins_url( 'assets/icon.png', ACFATURA_FILE ) ); ?>" alt="" width="52" height="52">
	<div>
		<h2>AC Fatura – e-Arşiv Fatura Entegrasyonu</h2>
		<p><?php esc_html_e( 'WooCommerce siparişlerinizi kendi GİB e-Arşiv hesabınızdan faturalandırın. AC Studio tarafından geliştirildi.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
	</div>
</div>

<div class="acfatura-card">
	<h2><?php esc_html_e( 'Hızlı başlangıç', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></h2>
	<div class="acfatura-quick">
		<?php $acfatura_i = 0; ?>
		<?php foreach ( $acfatura_steps as $acfatura_title => $acfatura_hint ) : ?>
			<div><span><?php echo esc_html( ++$acfatura_i ); ?></span><strong><?php echo esc_html( $acfatura_title ); ?></strong><small><?php echo esc_html( $acfatura_hint ); ?></small></div>
		<?php endforeach; ?>
	</div>
	<p class="acfatura-actions">
		<a class="button button-primary" href="<?php echo esc_url( ACFatura_Admin::url( 'settings' ) ); ?>"><?php esc_html_e( 'Ayarlara git', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></a>
		<a class="button" href="<?php echo esc_url( ACFatura_Admin::url() ); ?>"><?php esc_html_e( 'Faturalara git', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></a>
	</p>
</div>

<div class="acfatura-card">
	<h2><?php esc_html_e( 'Sık sorulanlar', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></h2>
	<?php foreach ( $acfatura_faq as $acfatura_q => $acfatura_a ) : ?>
		<details class="acfatura-faq"><summary><?php echo esc_html( $acfatura_q ); ?></summary><p><?php echo esc_html( $acfatura_a ); ?></p></details>
	<?php endforeach; ?>
</div>

<div class="acfatura-card">
	<h2><?php esc_html_e( 'Bize yazın', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></h2>
	<p class="description"><?php esc_html_e( 'Genellikle 1 iş günü içinde yanıt veririz. Mesajınızda müşterilerinize ait kişisel bilgi paylaşmayın; sipariş numarası yeterlidir.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
	<?php ACFatura_Admin::form_open( 'support', 'help', array( 'kind' => 'contact' ) ); ?>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="acfatura-topic"><?php esc_html_e( 'Konu başlığı', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></label></th>
				<td>
					<select id="acfatura-topic" name="topic">
						<?php foreach ( (array) $state['options']['supportTopics'] as $acfatura_topic ) : ?>
							<option value="<?php echo esc_attr( $acfatura_topic['id'] ); ?>"><?php echo esc_html( $acfatura_topic['label'] ); ?></option>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="acfatura-ssubject"><?php esc_html_e( 'Konu', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></label></th>
				<td><input type="text" id="acfatura-ssubject" name="subject" class="large-text" maxlength="150" required></td>
			</tr>
			<tr>
				<th scope="row"><label for="acfatura-smessage"><?php esc_html_e( 'Mesajınız', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></label></th>
				<td><textarea id="acfatura-smessage" name="message" rows="6" class="large-text" maxlength="5000" required></textarea></td>
			</tr>
			<tr>
				<th scope="row"><label for="acfatura-semail"><?php esc_html_e( 'Yanıt adresiniz', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></label></th>
				<td><input type="email" id="acfatura-semail" name="email" class="regular-text" required value="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>"></td>
			</tr>
		</table>
		<p><button type="submit" class="button button-primary"><?php esc_html_e( 'Mesajı gönder', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></button></p>
	</form>
</div>

<p class="description">
	<a href="https://alpercengiz.com/acfatura/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Destek sayfası', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></a> ·
	<a href="https://alpercengiz.com/acfatura/privacy/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Gizlilik politikası', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></a> ·
	<a href="https://alpercengiz.com/acfatura/terms/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Kullanım koşulları', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></a> ·
	<a href="https://alpercengiz.com/acfatura/dpa/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Veri işleme sözleşmesi', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></a>
</p>
