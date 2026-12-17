=== AC Fatura – Yapay Zekâ Destekli e-Arşiv Fatura for WooCommerce ===
Contributors: alpercengiz
Tags: e-arsiv, e-fatura, fatura, gib, yapay zeka
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.4.6
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

For sellers in Türkiye: AI-assisted e-Arşiv invoices for WooCommerce from your own GİB account, signed with GİB's SMS code. No credits.

== Description ==

**Write to KankAI™ at the bottom right and it lines up the invoices ready to sign; you only enter the SMS code.** KankAI is the AI assistant of AC Fatura, the WooCommerce invoice plugin: when you say "faturaları imzalat" (sign the invoices) it prepares the signing card, and it shows your monthly summary and the orders without an invoice. It does not sign the invoice itself; the code stays with you.

**Invoice a WooCommerce order in seconds: the buyer, items, shipping and VAT come from the order, you approve with the SMS code GİB sends, and your customer receives the PDF by e-mail. Every feature on every plan.**

AC Fatura issues the e-Arşiv invoices of your WooCommerce orders from your own account on the GİB e-Arşiv Portal of Türkiye's Revenue Administration, in your name. No private integrator sits in between and you do not buy credits ("kontör"). The invoice is created at GİB and also appears in your portal.

= How does it work? =

1. You enter your GİB e-Arşiv Portal user code and password once.
2. When an order is completed (or, if you prefer, paid), its invoice joins the signing queue. The buyer, items, shipping and VAT are filled in from the order.
3. You preview the invoice and sign it with the SMS code GİB sends to your phone. Several invoices can be signed together with one code.
4. The invoice issued by GİB goes to your customer by e-mail, with the PDF attached.

= Features =

* No integrator contract and no credits; you use your own GİB account
* Invoice preview; a warning if the amount does not match the order
* Bulk signing with a single SMS code (up to 20 invoices at a time)
* Invoice e-mail to the customer with the PDF attached; your logo, colour, design and text
* Cancellation request; download GİB's official invoice file (ZIP) and its PDF
* Internet sale details (payment method, shipping company and its tax number, shipping date) are written in the invoice note
* VAT rate per product line; Central Bank of the Republic of Türkiye exchange rate for foreign-currency orders
* Invoice status column in the WooCommerce order list
* KankAI invoice assistant: say "faturaları imzalat" (sign the invoices) and it lines up the invoices ready to sign on a card; you enter the SMS code in the field on the card yourself. Monthly summary, orders without an invoice and the status of a single order. Free on every plan, can be turned off in Settings.
* Compatible with WooCommerce High-Performance Order Storage (HPOS)

= Who is it for? =

