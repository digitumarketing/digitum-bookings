<?php
/**
 * Booking widget. Override in a theme at digitum-bookings/front/booking-widget.php
 * (keep the data-dgb-* attributes and field names: the script relies on them).
 *
 * $view['title_tag'] (0.9.9) is the HTML tag of the title: `p` by default, or what the widget, the shortcode's
 * `title_tag` or the `dgb_title_tag` filter (context `widget`) chose (p, div, span, h2–h6). Keep the title's id: the
 * section and the modal are labelled by it.
 *
 * @package Digitum\Bookings
 *
 * @var array $view See Widget::view().
 */

defined( 'ABSPATH' ) || exit;

$dgb_id      = $view['id'];
$dgb_enquiry = $view['on_request'];
// Title tag: p unless the widget, shortcode or the dgb_title_tag filter chose another allowed tag.
$dgb_title_tag = in_array( $view['title_tag'] ?? 'p', \Digitum\Bookings\Frontend\Template::TITLE_TAGS, true ) ? $view['title_tag'] : 'p';
$dgb_guests    = $view['guests'] ?? null;
$dgb_seats     = $dgb_guests ? $dgb_guests->unit_seats : 0;
// Persons, then Children only when the tour takes them (no infants). On vehicle and car tours both share the seats.
$dgb_counts = array(
	/* translators: %d: minimum age. */
	'adults' => array( __( 'Persons', 'digitum-bookings' ), $view['min_age'] > 0 ? sprintf( __( 'Age %d and over', 'digitum-bookings' ), $view['min_age'] ) : '', $dgb_guests ? $dgb_guests->default_persons() : 1, 1, $dgb_seats > 0 ? $dgb_seats : 50 ),
);
if ( $dgb_guests && $dgb_guests->children ) {
	$dgb_counts['children'] = array( __( 'Children', 'digitum-bookings' ), $dgb_guests->child_label, 0, 0, $dgb_seats > 0 ? max( 0, $dgb_seats - 1 ) : 50 );
}
if ( in_array( $view['mode'], array( 'per_vehicle', 'per_group' ), true ) ) {
	$dgb_counts = array_merge(
		array(
			'units' => array(
				$view['units_label'] ?? __( 'Vehicles', 'digitum-bookings' ),
				'per_vehicle' === $view['mode']
					/* translators: %d: seats per vehicle. */
					? sprintf( _n( '%d seat each', '%d seats each', $dgb_seats, 'digitum-bookings' ), $dgb_seats )
					/* translators: %d: guests per car. */
					: sprintf( _n( 'up to %d guest each', 'up to %d guests each', $dgb_seats, 'digitum-bookings' ), $dgb_seats ),
				1,
				1,
				50,
			),
		),
		$dgb_counts
	);
}
// Per-vehicle tours are priced per vehicle: the guest only picks how many, and persons follow from the seats.
$dgb_ask = ! $dgb_guests || $dgb_guests->ask;
if ( ! $dgb_ask ) {
	$dgb_counts = array_intersect_key( $dgb_counts, array( 'units' => true ) );
}
$dgb_has_pickup = 'none' !== $view['policy'] || ! empty( $view['point'] );
?>
<?php
$dgb_display = $view['display'] ?? 'inline';
$dgb_classes = 'dgb-w' . ( 'inline' !== $dgb_display ? ' is-modal' : '' ) . ( 'hidden' === $dgb_display ? ' is-hidden' : '' );
?>
<section class="<?php echo esc_attr( $dgb_classes ); ?>" id="<?php echo esc_attr( $dgb_id ); ?>" data-dgb-widget data-dgb-product="<?php echo esc_attr( (string) $view['product_id'] ); ?>" aria-labelledby="<?php echo esc_attr( $dgb_id ); ?>-title" style="--dgb-accent: <?php echo esc_attr( $view['accent'] ); ?>">
	<style>
		.dgb-w{--dgb-accent:#B45309}.dgb-sticky,.dgb-teaser{display:none}.dgb-cal-grid{min-height:300px}.dgb-sessions{min-height:72px}
		@media (max-width:781px){.dgb-teaser{display:flex}.dgb-w .dgb-panel{display:none}.dgb-w .dgb-panel.is-open{display:flex}.dgb-sticky{display:flex}}
		.dgb-w.is-modal .dgb-teaser{display:flex}.dgb-w.is-modal .dgb-panel{display:none}.dgb-w.is-modal .dgb-panel.is-open{display:flex}.dgb-w.is-hidden .dgb-teaser{display:none}html.dgb-modal-open .dgb-sticky{display:none}
	</style>
	<script type="application/json" data-dgb-config><?php echo wp_json_encode( $view['script'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE ); ?></script>

	<div class="dgb-teaser">
		<p class="dgb-teaser-price">
			<?php if ( '' !== $view['from'] && ! $dgb_enquiry ) : ?>
				<span><?php esc_html_e( 'From', 'digitum-bookings' ); ?></span> <strong><?php echo esc_html( $view['from'] ); ?></strong><?php echo $view['from_second'] ?? ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in SecondCurrency::html(). ?> <span><?php echo esc_html( $view['basis'] ); ?></span>
			<?php else : ?>
				<strong><?php esc_html_e( 'Price on request', 'digitum-bookings' ); ?></strong>
			<?php endif; ?>
		</p>
		<button type="button" class="dgb-btn dgb-btn-primary" data-dgb-open aria-controls="<?php echo esc_attr( $dgb_id ); ?>-panel"><?php echo $dgb_enquiry ? esc_html__( 'Request a quote', 'digitum-bookings' ) : esc_html__( 'Book now', 'digitum-bookings' ); ?></button>
	</div>

	<div class="dgb-panel" id="<?php echo esc_attr( $dgb_id ); ?>-panel" data-dgb-panel>
		<div class="dgb-head">
			<?php // The title labels the form (aria-labelledby of the section and the modal); it is not a page heading. ?>
			<<?php echo esc_html( $dgb_title_tag ); ?> class="dgb-title" id="<?php echo esc_attr( $dgb_id ); ?>-title" tabindex="-1"><?php echo $dgb_enquiry ? esc_html__( 'Request a quote', 'digitum-bookings' ) : esc_html( $view['heading'] ?? __( 'Book this tour', 'digitum-bookings' ) ); ?></<?php echo esc_html( $dgb_title_tag ); ?>>
			<p class="dgb-from">
				<?php if ( '' !== $view['from'] && ! $dgb_enquiry ) : ?>
					<?php esc_html_e( 'From', 'digitum-bookings' ); ?> <strong><?php echo esc_html( $view['from'] ); ?></strong><?php echo $view['from_second'] ?? ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in SecondCurrency::html(). ?> <?php echo esc_html( $view['basis'] ); ?>
				<?php else : ?>
					<strong><?php esc_html_e( 'Price on request', 'digitum-bookings' ); ?></strong>
				<?php endif; ?>
			</p>
			<p class="dgb-progress" data-dgb-progress aria-live="polite"></p>
			<button type="button" class="dgb-close" data-dgb-close aria-label="<?php esc_attr_e( 'Close booking', 'digitum-bookings' ); ?>">×</button>
		</div>

		<form class="dgb-form" data-dgb-form novalidate>
			<div class="dgb-body" data-dgb-body>
				<fieldset class="dgb-step" data-step="trip" data-name="<?php esc_attr_e( 'Your trip', 'digitum-bookings' ); ?>">
					<legend class="dgb-legend" tabindex="-1"><span class="dgb-num">1</span> <?php esc_html_e( 'Your trip', 'digitum-bookings' ); ?></legend>

					<?php if ( $view['variants'] ) : ?>
						<div class="dgb-group" role="radiogroup" aria-labelledby="<?php echo esc_attr( $dgb_id ); ?>-opt-label">
							<p class="dgb-label" id="<?php echo esc_attr( $dgb_id ); ?>-opt-label"><?php esc_html_e( 'Option', 'digitum-bookings' ); ?></p>
							<div class="dgb-options">
								<?php foreach ( $view['variants'] as $dgb_variant ) : ?>
									<label class="dgb-card">
										<input type="radio" name="variant_id" value="<?php echo esc_attr( (string) $dgb_variant['id'] ); ?>" <?php checked( 1 === count( $view['variants'] ) ); ?>>
										<span class="dgb-card-body">
											<span class="dgb-card-title"><?php echo esc_html( $dgb_variant['label'] ); ?></span>
											<?php if ( ! $dgb_enquiry && null !== $dgb_variant['price'] ) : ?>
												<span class="dgb-card-meta">
													<?php if ( $dgb_variant['compareAt'] ) : ?>
														<s><?php echo esc_html( \Digitum\Bookings\Frontend\Format::money( $dgb_variant['compareAt'], $view['currency'] ) ); ?></s>
													<?php endif; ?>
													<?php echo esc_html( \Digitum\Bookings\Frontend\Format::money( $dgb_variant['price'], $view['currency'] ) ); ?>
												</span>
											<?php endif; ?>
										</span>
									</label>
								<?php endforeach; ?>
							</div>
							<p class="dgb-field-error" data-dgb-error="variant" hidden></p>
						</div>
					<?php endif; ?>

					<div class="dgb-group">
						<p class="dgb-label" id="<?php echo esc_attr( $dgb_id ); ?>-date-label"><?php esc_html_e( 'Date', 'digitum-bookings' ); ?></p>
						<div class="dgb-cal" data-dgb-calendar>
							<div class="dgb-cal-head">
								<button type="button" class="dgb-icon-btn" data-dgb-prev aria-label="<?php esc_attr_e( 'Previous month', 'digitum-bookings' ); ?>">‹</button>
								<p class="dgb-cal-month" data-dgb-month aria-live="polite"></p>
								<button type="button" class="dgb-icon-btn" data-dgb-next-month aria-label="<?php esc_attr_e( 'Next month', 'digitum-bookings' ); ?>">›</button>
							</div>
							<div class="dgb-cal-grid" data-dgb-days role="group" aria-labelledby="<?php echo esc_attr( $dgb_id ); ?>-date-label"></div>
							<p class="dgb-cal-selected" data-dgb-selected aria-live="polite"></p>
						</div>
						<p class="dgb-field-error" data-dgb-error="date" hidden></p>
					</div>

					<div class="dgb-group">
						<p class="dgb-label" id="<?php echo esc_attr( $dgb_id ); ?>-session-label"><?php esc_html_e( 'Session', 'digitum-bookings' ); ?></p>
						<div class="dgb-sessions" data-dgb-sessions role="radiogroup" aria-labelledby="<?php echo esc_attr( $dgb_id ); ?>-session-label" aria-live="polite">
							<p class="dgb-hint"><?php esc_html_e( 'Choose a date to see the times.', 'digitum-bookings' ); ?></p>
						</div>
						<p class="dgb-field-error" data-dgb-error="session" hidden></p>
					</div>

					<div class="dgb-group" data-dgb-guests>
						<p class="dgb-label"><?php echo ! $dgb_ask ? esc_html( $view['units_label'] ?? __( 'Vehicles', 'digitum-bookings' ) ) : ( 'per_group' === $view['mode'] ? esc_html__( 'Vehicles and guests', 'digitum-bookings' ) : esc_html__( 'Guests', 'digitum-bookings' ) ); ?></p>
						<?php if ( ! $dgb_ask ) : ?>
							<input type="hidden" name="adults" value="<?php echo esc_attr( (string) max( 1, $dgb_seats ) ); ?>" data-dgb-seats="<?php echo esc_attr( (string) max( 1, $dgb_seats ) ); ?>">
						<?php endif; ?>
						<?php foreach ( $dgb_counts as $dgb_key => $dgb_count ) : ?>
							<div class="dgb-count">
								<label for="<?php echo esc_attr( $dgb_id . '-' . $dgb_key ); ?>">
									<span class="dgb-count-label"><?php echo esc_html( $dgb_count[0] ); ?></span>
									<?php if ( '' !== $dgb_count[1] ) : ?>
										<span class="dgb-count-note"><?php echo esc_html( $dgb_count[1] ); ?></span>
									<?php endif; ?>
								</label>
								<div class="dgb-stepper">
									<button type="button" class="dgb-icon-btn" data-dgb-dec="<?php echo esc_attr( $dgb_key ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: Adults, Children… */ __( 'Fewer: %s', 'digitum-bookings' ), $dgb_count[0] ) ); ?>">−</button>
									<input type="number" inputmode="numeric" id="<?php echo esc_attr( $dgb_id . '-' . $dgb_key ); ?>" name="<?php echo esc_attr( $dgb_key ); ?>" value="<?php echo esc_attr( (string) $dgb_count[2] ); ?>" min="<?php echo esc_attr( (string) $dgb_count[3] ); ?>" max="<?php echo esc_attr( (string) $dgb_count[4] ); ?>">
									<button type="button" class="dgb-icon-btn" data-dgb-inc="<?php echo esc_attr( $dgb_key ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: Adults, Children… */ __( 'More: %s', 'digitum-bookings' ), $dgb_count[0] ) ); ?>">+</button>
								</div>
							</div>
						<?php endforeach; ?>
						<?php // The minimum age is the hint under Persons; without Persons it shows here. ?>
						<?php if ( ! $dgb_ask && $view['min_age'] > 0 ) : ?>
							<p class="dgb-hint"><?php echo esc_html( sprintf( /* translators: %d: minimum age. */ __( 'Riders must be %d or over.', 'digitum-bookings' ), $view['min_age'] ) ); ?></p>
						<?php endif; ?>
						<?php if ( $view['licence'] ) : ?>
							<p class="dgb-hint"><?php esc_html_e( 'The driver must show a driving licence.', 'digitum-bookings' ); ?></p>
						<?php endif; ?>
						<p class="dgb-field-error" data-dgb-error="guests" hidden></p>
					</div>

					<?php if ( $view['extras'] ) : ?>
						<div class="dgb-group" data-dgb-extras>
							<p class="dgb-label"><?php esc_html_e( 'Extras', 'digitum-bookings' ); ?></p>
							<?php foreach ( $view['extras'] as $dgb_extra ) : ?>
								<label class="dgb-check">
									<input type="checkbox" name="addons[]" value="<?php echo esc_attr( (string) $dgb_extra['id'] ); ?>" <?php checked( $dgb_extra['required'] ); ?> <?php disabled( $dgb_extra['required'] ); ?>>
									<span>
										<?php echo esc_html( $dgb_extra['label'] ); ?>
										<span class="dgb-card-meta">
											<?php
											if ( 'on_request' === $dgb_extra['type'] ) {
												esc_html_e( 'Price on request', 'digitum-bookings' );
											} elseif ( null !== $dgb_extra['price'] && (float) $dgb_extra['price'] > 0 ) {
												$dgb_per = array(
													'per_person'  => __( 'per person', 'digitum-bookings' ),
													'per_vehicle' => __( 'per vehicle', 'digitum-bookings' ),
												)[ $dgb_extra['type'] ] ?? '';
												echo esc_html( trim( '+ ' . \Digitum\Bookings\Frontend\Format::money( $dgb_extra['price'], $view['currency'] ) . ' ' . $dgb_per ) );
											}
											if ( $dgb_extra['required'] ) {
												echo ' · ' . esc_html__( 'included in every booking', 'digitum-bookings' );
											}
											?>
										</span>
									</span>
								</label>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>

					<?php if ( ! $dgb_enquiry ) : ?>
						<p class="dgb-live" data-dgb-live aria-live="polite"></p>
					<?php endif; ?>
				</fieldset>

				<fieldset class="dgb-step" data-step="details" data-name="<?php echo $dgb_has_pickup ? esc_attr__( 'Pickup and details', 'digitum-bookings' ) : esc_attr__( 'Your details', 'digitum-bookings' ); ?>">
					<legend class="dgb-legend" tabindex="-1"><span class="dgb-num">2</span> <?php echo $dgb_has_pickup ? esc_html__( 'Pickup and details', 'digitum-bookings' ) : esc_html__( 'Your details', 'digitum-bookings' ); ?></legend>

					<?php if ( $dgb_has_pickup ) : ?>
						<div class="dgb-group" data-dgb-pickup-group>
							<?php if ( 'none' !== $view['policy'] ) : ?>
								<?php if ( $view['meet'] ) : ?>
								<div class="dgb-options dgb-options-2" role="radiogroup" aria-label="<?php esc_attr_e( 'Pickup or meeting point', 'digitum-bookings' ); ?>">
									<label class="dgb-card">
										<input type="radio" name="pickup" value="0" <?php checked( ! $view['pickup_on'] ); ?>>
										<span class="dgb-card-body">
											<span class="dgb-card-title"><?php echo $view['point'] ? esc_html( sprintf( /* translators: %s: meeting point. */ __( 'Meet us at %s', 'digitum-bookings' ), $view['point']['name'] ) ) : esc_html__( 'Meet us at the meeting point', 'digitum-bookings' ); ?></span>
											<span class="dgb-card-meta"><?php esc_html_e( 'Free', 'digitum-bookings' ); ?></span>
										</span>
									</label>
									<label class="dgb-card">
										<input type="radio" name="pickup" value="1" <?php checked( $view['pickup_on'] ); ?>>
										<span class="dgb-card-body">
											<span class="dgb-card-title"><?php esc_html_e( 'Hotel pickup', 'digitum-bookings' ); ?></span>
											<span class="dgb-card-meta"><?php echo esc_html( $view['pickup_meta'] ); ?></span>
										</span>
									</label>
								</div>
								<?php else : ?>
									<?php // Pickup only: no meeting point choice, the guest chooses a pickup area. ?>
									<input type="hidden" name="pickup" value="1">
									<p class="dgb-label"><?php esc_html_e( 'Hotel pickup', 'digitum-bookings' ); ?> <span class="dgb-card-meta"><?php echo esc_html( $view['pickup_meta'] ); ?></span></p>
								<?php endif; ?>
								<div class="dgb-pickup" data-dgb-pickup-fields hidden>
									<div class="dgb-field">
										<label for="<?php echo esc_attr( $dgb_id ); ?>-zone"><?php esc_html_e( 'Pickup area', 'digitum-bookings' ); ?></label>
										<select id="<?php echo esc_attr( $dgb_id ); ?>-zone" name="zone_id">
											<option value=""><?php esc_html_e( 'Choose…', 'digitum-bookings' ); ?></option>
											<?php $dgb_first_zone = $view['meet'] ? 0 : (int) ( array_values( array_filter( $view['zones'], static fn( $z ) => $z['allowed'] ) )[0]['id'] ?? 0 ); ?>
											<?php foreach ( $view['zones'] as $dgb_zone ) : ?>
												<option value="<?php echo esc_attr( (string) $dgb_zone['id'] ); ?>" data-allowed="<?php echo $dgb_zone['allowed'] ? '1' : '0'; ?>" <?php selected( $dgb_first_zone, (int) $dgb_zone['id'] ); ?>><?php echo esc_html( $dgb_zone['name'] ); ?></option>
											<?php endforeach; ?>
										</select>
										<p class="dgb-field-error" data-dgb-error="zone" hidden></p>
									</div>
									<div class="dgb-zone-note" data-dgb-zone-note role="status" hidden></div>
									<div class="dgb-field" data-dgb-hotel>
										<label for="<?php echo esc_attr( $dgb_id ); ?>-hotel"><?php esc_html_e( 'Hotel or address', 'digitum-bookings' ); ?></label>
										<input type="text" id="<?php echo esc_attr( $dgb_id ); ?>-hotel" name="hotel" autocomplete="street-address" required>
										<p class="dgb-field-error" data-dgb-error="hotel" hidden></p>
									</div>
									<div class="dgb-field" data-dgb-hotel>
										<label for="<?php echo esc_attr( $dgb_id ); ?>-room"><?php esc_html_e( 'Room number (optional)', 'digitum-bookings' ); ?></label>
										<input type="text" id="<?php echo esc_attr( $dgb_id ); ?>-room" name="room">
									</div>
									<p class="dgb-hint" data-dgb-window></p>
								</div>
							<?php endif; ?>
							<?php if ( $view['point'] ) : ?>
								<div class="dgb-meet" data-dgb-meet>
									<p><strong><?php echo esc_html( $view['point']['name'] ); ?></strong></p>
									<?php if ( '' !== (string) $view['point']['address'] ) : ?>
										<p><?php echo esc_html( $view['point']['address'] ); ?></p>
									<?php endif; ?>
									<?php if ( '' !== (string) $view['point']['instructions'] ) : ?>
										<p><?php echo esc_html( $view['point']['instructions'] ); ?></p>
									<?php endif; ?>
									<?php if ( '' !== (string) $view['point']['map_url'] ) : ?>
										<p><a href="<?php echo esc_url( $view['point']['map_url'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Open in maps', 'digitum-bookings' ); ?></a></p>
									<?php endif; ?>
								</div>
							<?php endif; ?>
						</div>
					<?php endif; ?>

					<div class="dgb-group">
						<div class="dgb-field">
							<label for="<?php echo esc_attr( $dgb_id ); ?>-name"><?php esc_html_e( 'Full name', 'digitum-bookings' ); ?></label>
							<input type="text" id="<?php echo esc_attr( $dgb_id ); ?>-name" name="name" autocomplete="name" required>
							<p class="dgb-field-error" data-dgb-error="name" hidden></p>
						</div>
						<div class="dgb-field">
							<label for="<?php echo esc_attr( $dgb_id ); ?>-phone"><?php esc_html_e( 'Phone', 'digitum-bookings' ); ?></label>
							<div class="dgb-phone">
								<span class="dgb-phone-code">
									<span class="dgb-phone-plus" aria-hidden="true">+</span>
									<input type="text" name="phone_code" value="<?php echo esc_attr( $view['country_code'] ); ?>" aria-label="<?php esc_attr_e( 'Country code', 'digitum-bookings' ); ?>" autocomplete="tel-country-code" inputmode="numeric" maxlength="4" pattern="[0-9]*">
								</span>
								<input type="tel" id="<?php echo esc_attr( $dgb_id ); ?>-phone" name="phone" autocomplete="tel-national" inputmode="numeric" maxlength="15" required>
							</div>
							<p class="dgb-field-error" data-dgb-error="phone" hidden></p>
						</div>
						<div class="dgb-field">
							<label for="<?php echo esc_attr( $dgb_id ); ?>-email"><?php esc_html_e( 'Email', 'digitum-bookings' ); ?></label>
							<input type="email" id="<?php echo esc_attr( $dgb_id ); ?>-email" name="email" autocomplete="email" required aria-describedby="<?php echo esc_attr( $dgb_id ); ?>-email-hint">
							<p class="dgb-hint" id="<?php echo esc_attr( $dgb_id ); ?>-email-hint"><?php echo $dgb_enquiry ? esc_html__( 'We send the quote here.', 'digitum-bookings' ) : esc_html__( 'Your confirmation and receipt are sent here.', 'digitum-bookings' ); ?></p>
							<p class="dgb-field-error" data-dgb-error="email" hidden></p>
						</div>
						<div class="dgb-field">
							<label for="<?php echo esc_attr( $dgb_id ); ?>-nationality"><?php esc_html_e( 'Nationality (optional)', 'digitum-bookings' ); ?></label>
							<input type="text" id="<?php echo esc_attr( $dgb_id ); ?>-nationality" name="nationality" autocomplete="country-name">
						</div>
						<?php if ( $dgb_enquiry ) : ?>
							<div class="dgb-field">
								<label for="<?php echo esc_attr( $dgb_id ); ?>-requests"><?php esc_html_e( 'What are you planning?', 'digitum-bookings' ); ?></label>
								<textarea id="<?php echo esc_attr( $dgb_id ); ?>-requests" name="requests" rows="3"></textarea>
							</div>
						<?php else : ?>
							<details class="dgb-note-toggle" data-dgb-note>
								<summary><?php esc_html_e( 'Add a note', 'digitum-bookings' ); ?></summary>
								<div class="dgb-field">
									<label for="<?php echo esc_attr( $dgb_id ); ?>-requests"><?php esc_html_e( 'Special requests (optional)', 'digitum-bookings' ); ?></label>
									<textarea id="<?php echo esc_attr( $dgb_id ); ?>-requests" name="requests" rows="3"></textarea>
								</div>
							</details>
						<?php endif; ?>
					</div>
				</fieldset>

				<fieldset class="dgb-step" data-step="review" data-name="<?php echo $dgb_enquiry ? esc_attr__( 'Review and send', 'digitum-bookings' ) : esc_attr__( 'Review and confirm', 'digitum-bookings' ); ?>">
					<legend class="dgb-legend" tabindex="-1"><span class="dgb-num">3</span> <?php echo $dgb_enquiry ? esc_html__( 'Review and send', 'digitum-bookings' ) : esc_html__( 'Review and confirm', 'digitum-bookings' ); ?></legend>

					<dl class="dgb-review" data-dgb-review></dl>
					<div class="dgb-breakdown" data-dgb-breakdown aria-live="polite"<?php echo $dgb_enquiry ? ' hidden' : ''; ?>></div>
					<?php if ( $dgb_enquiry && '' !== $view['cancellation'] ) : ?>
						<p class="dgb-hint dgb-cancellation"><?php echo esc_html( $view['cancellation'] ); ?></p>
					<?php endif; ?>

					<?php if ( ! $dgb_enquiry ) : ?>
						<div class="dgb-group" data-dgb-payment>
							<?php if ( count( $view['methods'] ) > 1 ) : ?>
								<p class="dgb-label" id="<?php echo esc_attr( $dgb_id ); ?>-pay-label"><?php esc_html_e( 'Payment', 'digitum-bookings' ); ?></p>
								<div class="dgb-options dgb-options-1" role="radiogroup" aria-labelledby="<?php echo esc_attr( $dgb_id ); ?>-pay-label">
									<?php foreach ( $view['methods'] as $dgb_method ) : ?>
										<label class="dgb-card">
											<input type="radio" name="payment_method" value="<?php echo esc_attr( $dgb_method['id'] ); ?>">
											<span class="dgb-card-body">
												<span class="dgb-card-title"><?php echo esc_html( $dgb_method['label'] ); ?></span>
												<span class="dgb-card-meta" data-dgb-method-note="<?php echo esc_attr( $dgb_method['id'] ); ?>"><?php echo esc_html( $dgb_method['description'] ); ?></span>
											</span>
										</label>
									<?php endforeach; ?>
								</div>
							<?php elseif ( 1 === count( $view['methods'] ) ) : ?>
								<?php $dgb_only = $view['methods'][0]; ?>
								<input type="hidden" name="payment_method" value="<?php echo esc_attr( $dgb_only['id'] ); ?>">
								<?php if ( 'arrival' === $dgb_only['id'] ) : ?>
									<?php // One line, with the live total and where the guest pays (filled in by the script). ?>
									<p class="dgb-pay-only"><strong data-dgb-pay-line><?php esc_html_e( 'Pay on the day, cash or card. Nothing to pay now.', 'digitum-bookings' ); ?></strong></p>
								<?php else : ?>
									<p class="dgb-pay-only">
										<strong><?php echo esc_html( $dgb_only['label'] ); ?></strong>
										<span class="dgb-hint" data-dgb-method-note="<?php echo esc_attr( $dgb_only['id'] ); ?>"><?php echo esc_html( $dgb_only['description'] ); ?></span>
									</p>
								<?php endif; ?>
							<?php else : ?>
								<p class="dgb-hint"><?php esc_html_e( 'Online booking is not available right now. Please contact us.', 'digitum-bookings' ); ?></p>
							<?php endif; ?>
							<p class="dgb-field-error" data-dgb-error="payment_method" hidden></p>
						</div>
						<?php if ( '' !== $view['cancellation'] ) : ?>
							<p class="dgb-hint dgb-cancellation"><?php echo esc_html( $view['cancellation'] ); ?></p>
						<?php endif; ?>
						<?php if ( ! empty( $view['coupons'] ) ) : ?>
							<div class="dgb-field dgb-coupon">
								<label for="<?php echo esc_attr( $dgb_id ); ?>-coupon"><?php esc_html_e( 'Coupon code (optional)', 'digitum-bookings' ); ?></label>
								<div class="dgb-coupon-row">
									<input type="text" id="<?php echo esc_attr( $dgb_id ); ?>-coupon" name="coupon_entry" autocomplete="off" autocapitalize="characters" spellcheck="false" maxlength="50" aria-describedby="<?php echo esc_attr( $dgb_id ); ?>-coupon-status">
									<button type="button" class="dgb-btn dgb-btn-quiet" data-dgb-coupon><?php esc_html_e( 'Apply', 'digitum-bookings' ); ?></button>
								</div>
								<p class="dgb-hint" id="<?php echo esc_attr( $dgb_id ); ?>-coupon-status" data-dgb-coupon-status aria-live="polite"></p>
							</div>
						<?php endif; ?>
						<div class="dgb-options dgb-options-2" data-dgb-amount role="radiogroup" aria-label="<?php esc_attr_e( 'How much to pay now', 'digitum-bookings' ); ?>" hidden>
							<label class="dgb-card"><input type="radio" name="pay_deposit" value="0" checked> <span class="dgb-card-body"><span class="dgb-card-title"><?php esc_html_e( 'Full amount', 'digitum-bookings' ); ?></span><span class="dgb-card-meta" data-dgb-full-text></span></span></label>
							<label class="dgb-card"><input type="radio" name="pay_deposit" value="1"> <span class="dgb-card-body"><span class="dgb-card-title" data-dgb-deposit-title></span><span class="dgb-card-meta" data-dgb-deposit-text></span></span></label>
						</div>
					<?php endif; ?>

					<div class="dgb-group dgb-consent">
						<label class="dgb-check">
							<input type="checkbox" name="terms" value="1" required>
							<span>
								<?php if ( '' !== $view['terms_url'] ) : ?>
									<?php
									printf(
										/* translators: %s: link to the booking terms. */
										esc_html__( 'I accept the %s', 'digitum-bookings' ),
										'<a href="' . esc_url( $view['terms_url'] ) . '" target="_blank" rel="noopener">' . esc_html__( 'booking terms', 'digitum-bookings' ) . '</a>'
									);
									?>
								<?php else : ?>
									<?php esc_html_e( 'I accept the booking terms', 'digitum-bookings' ); ?>
								<?php endif; ?>
							</span>
						</label>
						<p class="dgb-field-error" data-dgb-error="terms" hidden></p>
						<label class="dgb-check"><input type="checkbox" name="marketing" value="1"> <span><?php esc_html_e( 'Send me offers and news (optional)', 'digitum-bookings' ); ?></span></label>
					</div>
					<div class="dgb-hp" aria-hidden="true">
						<label><?php esc_html_e( 'Leave this empty', 'digitum-bookings' ); ?> <input type="text" name="dgb_website" tabindex="-1" autocomplete="off"></label>
					</div>
					<?php if ( '' !== $view['turnstile'] ) : ?>
						<div class="cf-turnstile" data-sitekey="<?php echo esc_attr( $view['turnstile'] ); ?>" data-response-field-name="turnstile"></div>
					<?php endif; ?>
				</fieldset>

				<div class="dgb-errors" data-dgb-errors role="alert" tabindex="-1" hidden></div>
			</div>

			<div class="dgb-foot">
				<button type="button" class="dgb-btn dgb-btn-quiet" data-dgb-back hidden><?php esc_html_e( 'Back', 'digitum-bookings' ); ?></button>
				<button type="button" class="dgb-btn dgb-btn-primary" data-dgb-next hidden><?php esc_html_e( 'Continue', 'digitum-bookings' ); ?></button>
				<button type="submit" class="dgb-btn dgb-btn-primary dgb-submit" data-dgb-submit><?php echo $dgb_enquiry ? esc_html__( 'Request a quote', 'digitum-bookings' ) : esc_html__( 'Confirm booking', 'digitum-bookings' ); ?></button>
			</div>
		</form>
	</div>

	<div class="dgb-result" data-dgb-result></div>
	<noscript><p class="dgb-hint"><?php esc_html_e( 'Online booking needs JavaScript. Please enable it or contact us to book.', 'digitum-bookings' ); ?></p></noscript>

	<?php if ( $view['sticky'] ) : ?>
		<div class="dgb-sticky" data-dgb-sticky>
			<p class="dgb-teaser-price dgb-sticky-price">
				<?php if ( '' !== $view['from'] && ! $dgb_enquiry ) : ?>
					<span class="dgb-sticky-basis"><?php echo esc_html( $view['sticky_line'] ?? __( 'From', 'digitum-bookings' ) ); ?></span>
					<strong><?php echo esc_html( $view['from'] ); ?></strong><?php echo $view['from_second'] ?? ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in SecondCurrency::html(). ?>
				<?php else : ?>
					<strong><?php esc_html_e( 'Price on request', 'digitum-bookings' ); ?></strong>
				<?php endif; ?>
			</p>
			<div class="dgb-sticky-actions">
				<?php if ( '' !== ( $view['whatsapp'] ?? '' ) ) : ?>
					<a class="dgb-sticky-wa" href="<?php echo esc_url( 'https://wa.me/' . $view['whatsapp'] . '?text=' . rawurlencode( (string) $view['title'] ) ); ?>" target="_blank" rel="noopener" aria-label="<?php esc_attr_e( 'Ask on WhatsApp', 'digitum-bookings' ); ?>">
						<svg aria-hidden="true" width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm0 18.2a8.2 8.2 0 0 1-4.2-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2Zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8s-.4-.1-.6.1-.7.8-.8 1-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.3-.4.3-.4.7-1.3a.4.4 0 0 0 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.2 5.2 0 0 0 1.1 2.7 11.8 11.8 0 0 0 4.5 4c1.7.7 2.3.8 3.2.6a2.7 2.7 0 0 0 1.8-1.2 2.2 2.2 0 0 0 .1-1.3c0-.1-.2-.2-.5-.3Z"/></svg>
					</a>
				<?php endif; ?>
				<button type="button" class="dgb-btn dgb-btn-primary" data-dgb-open aria-controls="<?php echo esc_attr( $dgb_id ); ?>-panel"><?php echo $dgb_enquiry ? esc_html__( 'Request a quote', 'digitum-bookings' ) : esc_html__( 'Book now', 'digitum-bookings' ); ?></button>
			</div>
		</div>
	<?php endif; ?>
</section>
