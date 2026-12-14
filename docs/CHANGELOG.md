# Changelog

## 1.0.1 (delete bookings)

The same code was first released as 0.9.10; it is renumbered 1.0.1.

- **Delete a booking permanently** (administrators only). Use it for test bookings and mistakes; it is available in three places:
  - **Delete permanently** at the bottom of the booking page;
  - a **Delete permanently** link under the reference in the bookings list;
  - the bulk action **Delete permanently**.
  Each asks for confirmation first.
- **What deleting removes:** the booking, its trip, payments, payment screenshots (also the files), email log and timeline, and its scheduled reminder. Nobody is emailed, and reports no longer count the booking. A coupon use it took is not given back.
- **Who can delete:** booking managers keep Cancel and Erase guest data but cannot delete. The new capability `dgb_delete_bookings` is given to administrators (roles version 2).
- REST: `DELETE admin/bookings/{id}?force=true` deletes for good (administrators); without `force` it still cancels.
- New actions `dgb_booking_before_delete` and `dgb_booking_deleted`.

## 0.9.9 (widget titles are not page headings)

- **Widget titles are no longer H2 headings by default**: the booking card's title (“Book this tour”) and the booking form's title (“Book this tour”, or “Request a quote” on enquiry tours, in the inline form, the modal and the hidden modal) are printed as `<p>` with the same class and id. A tour page no longer gets the same H2 two or three times, so the heading outline, SEO audits and screen reader heading lists stay clean. The section and the modal are still labelled by the title (`aria-labelledby`), and opening the modal still moves the focus to it.
- **Same look**: everything the `h2` used to give the titles (theme and Elementor kit H2 typography, browser defaults) is now set on `.dgb-title` and `.dgb-bc-title`: size, weight, line height, margins, colour, letter spacing. The font, weight and letter spacing are the site's heading styles: Elementor's primary typography when there is one, else the theme's `h2` / heading styles from theme.json (`--dgb-heading-font`, `--dgb-heading-weight`, `--dgb-heading-spacing`), else inherited. The card's Title typography control keeps working.
- **New Title HTML tag setting and `dgb_title_tag` filter**: a site that wants a heading can choose one. Use the “Title HTML tag” control in the Elementor Booking card and Booking widget, the shortcode attribute `title_tag` (`[dgb_booking_card title_tag="h3"]`, `[dgb_booking title_tag="h3"]`), or the filter `dgb_title_tag( $tag, $context, $view )` with context `widget` or `card`. Allowed tags: p, div, span, h2–h6; anything else becomes p.
- Templates: `$view['title_tag']` is documented in the header of `front/booking-widget.php` and `front/booking-card.php`. Theme overrides made for older versions keep working with their own markup. No other template in `templates/front/` uses headings as interface labels; the booking result page (confirmation) and emails are unchanged.

## 0.9.8 (booking card totals, pickup choices and dated offers)

- **Booking card total is always right**: the page prints the total of the default choices (first option, default quantity, default pickup) from the same calculator as the quote endpoint, so it is correct before any script runs and without JavaScript. Every stepper click, typed number (while typing), option or pickup change updates the total at once with a local estimate (option price × quantity, child prices, free children, the pickup add-on and zone surcharge, VAT on top when prices exclude it) and marks it `aria-busy`; about 250 ms later the server's price replaces it (offers, coupons, add-ons, VAT). A failed price request is retried once after a second; if it still fails the estimate stays, so the total always matches the quantity. Requests that come back late are ignored.
- **One price for card and form**: the card, the booking form, the review step and the WhatsApp links (card and mobile bar) share one quote per tour. Changes in the booking form show on the card (choices and total) when it closes.
- **Quote rate limit**: 300 price requests per visitor a minute instead of 120 (filter `dgb_quote_rate_limit`). Booking limits are unchanged.
- **Pickup labels**: only the pickup setting “Included in the price” says “included”. “Guest may add it” shows the pickup price, or “price on request” when the tour has no priced pickup add-on (or the tour is priced on request) — in the card, the booking form and the facts. The tour edit screen warns when pickup is a guest add-on but the tour has no active pickup add-on.
- **Dated offers before a date is chosen**: offers limited to travel dates (and weekdays) are checked against today in the site time zone while no date is chosen, so they show on the booking card with their label; a chosen date is checked instead, and a booking always uses its date. The card also shows the offer hints, with the tour's own noun (“Add 1 more buggy to get: …”).
- **Pickup-only tours**: new tour setting **Guests can meet us at the meeting point** (Pickup & location, ticked by default, stored as `pickup_only`). Unticked, the card and the booking form offer only the pickup areas (the first one preselected), the server refuses a booking without pickup (“This tour starts with hotel pickup only. Please choose your pickup area.”), and the tour facts and llms.txt no longer show a meeting point. A tour without a meeting point never offers to meet.
- Test fixes for 0.9.6 (vehicle tours count persons from the seats): integration scenarios C, E and Q and the browser tests for theme styles and Arabic still used the old guest counters.

## 0.9.7 (free children per booking)

