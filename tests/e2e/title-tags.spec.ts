import { test, expect, Page } from '@playwright/test';
import { e2e, tours, path } from './helpers';

/*
 * 0.9.9: widget titles are labels (p), not page headings. No heading from the plugin on a tour page with a booking
 * card and the hidden booking form (raw HTML and DOM), the titles look as in 0.9.8, the modal still focuses its title
 * and is named by it, and the dgb_title_tag filter gives a heading on purpose. At 390 and 1440 px.
 */

const site = `http://127.0.0.1:${ e2e.port }`;
const cookies = ( page: Page, values: Record< string, string > ) => page.context().addCookies( Object.entries( values ).map( ( [ name, value ] ) => ( { name, value, url: site } ) ) );
const HEADINGS = 'h1, h2, h3, h4, h5, h6';
const pluginHeadings = /<h[1-6][^>]*class="[^"]*dgb-/g;

// Size, line height, margins and colour as in 0.9.8 (set by the plugin); card weight and spacing are the card's own.
const LOOK = {
	card: /^20\.25px \| 700 \| 25\.3125px \| 0px \| 0px \| rgb\(28, 25, 23\) \| -0\.2025px \| none$/,
	modal: /^20px \| \d+ \| 25px \| 0px \| 2px \| rgb\(28, 25, 23\) \| .+ \| none$/,
};
const look = ( page: Page, selector: string ) =>
	page.locator( selector ).first().evaluate( ( n ) => {
		const c = getComputedStyle( n );
		return [ c.fontSize, c.fontWeight, c.lineHeight, c.marginTop, c.marginBottom, c.color, c.letterSpacing, c.textTransform ].join( ' | ' );
	} );
// What the theme gives an h2 in the title's place (font, weight, letter spacing): the titles were h2 in 0.9.8.
const asHeading = ( page: Page, selector: string ) =>
	page.locator( selector ).first().evaluate( ( n ) => {
		const h = document.createElement( 'h2' );
		h.textContent = 'x';
		n.parentElement!.appendChild( h );
		const a = getComputedStyle( n );
		const b = getComputedStyle( h );
		const out = { title: [ a.fontFamily, a.fontWeight, a.letterSpacing ], heading: [ b.fontFamily, b.fontWeight, b.letterSpacing ] };
		h.remove();
		return out;
	} );

test.describe( 'widget titles', () => {
	test.skip( ( { isMobile } ) => isMobile, 'viewports are set per test' );

	for ( const width of [ 390, 1440 ] ) {
		for ( const tour of [ 'buggy', 'newyear' ] ) {
			test( `${ tour }: no plugin headings, same look, modal named and focused by its title at ${ width } px`, async ( { page } ) => {
				await cookies( page, { dgb_test_card: '1' } );
				await page.setViewportSize( { width, height: 900 } );

				// Raw HTML (no JavaScript).
				const raw = await ( await page.request.get( site + path( tours[ tour ].url ) ) ).text();
				expect( raw.match( pluginHeadings ) || [] ).toEqual( [] );
				expect( raw ).toMatch( /<p class="dgb-bc-title" id="dgb-card-\d+-title">/ );
				expect( raw ).toMatch( /<p class="dgb-title" id="dgb-\d+-title" tabindex="-1">/ );

				// Rendered DOM.
				await page.goto( path( tours[ tour ].url ) );
				const card = page.locator( '[data-dgb-card]' );
				// The card script is ready (a click before it would only follow the link).
				await expect( card ).toHaveClass( /is-ready/ );
				await expect( card.locator( '.dgb-bc-title' ) ).toHaveText( 'newyear' === tour ? 'Book this tour' : 'Book this buggy' );
				await expect( page.locator( `[data-dgb-card] :is(${ HEADINGS }), [data-dgb-widget] :is(${ HEADINGS })` ) ).toHaveCount( 0 );
				expect( await look( page, '.dgb-bc-title' ) ).toMatch( LOOK.card );
				const cardFont = await asHeading( page, '.dgb-bc-title' );
				expect( cardFont.title[ 0 ] ).toBe( cardFont.heading[ 0 ] );

				// The modal, opened by a "Book now" link: focus moves to its title and the dialog is named by it. (From the
				// card with no date chosen the focus goes to the missing date instead, on purpose.)
				await page.locator( 'a[href="#book"]' ).first().click();
				const dialog = page.locator( '.dgb-portal.is-modal-open .dgb-panel.is-open' );
				const title = dialog.locator( '.dgb-title' );
				await expect( title ).toBeFocused();
				await expect( title ).toHaveText( 'newyear' === tour ? 'Request a quote' : 'Book this buggy' );
				const labelledBy = await dialog.getAttribute( 'aria-labelledby' );
				expect( labelledBy ).toBeTruthy();
				await expect( page.locator( `#${ labelledBy }` ) ).toHaveText( ( await title.textContent() ) || 'x' );
				await expect( dialog ).toHaveAccessibleName( ( await title.textContent() ) || 'x' );
				await expect( page.locator( `.dgb-portal :is(${ HEADINGS })` ) ).toHaveCount( 0 );
				expect( await look( page, '.dgb-portal.is-modal-open .dgb-title' ) ).toMatch( LOOK.modal );
				const modalFont = await asHeading( page, '.dgb-portal.is-modal-open .dgb-title' );
				expect( modalFont.title ).toEqual( modalFont.heading );
			} );
		}

		test( `the dgb_title_tag filter gives a heading on purpose; invalid values give p at ${ width } px`, async ( { page } ) => {
			await page.setViewportSize( { width, height: 900 } );
			await cookies( page, { dgb_test_card: '1', dgb_test_title_tag: 'h3' } );
			await page.goto( path( tours.newyear.url ) );
			await expect( page.locator( 'h3.dgb-bc-title' ) ).toHaveText( 'Book this tour' );
			await expect( page.locator( 'h3.dgb-title' ) ).toHaveCount( 1 );
			// Same look as a heading.
			expect( await look( page, '.dgb-bc-title' ) ).toMatch( LOOK.card );

			await cookies( page, { dgb_test_title_tag: 'marquee' } );
			await page.goto( path( tours.newyear.url ) );
			await expect( page.locator( 'p.dgb-bc-title' ) ).toHaveCount( 1 );
			await expect( page.locator( 'p.dgb-title' ) ).toHaveCount( 1 );
		} );
	}
} );
