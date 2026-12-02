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
	__( 'Eklenti nasıl çalışır?', 'ac-fatura-e-arsiv-for-woocommerce' ) => array(
		__( 'AC Fatura, e-Arşiv faturalarınızı kendi GİB e-Arşiv Portal hesabınızla keser. Araya özel entegratör girmez, kontör gerekmez. Fatura GİB\'de sizin adınıza oluşur ve portalda da görünür.', 'ac-fatura-e-arsiv-for-woocommerce' ),
		__( 'Sipariş bilgileri (alıcı, ürünler, iskonto, KDV, kargo) WooCommerce\'ten okunur. Eklenti müşterilerinize ait hiçbir bilgiyi saklamaz; yalnızca sipariş numarasını, fatura numarasını ve durumunu tutar.', 'ac-fatura-e-arsiv-for-woocommerce' ),
	),
	__( 'Kimler kullanabilir? Kontör ya da e-Fatura gerekir mi?', 'ac-fatura-e-arsiv-for-woocommerce' ) => array(
		__( 'GİB e-Arşiv Portal kullanıcıları kullanabilir. Kontör, entegratör sözleşmesi ya da fatura başına ücret yoktur; yalnızca seçtiğiniz paketin aylık ücreti vardır.', 'ac-fatura-e-arsiv-for-woocommerce' ),
		__( 'e-Fatura gerekmez: faturalar e-Arşiv olarak kesilir. Bireysel müşterilere de şirketlere de kesilir; şirket siparişinde fatura vergi numarası ve unvanla, şirket adına düzenlenir.', 'ac-fatura-e-arsiv-for-woocommerce' ),
	),
	__( 'GİB kullanıcı kodu ve şifresini nereden alırım?', 'ac-fatura-e-arsiv-for-woocommerce' ) => array(
		__( 'e-Arşiv Portal\'a girişte kullandığınız kullanıcı kodu ve şifredir (Dijital Vergi Dairesi / İnteraktif Vergi Dairesi bilgileriniz). Elinizde yoksa vergi dairenizden ya da mali müşavirinizden isteyebilirsiniz.', 'ac-fatura-e-arsiv-for-woocommerce' ),
		__( 'Şifreniz AC Fatura servisinde şifrelenerek saklanır ve hiçbir ekranda gösterilmez. Ayarlar\'daki "Bağlantıyı kaldır" ya da "Bu sitenin bağlantısını kaldır ve verileri sil" ile hemen silinir. Eklentiyi WordPress\'ten sildiğinizde de servise silme isteği gider; site o sırada servise ulaşamazsa silinmez, bu yüzden önce Ayarlar\'dan kaldırmanızı öneririz.', 'ac-fatura-e-arsiv-for-woocommerce' ),
	),
	__( 'SMS kodu neden gerekiyor, hangi telefona geliyor?', 'ac-fatura-e-arsiv-for-woocommerce' ) => array(
		__( 'GİB, portaldan kesilen her faturanın SMS koduyla imzalanmasını ister. Kod, GİB\'de kayıtlı cep telefonuna gelir; eklenti bu numarayı değiştiremez.', 'ac-fatura-e-arsiv-for-woocommerce' ),
		__( 'Numara mali müşavirinize aitse kodu her seferinde ondan almanız gerekir. Kendi numaranızı tanımlatmak için Dijital Vergi Dairesi\'nde iletişim bilgilerinizi güncelleyin ya da vergi dairenize başvurun.', 'ac-fatura-e-arsiv-for-woocommerce' ),
		__( 'Kod gelmezse ya da süresi dolarsa "Kodu yeniden gönder" ile yenisini isteyebilirsiniz; önceki kod geçersiz olur.', 'ac-fatura-e-arsiv-for-woocommerce' ),
	),
	__( 'Fatura ne zaman kesilir?', 'ac-fatura-e-arsiv-for-woocommerce' ) => array(
		__( 'Ayarlar\'da üç seçenek var: sipariş "Tamamlandı" olunca (kargoya verilince; önerilen), ödeme alınınca ya da yalnızca siz istediğinizde. İlk ikisinde sipariş kendiliğinden "İmzaya hazır" sırasına girer.', 'ac-fatura-e-arsiv-for-woocommerce' ),
		__( 'İmza SMS kodu gerektirdiği için fatura kendiliğinden kesilmez. Faturalar sayfasında sıradakileri seçip tek SMS koduyla birlikte imzalarsınız.', 'ac-fatura-e-arsiv-for-woocommerce' ),
		__( 'Fatura kargodan önce kesilirse koliye ayrıca sevk irsaliyesi koymanız gerekir; kargoyla birlikte kesilen faturanın çıktısı irsaliye yerine geçer.', 'ac-fatura-e-arsiv-for-woocommerce' ),
	),
	__( 'Toplu imza: birden çok fatura tek SMS koduyla', 'ac-fatura-e-arsiv-for-woocommerce' ) => array(
		__( 'Faturalar sayfasında "İmzaya hazır olanları seç"e ya da tek tek siparişlere tıklayıp "Seçilenleri kes ve SMS iste"ye basarsınız; GİB\'in gönderdiği tek kodla hepsi imzalanır. Bir seferde en fazla 20 fatura seçilebilir. Toplu imza her pakette açıktır.', 'ac-fatura-e-arsiv-for-woocommerce' ),
	),
	__( 'Müşterinin TC kimlik ya da vergi numarası', 'ac-fatura-e-arsiv-for-woocommerce' ) => array(
		__( 'Eklenti ödeme sayfanıza alan eklemez. Siparişte bir fatura alanı eklentisinin kaydettiği geçerli TC kimlik ya da vergi numarası varsa faturaya o yazılır; yoksa nihai tüketici numarası 11111111111 yazılır. Fatura sayfasında numarayı elle de girebilirsiniz.', 'ac-fatura-e-arsiv-for-woocommerce' ),
	),
	__( 'KDV oranları', 'ac-fatura-e-arsiv-for-woocommerce' ) => array(
		__( 'Her kalem, WooCommerce\'in o siparişte hesapladığı vergi oranıyla faturalanır. Sitenizde vergi tanımlı değilse Ayarlar\'daki oran kullanılır ve fiyat KDV dahil sayılır. %0 yalnızca kanuni bir istisna ya da muafiyetiniz varsa seçilmelidir; dayanağı fatura notuna yazılır.', 'ac-fatura-e-arsiv-for-woocommerce' ),
	),
	__( 'İnternet satışı bilgileri ve kargo', 'ac-fatura-e-arsiv-for-woocommerce' ) => array(
		__( 'İnternet satışı faturasında web adresi, ödeme şekli ve tarihi, taşıyıcının adı ve vergi numarası ile gönderim tarihi bulunmalıdır. Eklenti bunları fatura notuna kendisi yazar.', 'ac-fatura-e-arsiv-for-woocommerce' ),
		__( 'Taşıyıcının adını ve vergi numarasını Ayarlar → Kargo firmaları bölümünde bir kez tanımlarsınız. Siparişte kargo firması yazmıyorsa listedeki ilk firma kullanılır; en çok çalıştığınız firmayı en üste yazın.', 'ac-fatura-e-arsiv-for-woocommerce' ),
	),
	__( 'İptal ve iade', 'ac-fatura-e-arsiv-for-woocommerce' ) => array(
		__( 'İptal, hatalı kesilen fatura ya da müşteriye hiç ulaşmayan gönderi içindir. İptal talebi faturanın alıcıya iletilmesinden itibaren 8 gün içinde verilir. Bireysel müşteriye kesilen faturada talep hemen sonuçlanır; şirket müşteride alıcının onayı gerekebilir.', 'ac-fatura-e-arsiv-for-woocommerce' ),
		__( 'Ürün iadesinde fatura iptal edilmez. İadeyi WooCommerce\'teki sipariş sayfasından yaparsınız; eklenti durumu "İade edildi" olarak gösterir. Bireysel müşteri fatura çıktısındaki iade bölümünü imzalayıp ürünle birlikte gönderir, şirket müşteri size iade faturası keser.', 'ac-fatura-e-arsiv-for-woocommerce' ),
	),
	__( 'Fatura müşteriye nasıl ulaşır?', 'ac-fatura-e-arsiv-for-woocommerce' ) => array(
		__( 'Fatura imzalanınca müşteriye kendiliğinden bir e-posta gider; Ayarlar\'dan kapatabilir, sipariş sayfasından yeniden gönderebilirsiniz. E-posta mağazanızın adıyla, logonuzla ve kendi metninizle gider; GİB faturası PDF olarak eklenir. Müşteri yanıtlarsa yanıt mağazanızın WooCommerce e-posta adresine gelir.', 'ac-fatura-e-arsiv-for-woocommerce' ),
	),
	__( 'Dövizli siparişler', 'ac-fatura-e-arsiv-for-woocommerce' ) => array(
		__( 'TL dışındaki siparişlerde fatura tutarları dövizde kalır ve TL kuru faturaya yazılır. Eklenti Merkez Bankası\'nın günlük döviz alış kurunu getirir; fatura sayfasında değiştirebilirsiniz.', 'ac-fatura-e-arsiv-for-woocommerce' ),
	),
	__( 'Fatura gerekmeyen siparişler', 'ac-fatura-e-arsiv-for-woocommerce' ) => array(
		__( 'Test siparişi, gönderilmeden iptal edilen sipariş, numune ya da garanti kapsamındaki bedelsiz değişim gibi durumlarda siparişi "Fatura gerekmiyor" olarak işaretleyebilirsiniz. Siparişin faturasız kalıp kalamayacağına siz karar verirsiniz.', 'ac-fatura-e-arsiv-for-woocommerce' ),
	),
	__( 'E-posta ve fatura görünümünü nasıl değiştiririm?', 'ac-fatura-e-arsiv-for-woocommerce' ) => array(
		__( 'Ayarlar → E-posta metni ve görünümü bölümünde e-posta tasarımını, konuyu ve metni seçersiniz. Logo ve renk Ayarlar → Fatura görünümü şablonu bölümünden gelir; orada şablon, renk, alt not ve görünecek bölümleri de seçersiniz. Bunların hepsi her pakette açıktır.', 'ac-fatura-e-arsiv-for-woocommerce' ),
		__( 'GİB\'in resmi fatura dosyası değişmez; bu görünüm müşterinin açtığı ve yazdırdığı sayfa içindir.', 'ac-fatura-e-arsiv-for-woocommerce' ),
	),
	__( 'Paketler ve aylık fatura sınırı', 'ac-fatura-e-arsiv-for-woocommerce' ) => array(
		__( 'Ücretsiz pakette ayda 10 fatura imzalanır; Standart 100, Standart 1000 ve Standart 1000+ paketlerde ayda 100, 1.000 ve 2.000 fatura. Bütün özellikler her pakette açıktır; paketler yalnızca fatura sayısıyla ayrılır. Sayaç her ayın 1\'inde sıfırlanır.', 'ac-fatura-e-arsiv-for-woocommerce' ),
		__( 'Sınır dolunca yeni imza yapılmaz ama siparişler kaybolmaz: "İmzaya hazır" sırasında bekler. Paketler sayfasından daha büyük bir paket alıp hemen devam edebilir ya da ayın 1\'ini bekleyebilirsiniz.', 'ac-fatura-e-arsiv-for-woocommerce' ),
		__( 'Paketi Paketler sayfasından seçtiğiniz süre için kartla (PayTR güvenli ödeme sayfası) ya da havale/EFT ile alırsınız; kendiliğinden yenilenmez. Bitişten 7 ve 1 gün önce e-postayla hatırlatırız.', 'ac-fatura-e-arsiv-for-woocommerce' ),
	),
	__( 'Promosyon kodu', 'ac-fatura-e-arsiv-for-woocommerce' ) => array(
		__( 'Paketler sayfasındaki "Promosyon kodunuz var mı?" kutusuna kodu yazın. Kod, ücretli paketi olmayan sitede Standart 1000 paketini 30 gün ücretsiz açar.', 'ac-fatura-e-arsiv-for-woocommerce' ),
		__( 'Süre bitince ücret çekilmez; 3 gün ek süre içinde paket satın almazsanız site Ücretsiz pakete döner.', 'ac-fatura-e-arsiv-for-woocommerce' ),
	),
	__( 'KankAI ne yapar?', 'ac-fatura-e-arsiv-for-woocommerce' ) => array(
		__( 'KankAI, eklentinin içindeki yapay zekâ yardımcısıdır. Eklentinin nasıl kullanıldığını anlatır; bu ayın özetini, imzaya hazır siparişleri ve bir siparişin fatura durumunu söyler.', 'ac-fatura-e-arsiv-for-woocommerce' ),
		__( '"Faturaları imzalat" derseniz imzaya hazır faturalarla bir imza kartı hazırlar. Faturayı kendisi imzalamaz: kartta "SMS iste"ye siz basarsınız, GİB\'in kodunu karttaki alana siz girersiniz. SMS kodunu sohbete yazmayın.', 'ac-fatura-e-arsiv-for-woocommerce' ),
		__( 'KankAI müşterilerinizin adını, adresini ve iletişim bilgilerini görmez, sohbet kaydedilmez. Vergi ve muhasebe kararı vermez. Her pakette günde 30 mesaj ücretsizdir; Ayarlar\'dan kapatabilirsiniz.', 'ac-fatura-e-arsiv-for-woocommerce' ),
	),
	__( 'Sık karşılaşılan sorunlar', 'ac-fatura-e-arsiv-for-woocommerce' ) => array(
		__( 'GİB bağlantısı kurulamıyor: kullanıcı kodu ve şifrenin e-Arşiv Portal\'a girişte kullandığınız bilgiler olduğundan emin olun ve portala bir kez kendiniz girmeyi deneyin. Art arda yanlış denemede GİB hesabı bir süre kilitleyebilir. "GİB portalına ulaşılamadı" yazıyorsa portal o an yanıt vermiyordur; birkaç dakika sonra yeniden deneyin.', 'ac-fatura-e-arsiv-for-woocommerce' ),
		__( 'SMS kodu hatalı ya da süresi doldu: "Kodu yeniden gönder" ile yeni kod isteyin ve yalnızca en son gelen kodu girin; önceki kodlar geçersizdir.', 'ac-fatura-e-arsiv-for-woocommerce' ),
		__( 'Fatura hakkı doldu: siparişler "İmzaya hazır" sırasında bekler. Paketler sayfasından paketinizi yükseltin ya da ayın 1\'ini bekleyin.', 'ac-fatura-e-arsiv-for-woocommerce' ),
		__( 'Sipariş sıraya girmedi: Ayarlar\'daki seçeneğe göre sipariş kargoya verilince ya da ödeme alınınca sıraya girer. "Yalnızca ben istediğimde" seçiliyse sipariş sayfasından faturayı siz başlatırsınız.', 'ac-fatura-e-arsiv-for-woocommerce' ),
	),
	__( 'Müşterim faturanın gelmediğini söylüyor', 'ac-fatura-e-arsiv-for-woocommerce' ) => array(
		__( 'Önce sipariş sayfasında faturanın "İmzalandı" olduğuna bakın; imzalanmamış faturanın e-postası gitmez. Siparişteki e-posta adresini kontrol edin ve müşteriden gereksiz (spam) klasörüne bakmasını isteyin.', 'ac-fatura-e-arsiv-for-woocommerce' ),
		__( 'Sipariş sayfasından fatura e-postasını yeniden gönderebilir ya da faturanın PDF\'ini alıp kendiniz iletebilirsiniz.', 'ac-fatura-e-arsiv-for-woocommerce' ),
	),
	__( 'Bize nasıl ulaşırım?', 'ac-fatura-e-arsiv-for-woocommerce' ) => array(
		__( 'Yardım sayfasının altındaki "Bize yazın" formunu kullanın; cevabı formdaki e-posta adresinize yazarız. Genellikle 1 iş günü içinde yanıt veririz (Pazartesi–Cuma).', 'ac-fatura-e-arsiv-for-woocommerce' ),
	),
);
?>

