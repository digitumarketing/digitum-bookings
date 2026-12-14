# Developer hooks

Every public action and filter of Digitum Bookings is listed here, with the release that added it.

## Filters

### `dgb_price_breakdown` (0.2.0)

Filters a price breakdown before it is shown or stored. Amounts are decimal strings.

```php
add_filter( 'dgb_price_breakdown', function ( array $breakdown, int $product_id, array $input ) {
	// $breakdown keys: currency, on_request, lines[], units, subtotal, discount, vat, vat_inclusive, vat_rate,
	// total, deposit_available, deposit_percent, deposit, pay_now, due_on_arrival, compare_at, has_quote_items, errors[], valid.
	return $breakdown;
}, 10, 3 );
```

Since 0.8.0 the breakdown also has `offer` (`id`, `label`, `discount`, or null), `offer_discount`, `hints` (offers the guest nearly qualifies for: `offer`, `label`, `units`, `guests` still missing) and `hint_texts` (the same as sentences). An offer is a `discount` line with the key `offer`; `discount` itself stays the coupon's.

### `dgb_available_sessions` (0.2.0)

Filters the sessions offered on a date. Each session has `id`, `name`, `type`, `start_time`, `end_time`, `pickup_window_start`, `pickup_window_end`, `status` (`open`, `past`, `too_far`, `closed`, `cutoff`) and `bookable`.

```php
add_filter( 'dgb_available_sessions', function ( array $sessions, int $product_id, string $date ) {
	return $sessions;
}, 10, 3 );
```

### `dgb_payment_methods` (0.3.0)

Filters the payment methods offered at checkout, built from the enabled gateways. Each method has `id`, `label`, `description`, `status` (the booking status it creates: `confirmed`, `awaiting_transfer` or `pending_payment`) and `online`. To add a new way to pay, use `dgb_gateways`.

```php
add_filter( 'dgb_payment_methods', function ( array $methods, \Digitum\Bookings\Settings\Settings $settings ) {
	unset( $methods['arrival'] ); // no pay on arrival on this site
	return $methods;
}, 10, 2 );
```

### `dgb_template_file` (0.3.0)

Filters the file used for a template (`front/booking-widget`, `front/confirmation`). Themes can also override a template by copying it to `your-theme/digitum-bookings/<name>.php`.

```php
add_filter( 'dgb_template_file', function ( string $file, string $name ) {
	return $file;
}, 10, 2 );
```

### `dgb_client_ip` (0.3.0)

Filters the visitor IP used for rate limiting. Behind Cloudflare or a proxy, return the real client IP.

```php
add_filter( 'dgb_client_ip', function ( string $ip ) {
	return isset( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ) : $ip;
} );
```

### `dgb_gateways` (0.4.0)

Filters the payment gateways. Return objects implementing `Digitum\Bookings\Gateways\GatewayInterface` (usually by extending `AbstractGateway`); implement `ReceivesWebhooks` too to get a webhook URL at `/wp-json/dgb/v1/webhooks/{id}`. A gateway's `pay_box()` returns `type` `stripe`, `paypal` or `redirect` (with `url`, for hosted payment pages).

```php
add_filter( 'dgb_gateways', function ( array $gateways, \Digitum\Bookings\Settings\Settings $settings ) {
	$gateways[] = new My_Gateway( $settings );
	return $gateways;
}, 10, 2 );
```

### `dgb_bank_details` (0.4.0)

Filters the bank details on the "booking received" page: `amount`, `account_name`, `bank_name`, `iban`, `account`, `swift`, `instructions`, `hold`, `whatsapp`.

```php
add_filter( 'dgb_bank_details', function ( array $bank, array $booking ) {
	$bank['instructions'] .= ' Transfers from abroad: add the bank charges.';
	return $bank;
}, 10, 2 );
```

### `dgb_stripe_payment_intent_args` (0.4.0)

Filters the parameters of a new Stripe PaymentIntent (amount, currency, metadata, description, receipt_email…).

```php
add_filter( 'dgb_stripe_payment_intent_args', function ( array $args, array $booking, array $due ) {
	$args['statement_descriptor_suffix'] = 'SAFARI';
	return $args;
}, 10, 3 );
```

