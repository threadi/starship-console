/**
 * Dates as stardate in the editor.
 *
 * On the website, PHP shows dates with the block style "Stardate" (or all dates, see the setting) as stardate
 * (app/Theme/Extras.php). The editor shows the dates itself, so this script does the same there: it reads the
 * attribute "datetime" of the date and replaces the visible text. The original text is kept, so it comes back
 * when the block style is removed.
 *
 * @package starship-console
 */
( function () {
	'use strict';

	const config = window.starshipConsoleStardate || {};
	const label = config.label || 'Stardate %s';
	const decimalPoint = config.decimalPoint || '.';
	const selector = config.all ? '.wp-block-post-date time[datetime]' : '.wp-block-post-date.is-style-lcars-stardate time[datetime]';

	/**
	 * Return the stardate of a date in the format "c" (local time of the website), with the formula of PHP:
	 * 1000 units per year, 1987 (the first season of TNG) starts at 41000.
	 *
	 * @param {string} iso The date, e.g. "2026-12-06T12:00:00+01:00".
	 * @return {string|null} The stardate, e.g. "80930.1", or null for unknown formats.
	 */
	function stardate( iso ) {
		const match = /^(\d{4})-(\d{2})-(\d{2})T(\d{2}):(\d{2})/.exec( iso || '' );
		if ( ! match ) {
			return null;
		}
		const [ year, month, day, hour, minute ] = match.slice( 1 ).map( Number );
		const dayOfYear = ( Date.UTC( year, month - 1, day ) - Date.UTC( year, 0, 1 ) ) / 86400000;
		const days = ( year % 4 === 0 && year % 100 !== 0 ) || year % 400 === 0 ? 366 : 365;
		const progress = ( dayOfYear + ( hour * 60 + minute ) / 1440 ) / days;
		const value = ( year - 1946 ) * 1000 + Math.floor( progress * 10000 ) / 10;
		return value.toFixed( 1 ).replace( '.', decimalPoint );
	}

	/**
	 * Return the element with the visible text of a date (a link inside the date, if any).
	 *
	 * @param {Element} time The date.
	 * @return {Element} The element.
	 */
	function textElement( time ) {
		return time.querySelector( 'a' ) || time;
	}

	/**
	 * Show the matching dates as stardate and give the others their text back.
	 */
	function apply() {
		document.querySelectorAll( selector ).forEach( ( time ) => {
			const value = stardate( time.getAttribute( 'datetime' ) );
			if ( ! value ) {
				return;
			}
			const text = label.replace( '%s', value );
			const element = textElement( time );
			if ( element.textContent !== text ) {
				time.dataset.lcarsOriginal = element.textContent;
				element.textContent = text;
			}
		} );

		document.querySelectorAll( 'time[data-lcars-original]' ).forEach( ( time ) => {
			if ( ! time.matches( selector ) ) {
				textElement( time ).textContent = time.dataset.lcarsOriginal;
				delete time.dataset.lcarsOriginal;
			}
		} );
	}

	let scheduled = false;
	const schedule = () => {
		if ( ! scheduled ) {
			scheduled = true;
			window.requestAnimationFrame( () => {
				scheduled = false;
				apply();
			} );
		}
	};

	// The editor builds the content of its frame after loading its scripts, so the whole document is observed
	// (not the body, which can be replaced).
	new window.MutationObserver( schedule ).observe( document, {
		childList: true,
		subtree: true,
		characterData: true,
		attributes: true,
		attributeFilter: [ 'class', 'datetime' ],
	} );
	schedule();
} )();
