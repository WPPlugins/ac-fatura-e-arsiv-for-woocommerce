<?php
/**
 * First screen: what the plugin sends where, and the administrator's consent.
 *
 * @package ACFatura
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="acfatura-card acfatura-hero">
	<h2><?php esc_html_e( 'Siparişlerinizi kendi GİB e-Arşiv hesabınızdan faturalayın', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></h2>
	<p><?php esc_html_e( 'Entegratör ve kontör yok: faturalar sizin GİB e-Arşiv Portal hesabınızdan, sizin adınıza kesilir ve GİB\'in SMS koduyla imzalanır. Ayda 10 fatura ücretsizdir; bütün özellikler ücretsiz pakette de açıktır.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
</div>

<div class="acfatura-card">
	<h2><?php esc_html_e( 'Başlamadan önce: hangi veri nereye gider?', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></h2>
	<p><?php esc_html_e( 'Bu eklenti fatura kesmek için AC Fatura servisini (AC Studio, sunucular Avrupa Birliği\'nde) kullanır. Siz aşağıda onay verene kadar sitenizden hiçbir veri gönderilmez.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
	<ul class="acfatura-list">
		<li><strong><?php esc_html_e( 'GİB kullanıcı kodunuz ve şifreniz:', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></strong> <?php esc_html_e( 'faturayı sizin adınıza GİB e-Arşiv Portal\'da kesebilmek için servise gönderilir ve orada şifrelenerek saklanır. WordPress\'te saklanmaz.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></li>
		<li><strong><?php esc_html_e( 'Sipariş bilgileri:', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></strong> <?php esc_html_e( 'bir faturayı önizlediğinizde, kestiğinizde ya da e-postayla gönderdiğinizde o siparişin numarası ve tarihi, alıcı adı, adresi, telefonu, e-postası, varsa vergi/TC kimlik numarası, ürünleri, tutarları, ödeme ve kargo bilgileri servise gönderilir. Servis bunları fatura için kullanır ve saklamaz; sipariş numarasını, fatura numarasını, ETTN\'yi, tutarı, imza tarihini, durumu ve imzalayan GİB hesabının kodunu tutar.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></li>
		<li><strong><?php esc_html_e( 'Site adresiniz ve yönetici e-postanız:', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></strong> <?php esc_html_e( 'sitenizi tanımak ve paketinizle ilgili bildirimler için kaydedilir.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></li>
		<li><strong><?php esc_html_e( 'Fatura e-postası:', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></strong> <?php esc_html_e( 'müşteriye giden fatura e-postası servis üzerinden (Resend aracılığıyla) gönderilir.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></li>
		<li><strong><?php esc_html_e( 'Sipariş tamamlanınca ya da ödenince:', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></strong> <?php esc_html_e( 'faturanın imza sırasına girmesi için yalnızca sipariş numarası gönderilir.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></li>
		<li><strong><?php esc_html_e( 'Günde bir kez:', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></strong> <?php esc_html_e( 'paketinizin bitişini zamanında haber verebilmek için servisten sitenizin paket bilgisi istenir. AC Fatura ekranlarını açtığınızda da bağlantı, paket ve fatura durumları istenir (listede görünen siparişlerin yalnızca kayıt numarası gider).', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></li>
		<li><strong><?php esc_html_e( 'KankAI\'ye yazdığınızda:', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></strong> <?php esc_html_e( 'mesajınız, son birkaç mesaj ve son 30 siparişinizin numarası, tarihi, durumu ve tutarı gönderilir; alıcının adı, adresi, e-postası, telefonu ve kimlik numarası gönderilmez. Yanıt Google Cloud Vertex AI (Avrupa Birliği) ile üretilir. SMS kodu KankAI\'ye hiç gitmez. KankAI Ayarlar\'dan kapatılabilir.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></li>
		<li><strong><?php esc_html_e( 'Paket satın aldığınızda ya da Yardım formunu kullandığınızda:', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></strong> <?php esc_html_e( 'size keseceğimiz faturanın bilgileri ya da mesajınız ve cevap adresiniz gönderilir. Kartla ödemede ödeme PayTR\'ın güvenli sayfasında yapılır; PayTR\'a bu bilgiler ve IP adresiniz iletilir, kart bilgileriniz bize ulaşmaz.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></li>
		<li><strong><?php esc_html_e( 'Ayrılmak isterseniz:', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></strong> <?php esc_html_e( 'Ayarlar\'daki "Bu sitenin bağlantısını kaldır ve verileri sil" ya da eklentiyi silmek, servisteki GİB şifrenizi ve ayarlarınızı siler.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></li>
	</ul>
	<p>
		<a href="https://alpercengiz.com/acfatura/privacy/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Gizlilik politikası', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></a> ·
		<a href="https://alpercengiz.com/acfatura/terms/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Kullanım koşulları', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></a> ·
		<a href="https://alpercengiz.com/acfatura/dpa/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Veri işleme sözleşmesi', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></a>
	</p>
	<?php ACFatura_Admin::form_open( 'register', 'settings' ); ?>
		<p>
			<label>
				<input type="checkbox" name="consent" value="1" required>
				<?php esc_html_e( 'Yukarıdaki verilerin fatura kesmek amacıyla AC Fatura servisine gönderilmesini onaylıyorum.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?>
			</label>
		</p>
		<p><button type="submit" class="button button-primary button-hero"><?php esc_html_e( 'Onayla ve bağlan', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></button></p>
		<p class="description"><?php esc_html_e( 'Bağlantı sırasında servis, isteğin gerçekten bu siteden geldiğini doğrulamak için sitenizin REST API\'sine bir kez erişir. Siteniz internetten erişilebilir olmalıdır.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
	</form>
</div>