- New product setting `free_children` (Booking settings, default 0). `QuoteService` passes the first N children as free guests (priced 0 on a "free child" line) and the rest as children at the child price; the booking still saves the full children count.
- Child price lines are labelled "{option}, child" and "{option}, free child".

## 0.9.6 (vehicle tours ask only for vehicles)

- Per-vehicle tours show only the vehicles stepper: no Persons, no Children. `GuestRules::normalize()` sets persons to units × seats and children to 0 on the server (quote and booking), whatever the request sends; the form keeps a hidden `adults` field in step. The minimum age shows under the vehicles. Per-group tours still ask for guests, since extra cars follow from them.
- The modal prefill sets persons after the vehicles and clamps afterwards, so persons can no longer stay below the vehicles' seats.
- A sticky booking card inside an Elementor Shortcode widget sticks by its wrapper, like the Booking card widget.

## 0.9.5 (persons and children)

- **Persons instead of adults**: guests and staff see “Persons” (“1 person”, “2 persons”) in the booking form, booking card, review step, confirmation, emails, booking list and page, manifest (header “Pax (persons/children)”), check-in, reports and CSV exports (column `persons`). The database column and the REST and form field stay `adults`; webhooks and the REST manifest also send `persons`.
- **No infants**: the form no longer asks for infants and new bookings always save 0. Older bookings with infants still show them in admin (“1 infant”), the manifest and the CSV; nothing is shown when the count is 0.
- **Children per tour**: Booking settings › Pricing › **Children**: Auto (default, shown only when an active option has a child price), Show or Hide, plus an optional **Child age label** (e.g. “Ages 3 to 11”) shown under Children. When Children is hidden the server refuses bookings with children (“This tour is booked per person only. Please count children as persons.”). With Show and no child price, a child pays the person price.
- **Persons counter**: at least 1. On per-vehicle and per-group tours the form starts with the seats of one vehicle and limits persons plus children to vehicles × seats (seats per vehicle, capped by the maximum guests per vehicle; for per-group tours the maximum guests per car); lowering the vehicles lowers the guests. A per-group tour now has a vehicles counter too. The minimum age shows as “Age 14 and over” under Persons instead of a separate line.
- **Price**: per person = persons × price + children × child price; per vehicle and per group = vehicles × price. The server always prices again and never uses a total from the browser.
- No database migration: existing bookings display, export and print as before.

## 0.9.4 (fact cards adapt to the number of facts)

- **Fact cards follow the number of facts**: on computers 1 to 4 tiles sit in one row, 5 or 6 in rows of 3, 7 or more in rows of 4; on phones 2 per row. The tiles of the last row grow to fill it, so adding or removing a fact never leaves a gap or a lone tile. The Elementor Columns control still overrides this.
- **Sessions tile shows only the pickup time**: “Pickup time · 2:15 pm – 2:45 pm”; with several sessions “Morning: 6:45 am – 7:15 am”, one per line. A session without a pickup window shows its start time (“Session times”). It no longer takes a full row; times do not break in the middle.

## 0.9.3 (sticky card fix, polish)

- **Sticky booking card no longer runs below the screen**: when the card is taller than the screen below the sticky offset (104 px), it scrolls until its bottom edge is 16 px above the bottom of the screen and sticks there, so Check availability and Ask on WhatsApp stay visible. Works for the shortcode and the Elementor widget (`--dgb-sticky-fit`, set by the script and on resize).
- The card's date calendar opens above the field when there is no room below.
- Booking card polish: bold title and total, small uppercase labels like the fact cards, tighter spacing (a shorter card), a softer two-layer shadow. Fact cards get a light shadow (`--dgb-fc-shadow`).

## 0.9.2 (facts as cards)

- **Tour facts, style Cards** (`[dgb_tour_facts style="cards"]`, Elementor Tour facts › Style “Cards”, block): one tile per fact that has a value (never an empty tile), with a line icon in a circle (duration clock, price tag, group people, age card, licence card, pickup van, meeting point pin, sessions sun). Tiles: white, 1 px border #E2CFB6, 14 px radius, 16 px padding; label small, uppercase and muted; value 16 px, semibold. Grid of 3 columns from 1025 px and 2 below (12 px gap, 10 px on phones), with fewer columns when a tile would be too narrow; on phones the icon sits on top and the value is 15 px. The meeting point links to its map; sessions take the full row and list every session. Elementor Style › Cards: columns, gap, tile background, border colour, radius and padding, icon circle and icon colours and size, label and value colours and typography, link colour (CSS variables `--dgb-fc-*`). The card styles are printed only on pages with cards.
- Facts use the tour's noun: “Per buggy”, “Up to 2 people per buggy”.
- List and Chips styles are unchanged.

## 0.9.1 (dark hero fixes)