### `dgb_proof_dir` (0.4.0)

Folder for bank transfer screenshots (default `wp-content/uploads/dgb-private`, protected by `.htaccess` and `web.config`). On nginx, return a path outside the web root.

```php
add_filter( 'dgb_proof_dir', fn() => '/home/site/private/dgb-proofs' );
```

### `dgb_rate_limit` (0.4.0)

Filters the per-IP limits of the public endpoints. Actions and defaults: `quote` 300 per minute (see `dgb_quote_rate_limit`), `create` 10 per hour, `pay` 30 and `proof` 10 per 10 minutes.

```php
add_filter( 'dgb_rate_limit', function ( int $limit, string $action, int $window ) {
	return 'create' === $action ? 30 : $limit; // e.g. a hotel desk booking for many guests
}, 10, 3 );
```

### `dgb_quote_rate_limit` (0.9.8)

Price requests one visitor (IP address) may make per minute; default 300. Prices are read-only and the booking card asks for one on every change, so this is far above the booking limit. `dgb_rate_limit` still runs after it.

```php
add_filter( 'dgb_quote_rate_limit', fn() => 600 ); // many guests behind one hotel or office address
```

### `dgb_stripe_api_base`, `dgb_paypal_api_base` (0.4.0)

Base URLs of the Stripe and PayPal APIs. Only for tests and proxies.

### `dgb_email_template` (0.5.0)

Filters an email just before it is sent: `subject`, `html` (the full document) and `text`.

```php
add_filter( 'dgb_email_template', function ( array $email, string $event, string $audience, ?array $booking ) {
	if ( 'booking_confirmed' === $event && 'guest' === $audience ) {
		$email['subject'] = '✅ ' . $email['subject'];
	}
	return $email;
}, 10, 4 );
```

Events: `booking_confirmed`, `transfer_received`, `proof_uploaded`, `hold_expired`, `quote_requested`, `quote_sent`, `payment_received`, `booking_changed`, `reminder`, `booking_cancelled`, `refund_issued`, `daily_summary`. Audiences: `guest`, `admin`. The layout can also be overridden from the theme at `digitum-bookings/emails/layout.php`.

### `dgb_email_recipients` (0.5.0)

Filters who receives an email.

```php
add_filter( 'dgb_email_recipients', function ( array $to, string $event, string $audience, ?array $booking ) {
	if ( 'admin' === $audience && 'proof_uploaded' === $event ) {
		$to[] = 'accounts@example.com';
	}
	return $to;
}, 10, 4 );
```

### `dgb_send_sms` (0.5.0)

Called for every guest email with the guest's phone. The plugin sends no SMS itself; return `true` when you sent one (it is logged on the booking).

```php
add_filter( 'dgb_send_sms', function ( bool $sent, string $phone, string $message, string $event, array $booking ) {
	if ( in_array( $event, array( 'booking_confirmed', 'reminder' ), true ) ) {
		return my_sms_gateway_send( $phone, $message ); // your code
	}
	return $sent;
}, 10, 5 );
```

### `dgb_schema_product` (0.6.0)

Filters a tour's structured data node (`Product` or `TouristTrip`) before it is printed or merged into Rank Math or Yoast.

```php
add_filter( 'dgb_schema_product', function ( array $node, int $post_id ) {
	$node['sku'] = 'TOUR-' . $post_id;
	return $node;
}, 10, 2 );
```

### `dgb_schema_rating` (0.6.0, changed in 0.8.0)

A tour's rating. Return `null` or an array: `value` (average), `count`, optional `best` (5) and `worst` (1), and optional `reviews` (each: `author`, `rating`, `body`, `date` as Y-m-d). Nothing is output when the result is empty or has no count.

Since 0.8.0 it only runs when Settings › Schema & SEO › **Rating source** is not None: with **Custom** this filter is the source (it receives `null`); with a connected source such as Site Reviews it receives that source's rating and may adjust it. Sites that used this filter with 0.6 or 0.7 choose **Custom**.