For sellers who use the GİB e-Arşiv Portal. Invoices are issued as e-Arşiv: to individual customers and to companies (in the company's name, with its tax number and title).

Because every signature needs GİB's SMS code, invoices are not issued fully automatically. Tax decisions such as 0% VAT or "no invoice needed" are the seller's.

= Prices =

The plugin is free and every feature is on every plan. The AC Fatura service's plans differ only in the number of invoices a month (prices include VAT):

* Free: up to 10 invoices a month
* Standart 100: up to 100 invoices a month, 399 TRY a month
* Standart 1000: up to 1,000 invoices a month, 599 TRY a month
* Standart 1000+: up to 2,000 invoices a month, 999 TRY a month

There is no fee per invoice.

= For sellers in Türkiye =

AC Fatura is made for sellers in Türkiye who issue e-Arşiv invoices under Turkish tax rules. It works with the GİB e-Arşiv Portal of the Turkish Revenue Administration (Gelir İdaresi Başkanlığı), so you need a GİB e-Arşiv Portal account. On a site set to Turkish the plugin's screens are in Turkish. It does not issue e-Fatura.

== External services ==

This plugin uses the **AC Fatura service** (an external API at `https://api.faturaservisi.com`) to issue e-Arşiv invoices at GİB. The service is provided by the plugin's author Alper Cengiz (AC Studio, Berlin, Germany); its servers are in the European Union. The plugin does not work without the service. Installing the plugin sends no data by itself: data is sent only after an administrator ticks the consent box on the plugin's first screen and presses "Agree and connect".

What is sent to the service, and when:

* **When the site is connected:** your site address and the administrator e-mail address. To verify that the request really comes from your site, the service reads the `ac-fatura/v1/verify` route of your site's REST API once.
* **When the GİB account is connected:** your GİB e-Arşiv Portal user code and password. The service stores them encrypted so that it can issue invoices at GİB in your name; they are not kept in the WordPress database. "Disconnect" in Settings deletes the password from the service.
* **When the plugin's screens are opened and once a day:** the site's connection, plan and invoice statuses are requested; only the ID of the orders shown in the list is sent. No order details are sent.
* **When an invoice is previewed, issued or e-mailed:** that order's number and date, the buyer's name, address, phone and e-mail address, the TR identity / tax number if any, the product lines, amounts, payment and shipping details. The service passes them on to GİB and does not store them; it keeps the order number, invoice number, ETTN, amount, signing date, status and the code of the signing GİB account.
* **When an order is completed or payment is received:** only the order number (to put it in the signing queue).
* **When a plan is bought:** the details for the invoice we issue to you (name/title, tax number, address, e-mail; for a card payment, phone).
* **When the help form is sent:** your message and reply address.
* **When the site is disconnected or the plugin is deleted:** the service is asked to delete the data. The GİB user code and password, company details, settings, templates, signing queue, KankAI counters and unpaid plan requests are deleted. So that the same order is not invoiced twice after reconnecting, the number, invoice number, ETTN, amount and status of orders that were invoiced or marked "not needed" are kept, and the record of paid plans is kept for the invoice we issued. No customer data is kept. If the service cannot be reached while the plugin is being deleted, the request is not sent; so disconnect in Settings first.
* **When a message is written to KankAI:** your message, the last few messages and the number, date, status and amount of your last 30 orders. The buyer's name, address, e-mail, phone and identity / tax number are not sent. The SMS code is never sent to KankAI; it goes only to the signing step. The chat is not stored. KankAI can be turned off in Settings.

To issue the invoice the service connects with your account to the **GİB e-Arşiv Portal** (earsivportal.efatura.gov.tr; Revenue Administration of the Republic of Türkiye) and sends the invoice e-mail through **Resend** (resend.com). For foreign-currency orders the exchange rate is read from the **Central Bank of the Republic of Türkiye** (tcmb.gov.tr). KankAI's replies are generated with **Google Cloud Vertex AI** (Gemini, European Union endpoint; cloud.google.com/vertex-ai); Google does not use this data to train models. If a plan is bought by card, payment is made on the service's payment page in the secure payment form of **PayTR** (paytr.com; PayTR Ödeme ve Elektronik Para Kuruluşu A.Ş.); card details reach neither the plugin nor the service. PayTR receives the plan name, the amount, the name, address, e-mail and phone from your billing details, and the IP address the payment is made from.


* Service: [Terms of use](https://alpercengiz.com/acfatura/terms/) · [Privacy policy](https://alpercengiz.com/acfatura/privacy/) · [Data processing agreement](https://alpercengiz.com/acfatura/dpa/)
* GİB: [e-Arşiv Portal](https://earsivportal.efatura.gov.tr/) · [gib.gov.tr](https://www.gib.gov.tr/)
* Resend: [Terms](https://resend.com/legal/terms-of-service) · [Privacy](https://resend.com/legal/privacy-policy)
* Google Cloud Vertex AI: [Terms](https://cloud.google.com/terms) · [Privacy](https://cloud.google.com/terms/cloud-privacy-notice)
* PayTR: [Privacy](https://www.paytr.com/gizlilik-politikasi) · [KVKK](https://www.paytr.com/kisisel-verilerin-korunmasi)

== Installation ==

1. Install and activate the plugin (WooCommerce is required).
2. Open WooCommerce → AC Fatura, approve the data transfer and press "Agree and connect".
3. In the Settings tab, enter your GİB user code and password, verify the signing phone and add your shipping company.
4. Invoice your orders from the Invoices tab.

Your site must be reachable from the internet and its REST API must not be turned off.

== Frequently Asked Questions ==

= Does it issue e-Fatura? =

No. It issues only e-Arşiv invoices, through the GİB e-Arşiv Portal.

= Are credits or an integrator contract needed? =

No. Invoices are issued from your own GİB e-Arşiv Portal account.

= Are invoices issued automatically? =

The order joins the signing queue automatically; to sign, you enter GİB's SMS code. Several invoices can be signed with one code.

= Does it ask the customer for a TR identity number? =

No, it adds no field to your checkout page. If the order has a valid number saved by an invoice-fields plugin, that number is used; otherwise the final-consumer number (11111111111) is used.

= Where is my GİB password kept? =

On the AC Fatura service, encrypted. It is not kept in WordPress and is never shown on any screen.

= Is customer data stored? =

No. Order details are sent to the service when an invoice is issued and are not stored; the service keeps the order number, invoice number, ETTN, amount, signing date and status. The customer's name, address, e-mail and identity / tax number are not kept.

= What is KankAI, and does it sign invoices itself? =

KankAI is the invoice assistant inside the plugin. You can ask about your invoices, and ask for a signing card by saying "faturaları imzalat" (sign the invoices). It does not sign the invoice itself: you request the SMS code from the card and enter the code in the field on the card yourself. The code never goes to KankAI. It gives no tax, accounting or legal advice. It is free on every plan (30 messages a day) and can be turned off in Settings.

= How do I pay? =

Choose a plan in the Plans tab. With **Pay by card** the PayTR secure payment page opens in a new tab; you can choose a single payment or instalments (for instalments, the bank's instalment charge is paid by the buyer), and the plan opens as soon as the payment is approved. If you pay by **bank transfer**, the bank details and a reference code just for you are shown; when you press "I have paid", the plan opens temporarily at once if it is your GİB account's first notice, and becomes permanent once your payment is checked; on later notices it opens once checked (usually 1 business day).

= What happens if I switch to another plan while mine is running? =

If you buy the same plan, the new period is added to the end of your current one. A bigger plan starts at once; the unused part of your previous payment is added to the new plan as days. A smaller plan starts by itself when your current plan ends; in the month it starts, the invoice counter counts from zero from that day, and in later months it resets at the start of each month. A period opened free with a promo code has no value to carry over to a new plan.

= I have a promo code; how do I use it? =

On a site with no paid plan, type the code in the "Have a promo code?" box in the Plans tab and press "Apply code". The Standart 1000 plan opens free for 30 days. No card or payment details are asked for and nothing is charged when the period ends; if you want to continue, you buy the plan by card or bank transfer. Each code can be used once, and each site can use one code.

== Screenshots ==

1. KankAI, the AI invoice assistant: say "faturaları imzalat" (sign the invoices) and the signing card is ready; the SMS code is entered in the field on the card
2. Invoice list: orders, invoice statuses and bulk signing
3. Invoice preview: buyer, lines, VAT and the internet sale note come from the order
4. Settings: GİB connection, invoice rules and e-mail
5. Plans and payment

== Changelog ==

= 1.4.6 =
* Ready for translation on WordPress.org: the plugin's texts are now written in English as source texts, and the Turkish translation is included in the plugin. Sites set to Turkish see the same Turkish screens as before.
* The readme and the plugin description now say that the plugin is for sellers in Türkiye.

= 1.4.5 =
* When the GİB connection stops, the warning has a "Retry" button: a single login is tried with your saved password, and if it works the connection is fixed at once.
* If another session is open on your GİB account at that moment (for example, you opened the portal in your browser), the connection is no longer treated as "stopped"; the action is retried by itself a few minutes later.
* If the automatic invoice e-mail could not be sent, the order page shows a warning; you can send the invoice by hand from there.

= 1.4.4 =
* For a company invoice, the "Buyer" line in the preview now shows the company title (the invoice was already issued with the title and tax number).
* Help and description text corrected: e-Arşiv invoices are also issued to companies, in the company's name, with the tax number and title.
* Plans: while AC Pazaryerleri's plan with invoicing runs, "Included in your AC Pazaryerleri plan" is shown and you do not need to buy the same plan separately.

= 1.4.3 =
* Phone: the invoice look on the order page and the e-mail preview fit the screen, and "Zoom in" shows the invoice at real size; form fields and buttons are bigger, and the shipping company's tax number and the e-mail subject are shown in full.
* KankAI: the robot sits a little higher and can be moved anywhere by pressing and dragging; its place is remembered in your browser. New look (black gloves).

= 1.4.2 =
* Amount difference: if the invoice total differs from the order total, a warning is shown; if the amount is right, tick the confirmation box and sign. Negative fee lines (points, discounts) are written as discounts.
* Faster bulk signing: customer e-mails are sent in the background after signing, one per order; an unreachable service is retried.
* "Disconnect this site and delete its data" and deleting the plugin also delete the GİB password and settings on the service. On a reconnected site, the GİB account is entered again if the earlier connection cannot be proven.
* Plans: what buying another plan while yours is running will do is shown before you buy. Moving to a bigger plan adds the rest of your paid period as days; a smaller plan starts when your current plan ends.
* Signing: to cancel a draft that does not appear in GİB's list, you are asked to confirm that you have checked the e-Arşiv Portal; the same order is not invoiced twice.
* Security and usability: actions run only from a button and with a separate check, and irreversible actions ask for confirmation; screen-reader labels added; the screens open with a single request to the service.

= 1.4.1 =
* Help: search box and a single expandable question list; topics added on plans and the monthly limit, promo codes, bulk signing, KankAI, common problems and "my customer says the invoice did not arrive".
* KankAI: the text box stays at the bottom of the panel even when the chat gets long; a question ("can I issue it?") no longer opens a signing card.

= 1.4.0 =
* Plans: **Pay by card** (PayTR secure payment page, single payment or instalments). The plan opens as soon as the payment is approved. Bank transfer is still available.
* The consent text on the first screen lists all data sent to the service: the order number sent when an order is completed, the daily plan check, KankAI, buying a plan and the Help form.
* The plan expiry warning appears only on the AC Fatura page.

= 1.3.2 =
* The notice sent to AC Fatura when an order is paid or completed now goes through WooCommerce's background jobs (Action Scheduler): the customer's checkout page does not wait for AC Fatura.

= 1.3.1 =
* Plans: promo code box. A code from AC Studio opens the Standart 1000 plan free for 30 days; nothing is charged automatically when the period ends.
* When the plan expires, the notice "Your plan has expired; you need to renew it by ..." is shown.

= 1.3.0 =
* KankAI invoice assistant: chat with the robot at the bottom right; monthly summary, orders ready to sign, orders without an invoice and the status of a single order.
* Saying "faturaları imzalat" (sign the invoices) opens a signing card: the SMS is requested on the card and the code is entered in the field on the card. The code never goes to KankAI.
* Option in Settings to show or turn off KankAI.

= 1.2.0 =
* "Invoice look template" section in Settings: logo (from the media library), 4 templates, colour palette, footer note, return section and invoice note options.
* "Invoice look" with your logo and template on the order page: print or save as PDF.
* Plans: founder offer for the first 10 companies (Standart 1000+, yearly) and a "no integrator, no credits" line.

= 1.1.0 =
* The screens now look the same as the Shopify app: pill tabs, coloured section cards, Polaris buttons, fields and tables.
* Plan cards and a "Choose this plan" button on the Plans page, as in the Shopify app.
* The plan opening text on the bank transfer screen corrected.

= 1.0.0 =
* First release.