- **Tour price** (`dgb_price`): the colour controls now apply. The label and the basis use `--dgb-muted`, the amount `--dgb-ink`; `.dgb-price` no longer forces `color: inherit`, which overrode the widget's colours (on a dark hero the price inherited the page's dark text).
- **Second currency in the price**: shown in the basis line, “per buggy, 30 min · about USD 190 · VAT included”; a custom basis text gets it too. It needs Settings › Currency & VAT › second currency switched on, with a currency and a rate.
- **Fact chips**: new Style section for the chips style in Elementor: text colour, border colour (default 20% of the text colour), background, typography, padding and minimum height (CSS variables `--dgb-chip-color`, `--dgb-chip-border`, `--dgb-chip-bg`, `--dgb-chip-h` on `.dgb-chips`). Chips on light backgrounds look as before.
- **The tour's own noun everywhere**: the setting on the tour is now labelled **Noun shown to guests** (Booking settings › Pricing; one and several, e.g. buggy / buggies; default vehicle). It is used by the booking form title (“Book this buggy”), the price basis, the mobile bar (“2 seater, per buggy from”), the number of vehicles in the form and its review (“Buggies”), and the emails and booking view (“2 buggies”).
- **“Booking by Digitum” once per page**: under the first booking card, widget or booking page only; no second line for a second card or the modal.

## 0.9.0 (booking card, booking modal, tour page widgets)

