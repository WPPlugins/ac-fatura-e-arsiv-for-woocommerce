=== AC Fatura – Yapay Zekâ Destekli e-Arşiv Fatura for WooCommerce ===
Contributors: alpercengiz
Tags: e-arsiv, e-fatura, fatura, gib, yapay zeka
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.4.5
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Yapay zekâ destekli WooCommerce e-Arşiv fatura: KankAI'ye "faturaları imzalat" deyin, siparişleriniz kendi GİB hesabınızdan faturalansın. Kontör yok.

== Description ==

**Sağ alttaki KankAI'ye yazın, imzaya hazır faturaları dizsin; siz yalnızca SMS kodunu girin.** KankAI, WooCommerce fatura eklentisi AC Fatura'nın yapay zekâ yardımcısıdır: "faturaları imzalat" dediğinizde imza kartını hazırlar, aylık özetinizi ve faturası kesilmeyen siparişleri gösterir. Faturayı kendisi imzalamaz; kod sizde kalır.

**Bir WooCommerce siparişini saniyeler içinde faturalayın: alıcı, ürünler, kargo ve KDV siparişten gelir, GİB'in gönderdiği SMS koduyla onaylarsınız, müşteriniz PDF'i e-postayla alır. Her pakette bütün özellikler.**

AC Fatura, WooCommerce siparişlerinizin e-Arşiv faturalarını GİB e-Arşiv Portalı'ndaki kendi hesabınızdan, kendi adınıza keser. Arada özel entegratör yoktur, kontör satın almazsınız. Fatura GİB'de oluşur ve portalınızda da görünür.

= Nasıl çalışır? =

1. GİB e-Arşiv Portalı kullanıcı kodunuzu ve şifrenizi bir kez girersiniz.
2. Sipariş tamamlanınca (isterseniz ödeme alınınca) faturası imza sırasına girer. Alıcı, ürünler, kargo ve KDV siparişten doldurulur.
3. Faturayı önizler, GİB'in telefonunuza gönderdiği SMS koduyla imzalarsınız. Birden fazla fatura tek kodla birlikte imzalanabilir.
4. GİB'in kestiği fatura, PDF ekiyle müşterinize e-postayla gider.

= Özellikler =

* Entegratör sözleşmesi ve kontör yok; kendi GİB hesabınızı kullanırsınız
* Fatura önizleme; tutar siparişle uyuşmazsa uyarı
* Tek SMS koduyla toplu imza (bir seferde 20 faturaya kadar)
* Müşteriye PDF ekli fatura e-postası; logo, renk, tasarım ve metin sizin
* İptal talebi; GİB'in resmi fatura dosyasını (ZIP) ve PDF'ini indirme
* İnternet satışı bilgileri (ödeme şekli, kargo firması ve vergi numarası, gönderim tarihi) fatura notuna yazılır
* Ürün satırı başına KDV oranı; döviz siparişlerinde TCMB kuru
* WooCommerce sipariş listesinde fatura durumu sütunu
* KankAI fatura yardımcısı: "faturaları imzalat" deyin, imzaya hazır faturaları karta dizsin; SMS kodunu karttaki alana siz girersiniz. Aylık özet, faturası kesilmeyen siparişler ve tek siparişin durumu. Her pakette ücretsiz, Ayarlar'dan kapatılabilir.
* WooCommerce Yüksek Performanslı Sipariş Depolama (HPOS) uyumlu

= Kimler için? =

GİB e-Arşiv Portalı'nı kullanan satıcılar için. Faturalar e-Arşiv olarak kesilir: bireysel müşterilere de şirketlere de (vergi numarası ve unvanla, şirket adına).

Her imza GİB'in SMS kodunu gerektirdiği için faturalar tam otomatik kesilmez. %0 KDV veya "fatura gerekmez" gibi vergi kararları satıcıya aittir.

= Fiyatlar =

Eklenti ücretsizdir ve bütün özellikler her pakette vardır. AC Fatura hizmetinin paketleri yalnızca aylık fatura sayısında ayrılır (fiyatlara KDV dahildir):