```php
add_filter( 'dgb_schema_rating', function ( $rating, int $post_id ) {
	$data = my_reviews_for( $post_id ); // From your review platform.
	return $data ? array( 'value' => $data['average'], 'count' => $data['total'] ) : null;
}, 10, 2 );
```

### `dgb_llms_txt_lines` (0.6.0)

Filters the lines (Markdown) of `/llms.txt`. The file is cached for an hour; call `\Digitum\Bookings\Services\LlmsTxt::flush()` after changing what the filter adds.

```php
add_filter( 'dgb_llms_txt_lines', function ( array $lines ) {
	$lines[] = '';
	$lines[] = '## Opening hours';
	$lines[] = '- Every day 7:00 to 22:00';
	return $lines;
} );
```

### `dgb_offer_applies` (0.8.0)

Whether an automatic offer applies to a booking item, after its own conditions passed. Context: `product_id`, `mode`, `units`, `guests`, `variant_id`, `session_id`, `date` (tour date), `booked_on`, `subtotal` (minor units), `decimals`.

```php
add_filter( 'dgb_offer_applies', function ( bool $applies, \Digitum\Bookings\Domain\Offer $offer, array $context ) {
	return $applies && $context['guests'] <= 10; // Not for large groups.
}, 10, 3 );
```

### `dgb_offer_effect` (0.8.0)

The saving an offer gives, in minor units (cents). Capped at the subtotal afterwards.

```php
add_filter( 'dgb_offer_effect', fn( int $saving, $offer, array $context ) => min( $saving, 10000 ), 10, 3 ); // At most 100.00.
```

### `dgb_rating_sources` (0.8.0)

Review plugins a site can pick as its rating source. Each item implements `Digitum\Bookings\Services\Ratings\RatingSourceInterface`: `id()` (stored setting value), `label()`, `available()` (its plugin is active; unavailable sources are not offered and give nothing) and `rating( $post_id, $site_fallback )` (from real reviews only; `null` when there are none). The built-in source is Site Reviews (`site_reviews`).

```php
add_filter( 'dgb_rating_sources', function ( array $sources ) {
	$sources[] = new My_Reviews_Source(); // implements RatingSourceInterface
	return $sources;
} );
```

### `dgb_sticky_bar_enabled` (0.8.0)

Whether the mobile sticky bar shows on a tour page (after Settings › General › Mobile sticky bar). Also decides the `dgb-has-sticky-bar` body class.

```php
add_filter( 'dgb_sticky_bar_enabled', fn( bool $on, int $post_id ) => $on && 'corporate-events' !== get_post_field( 'post_name', $post_id ), 10, 2 );
```

### `dgb_title_tag` (0.9.9)

HTML tag of a booking widget's title. Titles are interface labels, so the default is `p`; return a heading tag only where the title should be part of the page outline. `$context` is `widget` (the booking form: inline, modal or hidden) or `card` (the booking card); `$view` is the template data. Allowed: `p`, `div`, `span`, `h2`–`h6`; anything else becomes `p`. The Elementor control “Title HTML tag” and the shortcode attribute `title_tag` set the value the filter receives.

```php
add_filter( 'dgb_title_tag', fn( string $tag, string $context ) => 'card' === $context ? 'h3' : $tag, 10, 2 );
```

Template overrides get it as `$view['title_tag']`; keep the title's `id`, which labels the section and the modal.

### `dgb_card_whatsapp_text` (0.9.0)

The WhatsApp message of the booking card's “Ask on WhatsApp” button. `{tour}` becomes the tour name and `{details}` the guest's choices (date, option, quantity or guests, pickup).

```php
add_filter( 'dgb_card_whatsapp_text', fn( string $text, int $post_id ) => 'Hi, can I book {tour}? {details}', 10, 2 );
```

### `dgb_gallery_images` (0.9.0)

Images of the tour gallery (`[dgb_gallery]`, block, Elementor widget): a list of `id`, `caption`, `alt`, at most five by default (Tour gallery box, else the featured image).

```php
add_filter( 'dgb_gallery_images', fn( array $images, int $post_id ) => array_slice( $images, 0, 3 ), 10, 2 );
```

### `dgb_demo_packs` (0.8.0)