<div class="acfatura-card acfatura-hero acfatura-hero-row">
	<img src="<?php echo esc_url( plugins_url( 'assets/icon.png', ACFATURA_FILE ) ); ?>" alt="" width="52" height="52">
	<div>
		<h2>AC Fatura – Yapay Zekâ Destekli e-Arşiv Fatura</h2>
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
	<p><label class="screen-reader-text" for="acfatura-faq-search"><?php esc_html_e( 'Yardımda ara', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></label>
	<input type="search" id="acfatura-faq-search" class="acfatura-faq-search" placeholder="<?php esc_attr_e( 'Yardımda ara: SMS, iptal, paket…', 'ac-fatura-e-arsiv-for-woocommerce' ); ?>"></p>
	<div class="acfatura-faq-list">
	<?php foreach ( $acfatura_faq as $acfatura_q => $acfatura_a ) : ?>
		<details class="acfatura-faq"><summary><?php echo esc_html( $acfatura_q ); ?></summary><div class="acfatura-faq-a"><?php foreach ( $acfatura_a as $acfatura_p ) : ?><p><?php echo esc_html( $acfatura_p ); ?></p><?php endforeach; ?></div></details>
	<?php endforeach; ?>
	</div>
	<p class="acfatura-faq-empty" hidden><?php esc_html_e( 'Sonuç yok. Aşağıdaki "Bize yazın" formundan sorabilir ya da KankAI\'ye yazabilirsiniz.', 'ac-fatura-e-arsiv-for-woocommerce' ); ?></p>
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