* Ücretsiz: ayda 10 faturaya kadar
* Standart 100: ayda 100 faturaya kadar, aylık 399 TL
* Standart 1000: ayda 1.000 faturaya kadar, aylık 599 TL
* Standart 1000+: ayda 2.000 faturaya kadar, aylık 999 TL

Fatura başına ücret yoktur.

= English =

AC Fatura is an AI-assisted WooCommerce invoice plugin for Türkiye: it issues the e-Arşiv invoices of your WooCommerce orders through your own account on the GİB e-Arşiv Portal (the Turkish Revenue Administration's free invoicing portal), in your name. No private integrator sits in between and you do not buy credits ("kontör"). Every invoice is signed with the SMS code GİB sends to your phone; several invoices can be signed with one code. The customer receives the invoice PDF by e-mail. KankAI, the built-in invoice assistant, answers questions about your invoices and lines up the ready ones on a signing card; you request the SMS code and type it in yourself. The plugin's screens are in Turkish, because it serves sellers who invoice under Turkish tax rules. It does not issue e-Fatura. The plugin is free; the AC Fatura service has a free plan (10 invoices a month) and paid plans that differ only in the number of invoices.

== External services ==

Bu eklenti, GİB'de e-Arşiv fatura kesmek için **AC Fatura hizmetini** (`https://api.faturaservisi.com` adresindeki dış API) kullanır. Hizmeti eklentinin yazarı Alper Cengiz (AC Studio, Berlin, Almanya) sağlar; sunucular Avrupa Birliği'ndedir. Eklenti hizmet olmadan çalışmaz. Eklentiyi kurmak tek başına veri göndermez: veri, bir yönetici eklentinin ilk ekranındaki onay kutusunu işaretleyip "Onayla ve bağlan"a bastıktan sonra gönderilir.

Hizmete ne zaman ne gönderilir:

* **Site bağlanırken:** site adresiniz ve yönetici e-posta adresi. İsteğin gerçekten sitenizden geldiğini doğrulamak için hizmet, sitenizin REST API'sindeki `ac-fatura/v1/verify` yolunu bir kez okur.
* **GİB hesabı bağlanırken:** GİB e-Arşiv Portalı kullanıcı kodunuz ve şifreniz. Hizmet bunları sizin adınıza GİB'de fatura kesebilmek için şifreli saklar; WordPress veritabanında tutulmaz. Ayarlardaki "Bağlantıyı kaldır" şifreyi hizmetten siler.
* **Eklenti ekranları açılınca ve günde bir kez:** sitenin bağlantı, paket ve fatura durumları sorulur; listede görünen siparişlerin yalnızca kayıt numarası gider. Sipariş bilgisi gitmez.
* **Fatura önizlenirken, kesilirken veya e-postayla gönderilirken:** o siparişin numarası ve tarihi, alıcının adı, adresi, telefonu ve e-posta adresi, varsa T.C. kimlik / vergi numarası, ürün satırları, tutarlar, ödeme ve kargo bilgileri. Hizmet bunları GİB'e iletir ve saklamaz; sipariş numarasını, fatura numarasını, ETTN'yi, tutarı, imza tarihini, durumu ve imzalayan GİB hesabının kodunu tutar.
* **Sipariş tamamlanınca veya ödeme alınınca:** yalnızca sipariş numarası (imza sırasına almak için).
* **Paket satın alınırken:** size keseceğimiz faturanın bilgileri (ad/unvan, vergi numarası, adres, e-posta; kartla ödemede telefon).
* **Yardım formu gönderilirken:** mesajınız ve cevap adresiniz.
* **Site bağlantısı kaldırılınca ya da eklenti silinince:** hizmetten verilerin silinmesi istenir. GİB kullanıcı kodu ve şifresi, firma bilgileri, ayarlar, şablonlar, imza sırası, KankAI sayaçları ve ödenmemiş paket talepleri silinir. Yeniden bağlanınca aynı siparişe ikinci fatura kesilmesin diye faturası kesilmiş ya da "gerekmiyor" işaretli siparişlerin numarası, fatura numarası, ETTN'si, tutarı ve durumu; ödenen paketlerin kaydı da kestiğimiz fatura için tutulur. Müşteri bilgisi tutulmaz. Eklenti silinirken hizmete ulaşılamazsa istek gitmez; bu yüzden önce Ayarlar'dan kaldırın.
* **KankAI'ye mesaj yazıldığında:** mesajınız, son birkaç mesaj ve son 30 siparişinizin numarası, tarihi, durumu ve tutarı. Alıcının adı, adresi, e-postası, telefonu ve kimlik / vergi numarası gönderilmez. SMS kodu KankAI'ye hiç gönderilmez; yalnızca imza adımına gider. Sohbet saklanmaz. KankAI Ayarlar'dan kapatılabilir.

Faturayı kesmek için hizmet, hesabınızla **GİB e-Arşiv Portalı**na (earsivportal.efatura.gov.tr; T.C. Gelir İdaresi Başkanlığı) bağlanır ve fatura e-postasını **Resend** (resend.com) üzerinden gönderir. Döviz siparişlerinde kur **T.C. Merkez Bankası**ndan (tcmb.gov.tr) okunur. KankAI'nin yanıtları **Google Cloud Vertex AI** (Gemini, Avrupa Birliği uç noktası; cloud.google.com/vertex-ai) ile üretilir; Google bu veriyi model eğitmek için kullanmaz. Paket kartla alınırsa ödeme, hizmetin ödeme sayfasında **PayTR**'ın (paytr.com; PayTR Ödeme ve Elektronik Para Kuruluşu A.Ş.) güvenli ödeme formunda yapılır; kart bilgileri ne eklentiye ne hizmete ulaşır. PayTR'a paketin adı, tutarı, fatura bilgilerinizden ad, adres, e-posta ve telefon ile ödeme yapılan IP adresi iletilir.

**English:** This plugin relies on the AC Fatura service, an external API at `https://api.faturaservisi.com`, provided by the plugin's author Alper Cengiz (AC Studio), Berlin, Germany, with servers in the European Union. Nothing is sent until an administrator ticks the consent box and presses "Onayla ve bağlan" (Agree and connect). It sends: the site address and administrator e-mail when connecting (and reads the site's `ac-fatura/v1/verify` REST route once to verify the request); the GİB portal user code and password when connecting the GİB account (stored encrypted by the service, not in WordPress; "Bağlantıyı kaldır" deletes it); the order's number, date, buyer name, address, phone, e-mail, national ID / tax number if present, line items, amounts, payment and shipping details when previewing, issuing or e-mailing an invoice (passed on to GİB, not stored; the order number, invoice number, ETTN, total, signing date, status and the code of the signing GİB account are kept); only the order number when an order is completed or paid; when the plugin's screens are opened and once a day, a request for the site's connection, plan and invoice statuses (with the ids of the listed orders only); when the site is disconnected or the plugin is deleted, a request to delete the site's data (the GİB user code and password, company data, settings, templates, queue, KankAI counters and unpaid purchases are deleted; which orders already have an invoice, and paid purchases, are kept, without buyer data); billing details (and, for a card payment, a phone number) when buying a plan; your message and reply address when using the help form; when you write to KankAI, your message, the last few messages and the number, date, status and total of your 30 most recent orders (no buyer name, address, e-mail, phone or ID number; the SMS code is never sent to KankAI; the chat is not stored). The service connects to the GİB e-Arşiv Portal (earsivportal.efatura.gov.tr), sends invoice e-mails through Resend (resend.com) and reads exchange rates from the Central Bank of the Republic of Türkiye (tcmb.gov.tr). KankAI's answers are generated with Google Cloud Vertex AI (Gemini, European Union endpoint). A plan paid by card is paid on the service's payment page in the secure form of PayTR (paytr.com); card details reach neither the plugin nor the service, and PayTR receives the plan name, the amount, your name, address, e-mail and phone, and the IP address the payment is made from.