Demo packs offered on Digitum Bookings › Tools: pack id => path of a JSON file (or the decoded pack as an array). The plugin's own packs come from `demo/*.json`. The format is in [DEMO-PACKS.md](DEMO-PACKS.md); invalid packs are listed with the reason and cannot be imported.

```php
add_filter( 'dgb_demo_packs', function ( array $packs ) {
	$packs['my-agency-sample'] = __DIR__ . '/demo/my-agency-sample.json';
	return $packs;
} );
```

### `dgb_update_repository` (0.7.0)

The GitHub repository (owner/name) updates come from. Default `digitumarketing/digitum-bookings`. The latest release must carry a `digitum-bookings.zip` asset; its `readme.txt` (at the release tag) gives "Tested up to", "Requires PHP" and the changelog shown in "View details".

```php
add_filter( 'dgb_update_repository', fn() => 'my-agency/digitum-bookings-fork' );
```

## Opening the booking form from your own code (0.9.0)

With Settings › General › Booking form display set to “Modal on all devices” (the default), these open the booking form of the tour being viewed, with no code: a link to `#book` or `#dgb-book`, any element with the class `dgb-open`, an element with `data-dgb-open="123"` (tour 123's form, when it is on the page), and `?book=1` in the address. The form is printed once per page (in the footer when no booking widget is in the content).

From JavaScript, after the `dgb:ready` event on `document`:

```js
// Open tour 123's form with values; it starts on step 2 when date, session, option and guests are complete.
window.dgbBooking.open( 123, { variant_id: 7, date: '2026-11-06', units: 2, adults: 4, children: 0, pickup: true, zone_id: 3 }, buttonThatOpenedIt );
```

`open()` returns `false` when that tour's form is not on the page (link to the tour with `?book=1` instead).

## Actions

### `dgb_booking_created` (0.3.0)

Fires after a booking or quote request was created from the booking widget.

```php
add_action( 'dgb_booking_created', function ( int $booking_id, array $booking ) {
	// $booking is the dgb_bookings row: reference, status, customer fields, totals, attribution.
}, 10, 2 );
```

### `dgb_payment_completed` (0.4.0)

Fires after a payment was recorded: online (Stripe, PayPal) or by staff (Mark as paid, manual payment). Fires once per gateway transaction, however often the gateway repeats its webhook.

```php
add_action( 'dgb_payment_completed', function ( int $booking_id, array $payment ) {
	// $payment: gateway, intent_id, transaction_id, amount, currency, type (full, deposit, balance, manual), status.
}, 10, 2 );
```

### `dgb_payment_failed` (0.4.0)

Fires once per declined attempt reported by a gateway (the booking stays held).

```php
add_action( 'dgb_payment_failed', function ( int $booking_id, array $attempt ) {
	// $attempt['note'] holds the reason, e.g. "Your card was declined."
}, 10, 2 );
```

### `dgb_payment_refunded` (0.4.0)

Fires after a refund was recorded (sent through the gateway, recorded by staff, or reported by a webhook).

```php
add_action( 'dgb_payment_refunded', function ( int $booking_id, array $refund ) {
	// $refund['parent_id'] is the refunded payment.
}, 10, 2 );
```

### `dgb_payment_proof_uploaded` (0.4.0)

Fires after a guest uploaded a bank transfer screenshot. `file_path` is relative to the private folder (`dgb_proof_dir`).

```php
add_action( 'dgb_payment_proof_uploaded', function ( int $booking_id, array $proof ) {}, 10, 2 );
```

### `dgb_booking_changed` (0.5.0)

Fires after staff moved a booking to another date or session.

```php
add_action( 'dgb_booking_changed', function ( int $booking_id, string $changes ) {}, 10, 2 );
```

### `dgb_quote_sent` (0.5.0)

Fires after staff sent a price for a quote request (the guest gets the payment link).

```php
add_action( 'dgb_quote_sent', function ( int $booking_id, string $note ) {}, 10, 2 );
```

### `dgb_offer_applied` (0.8.0)

Fires when a booking is saved with an automatic offer: offer id, booking id, saving (decimal string in the booking currency).

```php
add_action( 'dgb_offer_applied', function ( int $offer_id, int $booking_id, string $discount ) {
	error_log( "Offer {$offer_id} saved {$discount} on booking {$booking_id}" );
}, 10, 3 );
```

### `dgb_booking_before_delete`, `dgb_booking_deleted` (0.9.10)

Fire when an administrator deletes a booking for good (booking page, bookings list, bulk action or REST `?force=true`). `before_delete` runs while the rows still exist; `deleted` runs after the booking, its items, payments, payment screenshots, email log and timeline are gone. Both get the booking id, the booking row and the staff user id.

```php
add_action( 'dgb_booking_deleted', function ( int $booking_id, array $booking, int $user_id ) {
	// e.g. remove the booking from an external CRM.
}, 10, 3 );
```

### `dgb_booking_erased` (0.5.0)

Fires after a booking's guest data was erased.

```php
add_action( 'dgb_booking_erased', function ( int $booking_id ) {} );
```

### Scheduled actions (0.5.0)

Run by Action Scheduler in the group `digitum-bookings`: `dgb_send_reminder` (argument: booking id), `dgb_daily_summary`, `dgb_deliver_webhook`, `dgb_expire_holds`. See them under Tools › Scheduled Actions.

### `dgb_booking_status_changed` (0.2.0)

Fires after a booking changed status.

```php
add_action( 'dgb_booking_status_changed', function ( int $booking_id, string $from, string $to, string $reason ) {
	// $reason examples: hold_expired.
}, 10, 4 );
```

### `dgb_expire_holds` (0.2.0)

The scheduled job that releases unpaid bookings (every five minutes). Run it by hand with `do_action( 'dgb_expire_holds' )`.

## Outgoing webhooks (0.5.0)

Set a URL and a signing secret in Settings › Emails. Events: `booking.created`, `booking.status_changed`, `booking.changed`, `payment.completed`, `payment.refunded`. Each is a `POST` with a JSON body:

```json
{
  "event": "booking.status_changed",
  "sent_at": "2026-10-21T16:15:25+00:00",
  "data": { "from": "pending_payment", "to": "confirmed", "reason": "payment_received" },
  "booking": { "id": 12, "reference": "DGB-261021-AB12", "status": "confirmed", "total": 899, "discount": 0, "coupon": "", "offer": null, "customer": { "name": "…", "email": "…", "phone": "…" }, "tour": { "name": "…", "date": "2026-10-24", "session": "Evening" }, "pickup": { "zone": "North Zone", "hotel": "…", "window": "2:15 pm – 2:45 pm" }, "attribution": { "source": "ads", "gclid": "…" }, "booking_link": "…", "admin_link": "…" }
}
```

Since 0.9.5 the booking's guests are counted as persons: `booking.tour` (and each manifest row of `admin/manifest`) carries `persons` next to `adults` (the same number; `adults` stays for existing integrations). Infants are always 0 on new bookings. Form and REST input keep the field name `adults`; `infants` is accepted and ignored.

Headers: `X-DGB-Event`, `X-DGB-Delivery` (unique id), `X-DGB-Timestamp`, `X-DGB-Signature: sha256=<hex>`. Verify:

```php
$expected = 'sha256=' . hash_hmac( 'sha256', $_SERVER['HTTP_X_DGB_TIMESTAMP'] . '.' . file_get_contents( 'php://input' ), $secret );
$valid    = hash_equals( $expected, $_SERVER['HTTP_X_DGB_SIGNATURE'] ) && abs( time() - (int) $_SERVER['HTTP_X_DGB_TIMESTAMP'] ) < 300;
```

Answer with a 2xx status. Failed deliveries are retried after 1 minute, 10 minutes and 1 hour; every attempt is in the booking's email log.

## Staff REST API (0.5.0, extended in 0.6.0)

Namespace `dgb/v1`. Logged-in staff send the REST nonce (`X-WP-Nonce`); external tools (Zapier, Make, a phone app) use an application password from Users › Profile with HTTP Basic auth over HTTPS.

| Route | Method | Who | |
|---|---|---|---|
| `admin/bookings?status=&product=&date_from=&date_to=&source=&payment_method=&search=&orderby=&order=&page=&per_page=` | GET | managers | bookings (webhook shape); `X-WP-Total` and `X-WP-TotalPages` headers |
| `admin/bookings` | POST `product` + the public booking fields (`variant_id`, `date`, `session_id`, `adults` (persons), `children`, `units`, `pickup`, `zone_id`, `hotel`, `room`, `addons`, `payment_method`, `name`, `email`, `phone_code`, `phone`, …) | managers | booking or enquiry taken by staff (source `admin`, no terms checkbox); returns `booking_page` and `payment_link`; 201 |
| `admin/bookings/{id}` | GET | managers | one booking |
| `admin/bookings/{id}` | PATCH `customer` {`name`, `email`, `phone`, `nationality`}, `special_requests`, `vehicle`, `note`, `date` + `session`, `action` | managers | change a booking |
| `admin/bookings/{id}` | DELETE | managers | cancels the booking (use the privacy eraser for guest data) |
| `admin/bookings/{id}?force=true` | DELETE | administrators (`dgb_delete_bookings`) | deletes the booking for good with its items, payments, screenshots, email log and timeline; returns `deleted`, `id`, `reference` (0.9.10) |
| `admin/bookings/{id}/checkin` | POST `arrived` (true / false) | guides and managers | arrived or no-show |
| `admin/bookings/{id}/reschedule` | POST `date`, `session` | managers | move a booking (the guest is emailed) |
| `admin/bookings/{id}/status` | POST `action` | guides: `check_in`, `no_show`, `undo`; managers: also `confirm`, `cancel` | |
| `admin/calendar?from=&to=&product=` | GET | managers | sessions and bookings per day |
| `admin/closures` | POST `product`, `date`, `session`, `closed` | managers | close or open a date or session |
| `admin/manifest?date=&product=&session=` | GET | guides and managers | |

Public routes (no login): `products` (paged, `page`, `per_page`), `products/{id}`, `availability?product=&month=`, `availability/sessions?product=&date=`, `quote`, `bookings`, `enquiries` (these three need the `X-DGB-Nonce` the widget prints, and are rate limited), `bookings/{reference}/proof` (payment screenshot, authorised by the booking's private key).

Errors use WordPress's REST format: `{ "code": "dgb_invalid", "message": "…", "data": { "status": 400, "fields": { "email": "…" } } }`. A status change that is not possible (for example cancelling a checked-in booking) answers 409.

## Options and meta (for reference)

| Name | Type | Contents |
|---|---|---|
| `dgb_settings` | option | All settings, grouped by tab: `general`, `currency`, `payments`, `emails`, `analytics`, `seo`, `privacy`, `branding`, `updates` |
| `dgb_emails` | option | Email templates edited on the Emails screen |
| `dgb_db_version` | option | Schema version applied by the migrations runner (1.6.0 in this release) |
| `dgb_version` | option | Plugin version that last ran its upgrade routine |
| `dgb_traveler_import_log` | option | Result of the last Traveler import |
| `dgb_demo_active` | option | The demo pack imported now: id, name, imported_at, user |
| `dgb_demo_backup` | option | Settings the active demo pack changed: tab => key => before, after |
| `dgb_demo_report` | option | Result of the last demo pack import |
| `dgb_demo_notice` | user meta | Id of the demo pack whose reminder this user dismissed |
| `dgb_update_release` | site transient | Latest GitHub release (6 hours) |
| `_dgb_demo` | post meta | Id of the demo pack that created the tour (`1` on tours set up by the 0.7 demo import: never removed by Remove demo data) |
| `_dgb_demo_hash` | post meta | Fingerprint of a demo tour at import, to tell whether it was edited |
| `demo_pack` | column | Id of the demo pack that created the row, in `dgb_variants`, `dgb_sessions`, `dgb_addons`, `dgb_zones`, `dgb_locations`, `dgb_coupons` and `dgb_offers` |
| `_dgb_*` | post meta | Booking settings of a tour (see `src/Domain/Product.php`); `_dgb_gallery` holds image IDs |
| `_dgb_imported_from` | post meta | `traveler` on tours brought in by the importer |
| `{prefix}dgb_*` | tables | See `src/Database/Schema.php` |