- **Booking card** (`[dgb_booking_card]`, Elementor widget `dgb_booking_card`, block): a short sidebar form with the plugin's calendar in a popover (no browser date field), option pills with prices and an optional badge, a stepper by price basis (“Buggies · 2 people each”, or adults and children), pickup choices with prices (“Meet at …, free”, “Hotel pickup, North Zone, AED 300” or “… included”), and the live total from the same calculator as the form. **Check availability** opens the booking form with these values, on step 2 when the trip is complete; **Ask on WhatsApp** opens WhatsApp to the business phone with the choices (filter `dgb_card_whatsapp_text`); three editable trust lines; “Pay on arrival” label when that is the only payment method; sticky in the sidebar on computers. After a booking the confirmation takes the card's place. Elementor Style controls for colours, typography, padding and radius; buttons are isolated from theme and kit CSS.
- **Booking modal** on every device: Settings › General › **Booking form display**, “Modal on all devices” (new default) or “Inline”. Centred dialog from 768 px (max 560 px wide, 90% of the screen high, header with step and ×, scrolling body, fixed footer), the bottom sheet on phones; closes with ×, Esc or the backdrop; focus stays inside and returns to the opener; page scroll locked and restored; answers kept. Opened by the card, links to `#book` or `#dgb-book`, `.dgb-open`, `data-dgb-open="{tour ID}"`, the mobile bar and `?book=1`; from code with `window.dgbBooking.open()`. Printed once per page (in the footer when no widget is in the content). After booking, the confirmation shows in the modal. The booking widget (Elementor, shortcode `display`, block) can be an inline form, a teaser button or hidden.
- **Tour price** (`[dgb_price]`, Elementor `dgb_price`, block): “FROM”, the amount and “per buggy, 30 min · VAT included” (basis, shortest option's duration, VAT), optional second currency.
- **Tour gallery** (`[dgb_gallery]`, Elementor `dgb_gallery`, block) and a **Tour gallery** box (up to 5 images in order, captions, Media Library alt text): one large image and a 2×2 grid on computers, a swipe row with the next image peeking on phones, a lightbox; featured image fallback, never empty boxes (filter `dgb_gallery_images`).
- **Facts as chips** (`[dgb_tour_facts style="chips"]`, Elementor and block style “Chips”): duration range, seats, driver age, licence, pickup. No rating chip.
- **Mobile bar**: “2 seater, per buggy from AED 699”, a WhatsApp button and **Book now**; hidden while the form is open.
- Tours: **One vehicle is called / Several are called** (Pricing tab) for “Book this buggy”, “per buggy”; options: **Badge**. Schema 1.7.0 adds `dgb_variants.badge`. CSV import and export carry both; the desert demo pack names its buggies, quads and bikes.
- The modal title and the price basis use the tour's unit name (“Book this buggy”, “per buggy”).
- Template changes: `templates/front/booking-widget.php` (modal classes, mobile bar, title); new `templates/front/booking-card.php`.

## 0.8.3 (small fixes)

- **Dates as “Fri 6 Nov 2026”** (short weekday, day, short month, year, no commas) wherever a booking date is shown: the widget's “Selected:” line and review, the booking page and success message, every email (`{date}`, payment deadlines), the wp-admin bookings list, booking view and manifest. New setting Settings › General › **Date format**: “Fri 6 Nov 2026” (default) or “Fri, Nov 6, 2026”. Day and month names follow the site language; the widget gets them from WordPress, so its text is exactly the emails' (`Format::date()`, `Format::moment()`).
- **One payment line on the review step.** The “Pay on the day: AED X” row is gone from the price box (rows, Total and “Prices include 5% VAT” stay). When pay on arrival is the only method, the payment box has one line with the live total: “Pay AED 899 on the day, cash or card, when we pick you up. Nothing to pay now.” or “… at the meeting point. …”. The cancellation text is its own line under the payment box. With several methods the selector stays, without the repeated amount. The booking page and emails use the same sentence instead of “To pay on arrival” / “Still to pay” (`PayOnArrival::line()`).
- **Pickup row names the zone**: “Hotel pickup, North Zone” in the price (before a zone is chosen the review says “Hotel pickup”); when pickup is included it is its own line marked “Included”. The review, the emails' booking summary and the admin booking view use the same label (“Hotel pickup, North Zone, hotel, room”).
- **Updater**: no more “update available 0.8.2” with 0.8.2 installed. After an automatic update WordPress checks for updates in the same request, while the old version number is still loaded; the installed version is now read from the plugin file, both versions are normalised (leading “v”, spaces) before `version_compare( $remote, $installed, '>' )`, a stored notice that is not newer is dropped, and the release cache is cleared before WordPress's own check after an update.
- Template changes: `templates/front/booking-widget.php` (payment line, cancellation position) and `templates/front/confirmation.php` (payment line). Theme copies keep working but show the old wording.

## 0.8.2 (booking widget fixes)

- **Three steps instead of five**: 1 *Your trip* (option, date, session, guests and vehicles, extras, live total), 2 *Pickup and details* (meeting point or hotel pickup with area, hotel and room; name, phone, email, nationality; special requests behind “Add a note”), 3 *Review and confirm* (summary of tour, option, date, session, guests and pickup; price with VAT note; cancellation text; payment; coupon; terms and marketing opt-in; Confirm). Progress reads “Step 2 of 3: Pickup and details” and is announced; focus moves to the step heading on Continue and Back. The one-column desktop layout uses the same three sections.
- New setting Settings › General › **Stepped layout on desktop** (on by default), so the widget is short enough for a sidebar.
- With a single payment method no selector is shown: pay on arrival reads “Pay on the day, cash or card. Nothing to pay now.”, and the note says “Cash or card when we pick you up.” or “… at the meeting point.” depending on pickup.
- **Validation per step**: Continue checks only the fields of the current step; errors appear under their field, the first one is scrolled to and focused, and each clears as soon as its field changes. The price box never shows validation errors. With hotel pickup, both the area and “Hotel or address” are required.
- **Calendar**: open days are plain, hover and keyboard focus get a light tint and a focus ring, only the selected day is filled (class `is-selected` with `aria-pressed="true"`), today has a dot, unavailable and past days are muted and crossed out. “Selected: Thu, Nov 5, 2026” under the calendar; every day has the full date as its label.
- **No theme or kit CSS in the widget**: every plugin button (days, month arrows, steppers, close, Back, Continue, Confirm) and every field is styled for all states (normal, hover, focus, focus-visible, active, disabled) with selectors more specific than theme resets (such as Hello Elementor's pink buttons) and Elementor kit button and form styles. The close button is a small neutral icon button.
- **Phone bottom sheet**: header and footer stay fixed while only the middle scrolls (the Continue bar no longer covers the last fields); the sheet is sized to the visible viewport, so the keyboard never hides the focused field, which is scrolled into view; page scroll is locked without a jump and restored on close; while open, the sheet sits in a layer on `<body>` (z-index 100000) above theme sticky bars and page-builder containers. Closing and reopening keeps the step and answers.
- **Price box**: no VAT line at 0%; otherwise one line “Prices include 5% VAT”. With pay on arrival, “Pay on the day: AED X” instead of “Pay now” and “Due on arrival”.
- **Phone field**: the country code comes from Settings › General (digits; a “+” is shown in front), code and number sit on one row, both accept digits only, and the number must be 6 to 14 digits.
- Template change: `templates/front/booking-widget.php` has the new three steps (`data-step` = `trip`, `details`, `review`). A theme copy of the template from an earlier version must be updated.

## 0.8.1

- Main currency can show whole units, e.g. AED 699 instead of AED 699.00. New setting Settings › Currency & VAT › **Show prices as**: “Currency default” (default, so existing sites do not change) or “Whole units when the amount has no fraction” (349.50 still shows its decimals). Display only (`Money::display_decimals()`, used by `Format::money()` and the booking widget's `wholeUnits` flag): totals, payments, gateways and structured data keep full ISO precision.

## 0.8.0 (generic gap fixes)

Everything new is off by default.


- **Demo packs** replace the built-in demo import: optional JSON files in `demo/` (format in docs/DEMO-PACKS.md; more can be registered with the `dgb_demo_packs` filter). Nothing is created on activation or upgrade. Tools lists the packs with what each creates; import asks for confirmation, is idempotent, and only one pack can be active. Every record is tagged with its pack; settings the pack changes are backed up first. **Remove demo data** deletes exactly what the pack created and restores the settings; demo tours that were edited or booked are listed with a keep-or-delete choice, and bookings are never deleted. An admin reminder shows while demo data is active.
- The desert tours demo pack (`demo/desert-tours.json`) has the updated prices and session times, morning-only sessions for rentals, pay on arrival only, and an inactive “free hotel pickup on 2 or more vehicles” offer.
- **Second display currency** (Settings › Currency & VAT, off by default): currency, exchange rate, rounding and wording (“about {amount}”). The widget (from price and live total), the mobile bar, price tables, the confirmation page and llms.txt show the approximate amount next to the price; charging, totals, emails, receipts and structured data stay in the site currency. More currencies to choose from (including ones without decimals such as JPY).
- **Rating source** (Settings › Schema & SEO): None (default), Site Reviews (offered only while that plugin is active) or Custom (the `dgb_schema_rating` filter). Site Reviews gives each tour the average, count and ten latest of its approved reviews; tours without reviews show no rating unless “use the site average” is chosen. Sources are classes behind `RatingSourceInterface`, registered with `dgb_rating_sources`. **Upgrade note**: a site that used `dgb_schema_rating` chooses Custom.
- **Automatic offers** (Digitum Bookings › Offers, booking managers; none by default): discounts without a code. Effects: percent off, amount off, a free add-on chosen by its condition key (for example `pickup` on every tour), or a fixed price per unit. Conditions (all optional): tours, pricing modes, minimum and maximum units, minimum guests, options, sessions, weekdays of the tour date, minimum subtotal, and dates by tour date or booking date. One offer per booking item (highest priority, then best saving); coupons only stack on top when Settings › Payments allows it, otherwise the better one applies and the guest is told. Applied in `PriceCalculator`, so the widget, the quote endpoint, the booking, emails, webhooks and reports agree. Optional “Add 1 more vehicle to get …” hint. An offer without conditions lowers the shown and structured-data prices, with `priceValidUntil` and a crossed-out old price only while it runs. Bookings store the offer and saving; Reports has an Offers table; the bookings CSV has an offer column. Hooks: `dgb_offer_applies`, `dgb_offer_effect`, `dgb_offer_applied`.
- **Tour details for page builders**: `[dgb_from_price]`, `[dgb_price_table]`, `[dgb_tour_list]` and `[dgb_tour_facts]` shortcodes, the matching Gutenberg blocks (From price, Price table, Tour list, Tour facts), Elementor widgets (price table, tour list, tour facts) and Elementor dynamic tags (from price, minimum age, seats, pickup policy, meeting point, map link, next pickup window). Values come from `QuoteService` and the tour's settings (offers and the second currency included); `id` defaults to the current tour; BEM classes under `.dgb-`; one inline stylesheet under 1 KB per page.
- **Mobile sticky bar modes** (Settings › General): Off, On, or On and hide the theme's own bar on tour pages (by CSS selector, inline CSS on tour pages only). `body.dgb-has-sticky-bar` while the plugin's bar shows, with bottom padding so the bar never covers the end of the page; `dgb_sticky_bar_enabled` filter. The old on/off setting is carried over.
- **Widget theming** (Settings › Branding): text on the accent colour, text, muted text, border and panel colours, corner radius, button text transform and font (theme font or a custom font family; no web fonts are loaded). Empty fields keep the defaults; values become CSS variables also used by the tour detail outputs. A contrast warning (WCAG AA) on the Branding tab. Every CSS variable and class is documented in the admin guide.
- **Generic by default**: no client content outside demo packs. A new install has empty business details, no tours, zones, meeting points, coupons or offers, VAT 0%, no default phone country code and no PayPal exchange rate; the currency starts as WooCommerce's, else the site language's country, else USD. Sites updating from 0.7 keep the currency, VAT rate and PayPal rate they ran with. `bin/check-generic.php` fails the build when client-specific strings appear outside `demo/`; tests use neutral names (“Sample Tour”). More currencies, including ones without decimals.
- Database schema 1.6.0: `dgb_offers` table, `demo_pack` columns, offer columns on booking items.

## 0.7.0 (M7 Release)

- **Updates from GitHub**: the plugin reads the latest release of github.com/digitumarketing/digitum-bookings; WordPress shows “update available” under Dashboard › Updates and on the Plugins screen, installs `digitum-bookings.zip` from the release, and automatic updates can be switched on. “View details” shows the release changelog and requirements. Settings › **Updates** shows the installed and latest version, has “Check for updates now”, and takes a read-only token if the repository is ever private (the zip is then fetched through the GitHub API).
- **Arabic**: complete Arabic translation (1093 strings, six plural forms) with PHP, `.mo` and block-editor files; right-to-left fixes (mirrored calendar arrows and arrow keys, option and session labels keep their own direction).
- **Import Desert Bookings demo data** (Tools, administrators): business details, AED and 5% VAT, pickup zones, the Al Aweer meeting point and all 27 tours of section 13 with options, sessions and pickup rules. Safe on the live site and when run twice; bookings stay off until each tour's [CONFIRM] items are checked.
- **Coupons** screen (booking managers) and a coupon field in the payment step of the widget; uses are counted when a booking is saved, and the code is stored on the booking, in the CSV export and in webhooks.
- **Reports**: bookings made, sold, booked value, money collected, conversion, cancellation rate and quote requests for a period, by tour, by source and by coupon.
- No white label: the admin menu is always “Digitum Bookings”, and the “Admin menu name” setting (Settings › Branding) is gone. Digitum branding is used everywhere.
- “Booking by Digitum” (linked to digitum.marketing) is always shown under every booking widget and booking page; the on/off setting is gone, and theme template overrides cannot remove it.
- Admin pages of the plugin show “Digitum Bookings by Digitum Marketing” in the footer; the Plugins screen links the admin guide and Digitum support.

## 0.6.0 (M6 Integrations)

- **Structured data** (JSON-LD) on every tour that takes bookings: `Product` (or `TouristTrip`, set per tour) with an `Offer`, or an `AggregateOffer` with one `Offer` per option, each with a `UnitPriceSpecification` and `referenceQuantity` (one person, one vehicle with its seats, one car with its guest limit) and VAT included or not. Prices come from the same calculator call as the "From" price on the page; tests check they match. Price-on-request tours have no price at all, a "Request a quote" `QuoteAction`, and are marked up as `TouristTrip`; so are tours without any image (Google's Product result needs one, and the site logo is used before giving up). Ratings only through a connected review source (`dgb_schema_rating`). The business (name, phone, email, address) is the seller.
- **Rank Math and Yoast SEO**: the tour node joins their graph (one script, one graph), points to their WebPage and organisation, and replaces any other Product node on the page, such as one made in Rank Math's Schema Generator. Without an SEO plugin the plugin prints its own graph. Settings › **Schema & SEO**: automatic, always standalone, or off; business type.
- **/llms.txt** for AI assistants: business and contact, VAT basis, every tour with its price basis, "From" price or "Price on request", options with durations, sessions with pickup windows and weekdays, pickup policy per area, meeting point, age and licence rules, and the booking terms. Served without a rewrite rule, cached for an hour, refreshed when a tour, a zone or the settings change; can be switched off.
- **REST API** (`dgb/v1`): public `products` list (paged) and richer `products/{id}` with sessions; staff `admin/bookings` list with the bookings-screen filters, create (taken by staff, source "admin", payment link returned), update (guest details, requests, vehicle, internal note, date and session, status) and DELETE, which cancels (bookings are never deleted); `admin/bookings/{id}/checkin` for guides. Works with the REST nonce or application passwords.
- **Traveler importer** (Digitum Bookings › Tools): lists the Traveler theme's tours (`st_tours`) with what it found, then imports the ticked ones. Each tour keeps its ID, slug, title, text and featured image; the Traveler gallery becomes the tour gallery; "Duration | Old Price | New Price" tables become options with durations (old prices are logged, never imported). Tours without a table use Traveler's adult and child prices, or become price on request. Seats come from titles such as "2-Seater". When the plugin owns /tour/ the posts move to its post type in place; a slug that another tour already uses stops that tour with a log line. Options: pricing mode for tables, switch bookings on, remove the price tables from the text (a revision keeps the old text), replace existing options.
- **CSV import and export** of tour booking settings, options and sessions (Tools). Tours are matched by id, then slug; slugs, titles and text never change; unknown tours are added as drafts. Rows are updated by id or added; "replace" makes the file the full list. Accepts prices like "1,599" and weekdays like "Fri;Sat"; spreadsheet formulas are neutralised on export. Each line is reported.
- **Privacy**: WordPress's Export Personal Data and Erase Personal Data tools now include bookings (details, screenshots, emails sent). Erasing works like "Erase guest data": the bookings and their amounts stay. Suggested privacy policy text for Settings › Privacy.
- Tour gallery field (Booking settings › Schema & SEO) with a media picker.
- Tests: integration scenarios for schema vs visible price, Google Rich Results checks (`@adobe/structured-data-validator`), llms.txt, REST permissions and application passwords, privacy export and erase, Traveler import in both modes and CSV round trips; Rank Math and Yoast merge tests on WordPress 6.7+ (CI builds both from their repositories); browser tests for the same.

## 0.5.0 (M5 Admin operations)

- **Bookings** list: status tabs with counts, filters (tour, dates, source, payment method), search by reference, name, email or phone, bulk cancel and bulk erase of guest data, CSV export of the filtered list (spreadsheet formulas neutralised).
- **Booking page**: trip (tour, option, date, session, guests, pickup, extras, reminder time), guest, source and UTM / gclid, payments (Mark as paid, payment link, manual payments, refunds, screenshots), quote form for price-on-request tours, internal notes, email log with Resend, timeline with staff names, erase guest data. Actions: confirm, cancel, mark arrived / no-show / undo, change date or session (the guest is emailed), email the confirmation again.
- **Calendar**: month, week and day views; one tour shows all its sessions with bookings and guests, all tours show sessions with bookings. Drag a booking to another day (or session in the day view) to move it; close or open a whole day or one session. Works without JavaScript for viewing; every booking links to its page.
- **Manifest** per day, tour and session: guests, phone, adults / children / infants, vehicles, pickup zone / hotel / room / window, vehicle or guide assignment, amount to collect. Print view (A4 landscape, header on every page) and CSV.
- **Check-in** screen for guides on a phone: Arrived / No-show / Undo without a page reload (plain forms without JavaScript).
- **Dashboard**: today's sessions (bookings, guests, pickups, unpaid), revenue for 7 and 30 days, open quote requests, bank transfers waiting.
- **Emails** for every event of the spec (booking confirmed with calendar file, bank transfer received with bank details and upload link, screenshot uploaded with the file attached, hold expired, quote request, quote sent with payment link, payment received, booking changed, reminder, cancelled, refund, daily summary of tomorrow), to the guest and to staff. Each can be switched off and edited (subject, HTML, plain text) on Digitum Bookings › Emails, with preview and a test email. HTML with a plain-text part; staff emails reply to the guest. Every email is logged on the booking.
- **Reminders** before the session (24 hours by default, from the pickup time) and the **daily summary** (18:00 by default) run through Action Scheduler, now bundled with the plugin. Reminders move when a booking is moved and are removed when it is cancelled.
- **Webhooks** to Zapier, Make, GoHighLevel and similar: booking created, status changed, changed, payment completed, refunded, as signed JSON (HMAC-SHA256), delivered in the background and retried after 1 minute, 10 minutes and 1 hour.
- `dgb_send_sms` filter to send a text message alongside guest emails through any SMS service.
- Staff REST API (`dgb/v1/admin/…`): calendar, booking, move, status (guides may check in), closures, manifest.
- Settings › Emails: sender, staff recipients, reminder hours, daily summary time, webhook URL and secret.
- Database schema 1.4.0 (vehicle assignment; audience and subject in the notification log).
- Release workflow can be started from GitHub (Actions › Release › Run workflow) as well as by pushing a tag.

## 0.4.0 (M4 Payments)

- Payment gateways behind one `GatewayInterface`; new gateways plug in with the `dgb_gateways` filter. Built in: Stripe, PayPal, bank transfer, pay on arrival. Telr and Network International (N-Genius) are registered as stubs with TODOs and are never offered.
- **Stripe** (cards, Apple Pay, Google Pay through the Payment Element). The booking is held as `pending_payment`; the guest pays on the private booking page. Card details go from the browser straight to Stripe (SAQ A). 3-D Secure is handled by Stripe.js; when the guest comes back from a redirect, or the browser reports success before the webhook, the site asks Stripe and confirms the booking. Webhooks `payment_intent.succeeded`, `payment_intent.payment_failed` and `charge.refunded` with signature check (5-minute tolerance). Test and live keys.
- **PayPal** Checkout (Orders v2): the buttons create the order through the site, the site captures it after approval. A declined funding source lets the guest choose another one. PayPal does not accept AED, SAR, OMR, QAR, BHD or KWD, so those amounts are converted at a rate set in Settings › Payments (default 3.6725 for AED to USD) and the guest sees both amounts. Webhooks capture completed, denied and refunded, verified through PayPal's API. Sandbox and live.
- Payments are idempotent: each gateway transaction is stored once (unique key), so repeated webhooks, double clicks and a webhook arriving after the browser confirmation never record money twice. Declined attempts are kept for the timeline.
- Deposits: the pay box charges the deposit when the guest chose one; later payments (payment link) charge the balance.
- A card or PayPal payment that arrives after the 15-minute hold expired reinstates the booking. Before releasing a card booking, the site checks with Stripe in case the webhook was missed.
- **Bank transfer screenshot upload** on the "booking received" page: JPG, PNG or PDF up to 5 MB, checked by file content, stored outside the Media Library under random names in a folder that refuses web access. Works without JavaScript too.
- **Payments screen** (Digitum Bookings › Payments) and a "Waiting for bank transfer" panel on the dashboard: screenshot links (staff only), **Mark as paid**, record cash / bank / card-terminal payments, refunds (full or partial; through Stripe and PayPal, recorded only for manual payments), payment link for the balance, timeline. The full booking screens come in M5.
- Booking amount paid, balance and payment status (`unpaid`, `deposit_paid`, `paid`, `partially_refunded`, `refunded`) are recalculated from the payment rows after every change.
- Settings › Payments: Stripe and PayPal sections, webhook URLs to copy, secret keys never shown again after saving.
- Uninstall (when "delete data" is on) also removes the payment screenshots.
- Database schema 1.3.0 (payment transaction ids, refund parent, notes; screenshot file names).
- Tests: integration scenario with fake Stripe and PayPal APIs (success, decline, 3-D Secure, late payment, refunds, webhooks, idempotency, uploads, mark as paid); Stripe requests checked against Stripe's official mock (stripe-mock) in CI; browser tests for card, 3-D Secure, deposit, PayPal, upload (with and without JavaScript), mark as paid and refunds; real-sandbox browser tests that run when sandbox keys are supplied.

## 0.3.0 (M3 Front-end flow)

- Booking widget on every tour that takes bookings: choose option, date and session, guests, pickup, extras, guest details, payment. One screen on desktop; on phones a sticky “From … / Book” bar opens a stepped bottom sheet. The live price comes from the same `QuoteService` the server uses when it saves the booking.
- Placement: automatic on single tour pages (setting), shortcode `[dgb_booking product="123"]`, Gutenberg block “Booking widget” and an Elementor widget (loaded only when Elementor is active). A tour's widget renders once per page.
- Price-on-request tours show no price and end in “Request a quote” (status `quote_requested`).
- Payment methods at checkout: pay on arrival and bank transfer (card and PayPal arrive in 0.4.0). Bank transfer bookings are held for 24 hours and show the bank details on the “booking received” page. The deposit choice only appears when deposits are on; “Full amount” is preselected.
- Pickup: zones where pickup is not offered (e.g. Abu Dhabi) show the meeting point and directions instead; the hotel is only asked for when pickup can happen.
- Confirmation page (private link with a secret key), with the pickup window of the booked session and an “Add to calendar” .ics download.
- REST API `dgb/v1` (public): tour data, month availability, sessions for a date, quote, create booking, create enquiry, .ics download, fresh nonce. Every write checks a nonce, a honeypot, a rate limit (per IP) and, when configured, Cloudflare Turnstile. The server validates everything again.
- Analytics: GA4 ecommerce events in `dataLayer` (`view_item`, `select_item`, `add_to_cart`, `begin_checkout`, `add_payment_info`, `purchase`, `generate_lead`), with SHA-256 email and phone for enhanced conversions (setting). UTM and gclid kept in a first-party cookie (90 days by default) and saved on the booking.
- Settings: terms page, cancellation summary, default phone country code; Payments › pay on arrival and bank transfer switches; new Analytics tab (dataLayer, enhanced conversions, attribution days, Turnstile keys).
- Templates can be overridden from the theme under `digitum-bookings/` (e.g. `digitum-bookings/front/booking-widget.php`).
- Performance: assets load only on pages with a widget; 6 KB gzipped JS (vanilla), widget CSS printed inline (no render-blocking request), space reserved for the calendar (CLS 0).
- Accessibility: keyboard calendar (arrow keys, Home/End), focus moved between steps, errors announced and focused, no axe violations.
- Database schema 1.2.0 (`access_key` on bookings).
- Tests: Playwright browser tests on desktop and phone (with axe), WordPress integration scenario for the whole flow, run in CI.

## 0.2.0 (M2 Pricing and availability)

- `PriceCalculator`: one pure class for every price. Modes per person (child price, free infants), per vehicle (guests checked against seats × vehicles), per group (extra cars added automatically) and on request (no price). Add-ons per booking / person / vehicle / on request; the hotel-pickup add-on is added when the guest picks pickup from an allowed zone; zone surcharges; percent and fixed coupons; VAT inclusive or exclusive; optional deposit by payment method; pay on arrival; compare-at price only during a dated promotion. Amounts are integers in fils/cents internally (three-decimal currencies supported). Unit-test coverage of the pricing engine is 100% and CI enforces it.
- `QuoteService`: loads a tour's settings, option, add-ons, zone, closures and coupon, runs the calculator and applies the `dgb_price_breakdown` filter. The tour editor shows the “From” price guests will see.
- Availability: sessions run on their weekdays and season; a session is bookable unless the date is past, beyond “book up to”, inside the same-day cut-off or minimum notice, or closed by an admin. `dgb_available_sessions` filter. No capacity limits.
- Tour editor › Rules: “Closed dates and price changes” table (whole tour or one session; close, or change prices by ±%).
- Settings › Currency & VAT: weekend days for the weekend uplift (default Saturday and Sunday).
- Digitum Bookings › Pickup zones: add, edit and delete pickup zones (pickup offered or not, surcharge, notes) and meeting points (address, map link, coordinates, arrival instructions).
- Booking references `DGB-YYMMDD-XXXX` are unique under concurrency (database unique key + retry); tested with 320 bookings from 8 parallel processes.
- Holds: card/PayPal bookings are held for 15 minutes, bank transfers for 24 hours (settings). Every five minutes expired holds are cancelled (Action Scheduler when installed, otherwise WP-Cron) with a timeline event and the `dgb_booking_status_changed` action.
- Database schema 1.1.0 (`adjust_percent` and `sort` on calendar overrides), applied automatically on update; tested by upgrading a v0.1.0 site.

## 0.1.0 (M1 Foundation)

- Plugin skeleton with Composer autoloading (and a fallback autoloader for plain checkouts); stops with a notice on PHP below 8.1.
- Database: 13 custom tables created by a versioned migrations runner.
- Settings page with tabs General, Currency & VAT, Payments (optional deposit percentage, bank transfer details, screenshot upload, hold time), Privacy, Branding.
- Tours: use the plugin's own post type (default `dgb_tour`, slug `tour`) or attach to an existing one. On first activation the plugin attaches to any post type that already serves `/tour/` URLs. If an attached post type disappears, the plugin registers it with the same name and slug so URLs keep working.
- Rewrite rules are flushed only after activation or a slug change.
- “Booking settings” box on each tour: Pricing, Options, Sessions, Add-ons, Pickup & location, Rules, Schema & SEO.
- Roles: Booking manager (everything except settings) and Tour guide (manifest and check-in). Administrators get every capability.
- Dashboard with setup checklist and About Digitum panel; white-label menu name.
- Uninstall keeps all data unless “Delete all booking tables and settings” is switched on.
- GitHub Actions: coding standards, unit tests and activation tests on WordPress 6.5 and 7.1; tagged releases build `digitum-bookings.zip`.