* Hizmet / Service: [Kullanım koşulları / Terms of use](https://alpercengiz.com/acfatura/terms/) · [Gizlilik politikası / Privacy policy](https://alpercengiz.com/acfatura/privacy/) · [Veri işleme sözleşmesi / Data processing agreement](https://alpercengiz.com/acfatura/dpa/)
* GİB: [e-Arşiv Portalı](https://earsivportal.efatura.gov.tr/) · [gib.gov.tr](https://www.gib.gov.tr/)
* Resend: [Terms](https://resend.com/legal/terms-of-service) · [Privacy](https://resend.com/legal/privacy-policy)
* Google Cloud Vertex AI: [Terms](https://cloud.google.com/terms) · [Privacy](https://cloud.google.com/terms/cloud-privacy-notice)
* PayTR: [Gizlilik / Privacy](https://www.paytr.com/gizlilik-politikasi) · [KVKK](https://www.paytr.com/kisisel-verilerin-korunmasi)

== Installation ==

1. Eklentiyi kurun ve etkinleştirin (WooCommerce gerekir).
2. WooCommerce → AC Fatura'yı açın, veri aktarımını onaylayın ve "Onayla ve bağlan"a basın.
3. Ayarlar sekmesinde GİB kullanıcı kodunuzu ve şifrenizi girin, imza telefonunu doğrulayın ve kargo firmanızı tanımlayın.
4. Siparişlerinizi Faturalar sekmesinden faturalayın.

Sitenizin internetten erişilebilir olması ve REST API'sinin kapatılmamış olması gerekir.

== Frequently Asked Questions ==

= e-Fatura keser mi? =

Hayır. Yalnızca GİB e-Arşiv Portalı üzerinden e-Arşiv fatura keser.

= Kontör veya entegratör sözleşmesi gerekir mi? =

Hayır. Faturalar kendi GİB e-Arşiv Portalı hesabınızdan kesilir.

= Faturalar otomatik kesilir mi? =

Sipariş imza sırasına otomatik girer; imzalamak için GİB'in SMS kodunu girersiniz. Birden fazla fatura tek kodla imzalanabilir.

= Müşteriden T.C. kimlik numarası ister mi? =

Hayır, ödeme sayfanıza alan eklemez. Siparişte bir fatura alanı eklentisinin kaydettiği geçerli bir numara varsa o kullanılır; yoksa nihai tüketici numarası (11111111111) yazılır.

= GİB şifrem nerede tutulur? =

AC Fatura hizmetinde, şifreli olarak. WordPress'te tutulmaz ve hiçbir ekranda gösterilmez.

= Müşteri verisi saklanır mı? =

Hayır. Sipariş bilgileri fatura kesilirken hizmete gönderilir ve saklanmaz; hizmet sipariş numarasını, fatura numarasını, ETTN'yi, tutarı, imza tarihini ve durumu tutar. Müşterinin adı, adresi, e-postası ve kimlik / vergi numarası tutulmaz.

= KankAI nedir, faturayı kendisi imzalar mı? =

KankAI, eklentinin içindeki fatura yardımcısıdır. Faturalarınızı sorabilir, "faturaları imzalat" diyerek imza kartı isteyebilirsiniz. Faturayı kendisi imzalamaz: SMS kodunu karttan siz istersiniz ve kodu karttaki alana kendiniz girersiniz. Kod KankAI'ye gitmez. Vergi, muhasebe ya da hukuk tavsiyesi vermez. Her pakette ücretsizdir (günde 30 mesaj) ve Ayarlar'dan kapatılabilir.

= Nasıl ödeme yaparım? =

Paketler sekmesinden bir paket seçin. **Kartla öde** derseniz PayTR güvenli ödeme sayfası yeni sekmede açılır; tek çekim ya da taksit seçebilirsiniz (taksitte bankanın vade farkı alıcıya aittir) ve paket ödeme onaylanınca hemen açılır. **Havale** ile öderseniz banka bilgileri ve size özel bir referans kodu gösterilir; "Ödemeyi yaptım"a bastığınızda GİB hesabınızın ilk bildirimiyse paket hemen geçici olarak açılır ve ödemeniz kontrol edilince kalıcı olur; diğer bildirimlerde kontrol edilince açılır (genellikle 1 iş günü).

= Paketim sürerken başka bir pakete geçersem ne olur? =

Aynı paketi alırsanız yeni süre, bitiş tarihinin sonuna eklenir. Daha büyük bir paket hemen başlar; önceki ödemenizin kullanmadığınız süresinin karşılığı yeni pakete gün olarak eklenir. Daha küçük bir paket, şimdiki paketiniz bitince kendiliğinden başlar; başladığı ay fatura sayacı o günden sıfırdan sayılır, sonraki aylarda her ayın başında sıfırlanır. Promosyon koduyla ücretsiz açılan sürenin yeni pakete aktarılacak bir karşılığı yoktur.

= Promosyon kodum var, nasıl kullanırım? =

Ücretli paketi olmayan sitede Paketler sekmesindeki "Promosyon kodunuz var mı?" kutusuna kodu yazıp "Kodu uygula"ya basın. Standart 1000 paketi 30 gün ücretsiz açılır. Kart ya da ödeme bilgisi istenmez, süre bitince ücret çekilmez; devam etmek isterseniz paketi kartla ya da havaleyle alırsınız. Her kod bir kez, her site tek kod kullanabilir.

== Screenshots ==

1. KankAI yapay zekâ fatura yardımcısı: "faturaları imzalat" deyin, imza kartı hazır; SMS kodu karttaki alana girilir
2. Fatura listesi: siparişler, fatura durumları ve toplu imza
3. Fatura önizlemesi: alıcı, satırlar, KDV ve internet satışı notu siparişten gelir
4. Ayarlar: GİB bağlantısı, fatura kuralları ve e-posta
5. Paketler ve ödeme

== Changelog ==

= 1.4.5 =
* GİB bağlantısı durduğunda uyarıda "Yeniden dene" düğmesi var: kayıtlı şifrenizle tek bir giriş denenir, başarılı olursa bağlantı hemen düzelir.
* GİB hesabınızda o sırada başka bir oturum açıksa (örneğin portalı tarayıcınızda açtıysanız) bağlantı artık "durdu" sayılmaz; işlem birkaç dakika sonra kendiliğinden yeniden denenir.
* Otomatik fatura e-postası gönderilemediyse sipariş sayfasında uyarı gösterilir; faturayı oradan elle gönderebilirsiniz.

= 1.4.4 =
* Kurumsal faturada önizlemedeki "Alıcı" satırı artık şirket unvanını gösterir (fatura zaten unvan ve vergi numarasıyla kesiliyordu).
* Yardım ve tanıtım metni düzeltildi: e-Arşiv fatura şirketlere de vergi numarası ve unvanla, şirket adına kesilir.
* Paketler: AC Pazaryerleri'nin faturalı paketi sürerken "AC Pazaryerleri paketinize dahil" yazar ve aynı paketi ayrıca satın almanız gerekmez.

= 1.4.3 =
* Telefon: sipariş sayfasındaki fatura görünümü ve e-posta önizlemesi ekrana sığar, "Yakınlaştır" faturayı gerçek boyutta gösterir; form alanları ve düğmeler büyüdü, kargo firmasının vergi numarası ve e-posta konusu tam görünür.
* KankAI: robot biraz yukarıda durur ve basılı tutup sürükleyerek istediğiniz yere taşınır; yeri tarayıcınızda hatırlanır. Yeni görünüm (siyah eldiven).

= 1.4.2 =
* Tutar farkı: fatura toplamı sipariş toplamından farklıysa uyarı gösterilir; tutar doğruysa onay kutusunu işaretleyip imzalayabilirsiniz. Eksi ücret satırları (puan, indirim) iskonto olarak yazılır.
* Toplu imza daha hızlı: müşteri e-postaları imzadan sonra arka planda, sipariş başına ayrı gönderilir; ulaşılamayan hizmet yeniden denenir.
* "Bu sitenin bağlantısını kaldır ve verileri sil" ve eklentiyi silmek, hizmetteki GİB şifresini ve ayarları da siler. Yeniden bağlanan sitede GİB hesabı, önceki bağlantı kanıtlanamazsa yeniden girilir.
* Paketler: paketiniz sürerken başka bir paket almanın ne yapacağı satın almadan önce yazılır. Büyük pakete geçince ödediğiniz sürenin kalanı gün olarak eklenir; küçük paket, şimdiki paketiniz bitince başlar.
* İmza: GİB listesinde görünmeyen bir taslaktan vazgeçmek için e-Arşiv Portal'da baktığınızı onaylamanız istenir; aynı siparişe ikinci fatura kesilmez.
* Güvenlik ve kullanım: işlemler yalnızca düğmeyle ve ayrı doğrulamayla çalışır, geri alınamaz işlemlerde onay sorulur; ekran okuyucu etiketleri eklendi; ekranlar hizmete tek istekle açılır.

= 1.4.1 =
* Yardım: arama kutusu ve tek açılır soru listesi; paketler ve aylık sınır, promosyon kodu, toplu imza, KankAI, sık karşılaşılan sorunlar ve "müşterim faturanın gelmediğini söylüyor" konuları eklendi.
* KankAI: yazı kutusu sohbet uzayınca da panelin altında kalır; soru cümlesi ("kesebilir miyim?") imza kartı açmaz.

= 1.4.0 =
* Paketler: **Kartla öde** (PayTR güvenli ödeme sayfası, tek çekim ya da taksit). Paket ödeme onaylanınca hemen açılır. Havale seçeneği aynen duruyor.
* İlk ekrandaki onay metni, servise giden bütün verileri sayar: sipariş tamamlanınca giden sipariş numarası, günlük paket kontrolü, KankAI, paket satın alma ve Yardım formu.
* Paket bitiş uyarısı yalnızca AC Fatura sayfasında görünür.

= 1.3.2 =
* Ödeme ve tamamlanma anında AC Fatura'ya giden bildirim artık WooCommerce'in arka plan işleriyle (Action Scheduler) gönderiliyor: müşterinin ödeme sayfası AC Fatura'yı beklemez.

= 1.3.1 =
* Paketler: promosyon kodu kutusu. AC Studio'nun verdiği kodla Standart 1000 paketi 30 gün ücretsiz açılır; süre bitince kendiliğinden ücret çekilmez.
* Paket süresi dolunca "Paketiniz doldu; ... tarihine kadar yenilemeniz gerekli" bilgisi.

= 1.3.0 =
* KankAI fatura yardımcısı: sağ alttaki robotla sohbet; aylık özet, imzaya hazır siparişler, faturası kesilmeyen siparişler ve tek siparişin durumu.
* "Faturaları imzalat" denince imza kartı: SMS kartta istenir, kod karttaki alana girilir. Kod KankAI'ye gitmez.
* Ayarlar'da KankAI'yi gösterme / kapatma seçeneği.

= 1.2.0 =
* Ayarlar'a "Fatura görünümü şablonu" bölümü: logo (ortam kütüphanesinden), 4 şablon, renk paleti, alt not, iade bölümü ve fatura notu seçenekleri.
* Sipariş sayfasında logolu, şablonlu "Fatura görünümü": yazdırma ve PDF olarak kaydetme.
* Paketler: ilk 10 firmaya özel kurucu teklifi (Standart 1000+, yıllık) ve "entegratör yok, kontör yok" satırı.

= 1.1.0 =
* Ekranlar Shopify uygulamasıyla aynı görünüme getirildi: hap sekmeler, renkli bölüm kartları, Polaris düğme, alan ve tablolar.
* Paketler sayfasında Shopify uygulamasındaki gibi paket kartları ve "Bu paketi seç" düğmesi.
* Havale ekranındaki paket açılış metni düzeltildi.

= 1.0.0 =
* İlk sürüm.
