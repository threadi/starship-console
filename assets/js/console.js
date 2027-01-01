/**
 * Starship Console – Console behavior on the front end.
 *
 * 1. Navigation: instead of dropdowns, the row of buttons is rearranged.
 *    Clicking a menu item with sub-items shows its sub-items as a new row,
 *    together with "Back" and the parent item as a link.
 *    Without JavaScript, the regular (black) submenus remain.
 * 2. Sounds: short signal tones on clicks on controls, generated in the
 *    browser (Web Audio API, no audio files). Can be switched off with a
 *    button that has the CSS class "starship-sound-toggle".
 * 3. Random numbers in elements with the CSS class "starship-random".
 * 4. Extras: stardate clock, red alert, "Computer, …" search, read aloud,
 *    bridge hum, status messages and easter eggs (warp jump, self-destruct).
 *
 * All features can be configured under Appearance → Starship Console.
 *
 * @package starship-console
 */

const STORAGE_KEY = 'starshipConsoleSound';
const reduceMotion = window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

/**
 * Settings from Appearance → Starship Console (passed from PHP as JSON).
 */
const CONFIG = ( () => {
	const defaults = {
		soundEnabled: true,
		soundDefault: 'on',
		volume: 40,
		delay: 110,
		navMode: 'rearrange',
		animation: true,
		randomNumbers: true,
		stardateClock: true,
		redAlert: true,
		computerSearch: true,
		readAloud: true,
		ambientHum: false,
		statusMessages: true,
		easterEggs: true,
		timezone: { name: '', offset: 0 },
		decimalPoint: '.',
		i18n: {
			back: 'Back',
			menu: 'Menu',
			soundOn: 'Sound: on',
			soundOff: 'Sound: off',
			stardate: 'Mission date %s',
			redAlert: 'Red alert',
			cancelAlert: 'Cancel alert',
			redAlertActive: 'Red alert! All hands to battle stations.',
			alertCancelled: 'Alert cancelled.',
			searchPlaceholder: 'Search the database …',
			computerSearch: 'Computer, search for …',
			working: 'Working …',
			readAloud: 'Computer, read the log',
			stopReading: 'Computer, stop',
			selfDestruct: 'Self-destruct in %d seconds',
			selfDestructCancel: 'Self-destruct sequence aborted.',
			engage: 'Light speed – go!',
			statusMessages: [],
		},
	};
	try {
		const el = document.getElementById( 'wp-script-module-data-starship-console-frontend' );
		const data = el ? JSON.parse( el.textContent ) : {};
		return { ...defaults, ...data, i18n: { ...defaults.i18n, ...( data.i18n || {} ) } };
	} catch ( e ) {
		return defaults;
	}
} )();
const animate = CONFIG.animation && ! reduceMotion;

/* ----------------------------------------------------------------- Sounds */

let audioCtx = null;

function soundEnabled() {
	if ( ! CONFIG.soundEnabled ) {
		return false;
	}
	// The visitor's own choice takes precedence over the default.
	let choice = null;
	try {
		choice = localStorage.getItem( STORAGE_KEY );
	} catch ( e ) {
		// Storage not available.
	}
	return ( choice || CONFIG.soundDefault ) !== 'off';
}

function setSoundEnabled( on ) {
	try {
		localStorage.setItem( STORAGE_KEY, on ? 'on' : 'off' );
	} catch ( e ) {
		// Storage not available: the choice only lasts until the next page load.
	}
}

/**
 * Play a sequence of short tones.
 *
 * @param {Array<[number, number]>} notes Pairs of frequency (Hz) and duration (ms).
 * @param {string}                  wave  Waveform of the oscillator.
 */
function play( notes, wave = 'sine' ) {
	if ( ! soundEnabled() ) {
		return;
	}
	try {
		audioCtx = audioCtx || new ( window.AudioContext || window.webkitAudioContext )();
		if ( audioCtx.state === 'suspended' ) {
			audioCtx.resume();
		}
		let t = audioCtx.currentTime;
		const peak = 0.0001 + 0.22 * ( CONFIG.volume / 100 );
		for ( const [ freq, ms ] of notes ) {
			const dur = ms / 1000;
			const osc = audioCtx.createOscillator();
			const gain = audioCtx.createGain();
			osc.type = wave;
			osc.frequency.setValueAtTime( freq, t );
			gain.gain.setValueAtTime( 0.0001, t );
			gain.gain.exponentialRampToValueAtTime( peak, t + 0.006 );
			gain.gain.exponentialRampToValueAtTime( 0.0001, t + dur );
			osc.connect( gain ).connect( audioCtx.destination );
			osc.start( t );
			osc.stop( t + dur + 0.02 );
			t += dur * 0.85;
		}
	} catch ( e ) {
		// No audio available – carry on silently.
	}
}

/**
 * Play a tone whose pitch glides, e.g. for the klaxon or the warp jump.
 *
 * @param {number} from    Start frequency (Hz).
 * @param {number} to      End frequency (Hz).
 * @param {number} ms      Duration of one glide (ms).
 * @param {number} repeats Number of glides.
 * @param {string} wave    Waveform of the oscillator.
 * @param {number} pause   Pause between the glides (ms).
 */
function sweep( from, to, ms, repeats = 1, wave = 'sawtooth', pause = 120 ) {
	if ( ! soundEnabled() ) {
		return;
	}
	try {
		audioCtx = audioCtx || new ( window.AudioContext || window.webkitAudioContext )();
		if ( audioCtx.state === 'suspended' ) {
			audioCtx.resume();
		}
		let t = audioCtx.currentTime;
		const peak = 0.0001 + 0.16 * ( CONFIG.volume / 100 );
		const dur = ms / 1000;
		for ( let i = 0; i < repeats; i++ ) {
			const osc = audioCtx.createOscillator();
			const gain = audioCtx.createGain();
			osc.type = wave;
			osc.frequency.setValueAtTime( from, t );
			osc.frequency.exponentialRampToValueAtTime( to, t + dur );
			gain.gain.setValueAtTime( 0.0001, t );
			gain.gain.exponentialRampToValueAtTime( peak, t + 0.03 );
			gain.gain.setValueAtTime( peak, t + dur - 0.05 );
			gain.gain.exponentialRampToValueAtTime( 0.0001, t + dur );
			osc.connect( gain ).connect( audioCtx.destination );
			osc.start( t );
			osc.stop( t + dur + 0.02 );
			t += dur + pause / 1000;
		}
	} catch ( e ) {
		// No audio available – carry on silently.
	}
}

const TONES = {
	nav: () => play( [ [ 1318, 55 ], [ 1760, 70 ] ] ),
	open: () => play( [ [ 880, 50 ], [ 1175, 50 ], [ 1568, 80 ] ], 'triangle' ),
	back: () => play( [ [ 1568, 50 ], [ 1175, 50 ], [ 880, 80 ] ], 'triangle' ),
	button: () => play( [ [ 1046, 80 ] ], 'triangle' ),
	link: () => play( [ [ 1568, 45 ] ] ),
	toggle: () => play( [ [ 660, 60 ], [ 990, 90 ] ], 'square' ),
	acknowledge: () => play( [ [ 1175, 50 ], [ 1568, 50 ], [ 2093, 90 ] ], 'triangle' ),
	klaxon: () => sweep( 420, 880, 520, 3 ),
	warp: () => sweep( 160, 1400, 1300, 1, 'sine' ),
};

const CONTROL_SELECTOR =
	'a[href], button, input[type="submit"], input[type="button"], input[type="reset"], input[type="checkbox"], input[type="radio"], select, summary, [role="button"]';

function toneFor( el ) {
	if ( el.closest( '.starship-sound-toggle, .starship-red-alert-toggle' ) ) {
		return null; // These buttons play their own tones.
	}
	if ( CONFIG.computerSearch && el.closest( 'form.wp-block-search' ) && el.matches( 'button, input[type="submit"]' ) ) {
		return null; // The search confirms with its own tone when the form is sent.
	}
	if ( el.closest( '.starship-nav' ) ) {
		return TONES.nav;
	}
	if ( el.matches( 'a[href]' ) && ! el.matches( '.wp-element-button, .wp-block-button__link' ) ) {
		return TONES.link;
	}
	return TONES.button;
}

/**
 * Check whether a link click leads to another page in this tab.
 *
 * @param {MouseEvent}        event Click event.
 * @param {HTMLAnchorElement} link  Clicked link.
 * @return {boolean} Whether the navigation should be delayed briefly.
 */
function isSameTabNavigation( event, link ) {
	if ( event.defaultPrevented || event.button !== 0 ) {
		return false;
	}
	if ( event.metaKey || event.ctrlKey || event.shiftKey || event.altKey ) {
		return false;
	}
	if ( link.target && link.target !== '_self' ) {
		return false;
	}
	if ( link.hasAttribute( 'download' ) ) {
		return false;
	}
	const url = new URL( link.href, window.location.href );
	if ( ! /^https?:$/.test( url.protocol ) ) {
		return false;
	}
	const samePage = url.origin === location.origin && url.pathname === location.pathname && url.search === location.search;
	return ! ( samePage && url.hash );
}

/**
 * Play the tone and delay the page change a little,
 * so that the tone is not cut off.
 *
 * @param {MouseEvent}        event Click event.
 * @param {HTMLAnchorElement} link  Clicked link.
 * @param {Function}          tone  Tone function.
 */
function playAndFollow( event, link, tone ) {
	tone();
	if ( CONFIG.delay > 0 && soundEnabled() && isSameTabNavigation( event, link ) ) {
		event.preventDefault();
		window.setTimeout( () => {
			window.location.href = link.href;
		}, CONFIG.delay );
	}
}

document.addEventListener( 'click', ( event ) => {
	// The rearranged navigation plays its own tones. composedPath() also works
	// if the row of buttons has already been replaced during the click.
	if ( event.composedPath().some( ( node ) => node.classList?.contains( 'starship-nav-row' ) ) ) {
		return;
	}
	const el = event.target.closest( CONTROL_SELECTOR );
	if ( ! el ) {
		return;
	}
	const tone = toneFor( el );
	if ( ! tone ) {
		return;
	}
	if ( el.matches( 'a[href]' ) ) {
		playAndFollow( event, el, tone );
	} else {
		tone();
	}
} );

function initSoundToggles() {
	document.querySelectorAll( '.starship-sound-toggle' ).forEach( ( wrapper ) => {
		const control = wrapper.matches( 'button, a' ) ? wrapper : wrapper.querySelector( 'button, a' );
		if ( ! control ) {
			return;
		}
		const render = () => {
			const on = soundEnabled();
			control.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
			control.textContent = on ? CONFIG.i18n.soundOn : CONFIG.i18n.soundOff;
		};
		if ( control.tagName === 'A' && ! control.hasAttribute( 'href' ) ) {
			control.setAttribute( 'role', 'button' );
			control.tabIndex = 0;
		}
		control.addEventListener( 'click', ( event ) => {
			event.preventDefault();
			setSoundEnabled( ! soundEnabled() );
			render();
			TONES.toggle();
			if ( soundEnabled() ) {
				startHum();
			} else {
				stopHum();
			}
		} );
		render();
	} );
}

/* ------------------------------------------------------------- Navigation */

/**
 * Read the menu structure from the HTML generated by the Navigation block.
 *
 * @param {Element} list <ul> of the Navigation block.
 * @return {Array<Object>} Menu items with label, href, current, children.
 */
function readItems( list ) {
	const items = [];
	for ( const li of list.children ) {
		if ( li.tagName === 'UL' ) {
			// Wrapper such as the page list (<ul class="wp-block-page-list">).
			items.push( ...readItems( li ) );
			continue;
		}
		if ( li.tagName !== 'LI' ) {
			continue;
		}
		const link = li.querySelector( ':scope > .wp-block-navigation-item__content' );
		const sub = li.querySelector( ':scope > ul' );
		if ( ! link ) {
			// Wrapper without its own link (e.g. page list): take over its content.
			if ( sub ) {
				items.push( ...readItems( sub ) );
			}
			continue;
		}
		const labelEl = link.querySelector( '.wp-block-navigation-item__label' ) || link;
		items.push( {
			label: labelEl.textContent.trim(),
			href: link.getAttribute( 'href' ),
			current: li.classList.contains( 'current-menu-item' ) || link.getAttribute( 'aria-current' ) === 'page',
			children: sub ? readItems( sub ) : [],
		} );
	}
	return items;
}

/**
 * Find the path (parent items) to the current menu item.
 *
 * @param {Array<Object>} items Menu items.
 * @param {Array<Object>} path  Path so far.
 * @return {Array<Object>|null} Path of parent items or null.
 */
function findCurrentPath( items, path = [] ) {
	for ( const item of items ) {
		if ( item.current ) {
			return path;
		}
		if ( item.children.length ) {
			const found = findCurrentPath( item.children, [ ...path, item ] );
			if ( found ) {
				return found;
			}
		}
	}
	return null;
}

function initNavigation( nav ) {
	const original = nav.querySelector( 'ul.wp-block-navigation__container' );
	if ( ! original ) {
		return;
	}
	const tree = readItems( original );
	if ( ! tree.some( ( item ) => item.children.length ) ) {
		return; // No sub-items: nothing to do.
	}

	const row = document.createElement( 'ul' );
	row.className = original.className + ' starship-nav-row';
	row.setAttribute( 'aria-label', original.getAttribute( 'aria-label' ) || CONFIG.i18n.menu );
	original.hidden = true;
	original.after( row );
	nav.classList.add( 'starship-js' );

	const stack = findCurrentPath( tree ) || [];

	const pill = ( className, inner, index ) => {
		const li = document.createElement( 'li' );
		li.className = 'wp-block-navigation-item ' + className;
		li.style.setProperty( '--starship-i', index );
		li.append( inner );
		return li;
	};

	const linkEl = ( item ) => {
		const a = document.createElement( 'a' );
		a.className = 'wp-block-navigation-item__content';
		a.href = item.href || '#';
		a.textContent = item.label;
		if ( item.current ) {
			a.setAttribute( 'aria-current', 'page' );
		}
		a.addEventListener( 'click', ( event ) => playAndFollow( event, a, TONES.nav ) );
		return a;
	};

	const render = ( focusFirst = false, withAnimation = true ) => {
		const level = stack.length ? stack[ stack.length - 1 ].children : tree;
		const parent = stack[ stack.length - 1 ];
		const nodes = [];
		let i = 0;

		if ( parent ) {
			const back = document.createElement( 'button' );
			back.type = 'button';
			back.className = 'wp-block-navigation-item__content';
			back.textContent = CONFIG.i18n.back;
			back.addEventListener( 'click', () => {
				stack.pop();
				TONES.back();
				render( true );
			} );
			nodes.push( pill( 'starship-back', back, i++ ) );
			nodes.push( pill( 'starship-parent' + ( parent.current ? ' current-menu-item' : '' ), linkEl( parent ), i++ ) );
		}

		for ( const item of level ) {
			if ( item.children.length ) {
				const btn = document.createElement( 'button' );
				btn.type = 'button';
				btn.className = 'wp-block-navigation-item__content';
				btn.textContent = item.label;
				btn.setAttribute( 'aria-expanded', 'false' );
				btn.addEventListener( 'click', () => {
					stack.push( item );
					TONES.open();
					render( true );
				} );
				nodes.push( pill( 'starship-has-sub', btn, i++ ) );
			} else {
				nodes.push( pill( item.current ? 'current-menu-item' : '', linkEl( item ), i++ ) );
			}
		}

		row.replaceChildren( ...nodes );
		row.classList.toggle( 'is-sublevel', !! parent );
		row.classList.remove( 'is-animating' );
		if ( withAnimation && animate ) {
			void row.offsetWidth; // Restart the animation.
			row.classList.add( 'is-animating' );
		}
		if ( focusFirst ) {
			row.querySelector( '.wp-block-navigation-item__content' )?.focus();
		}
	};

	row.addEventListener( 'keydown', ( event ) => {
		if ( event.key === 'Escape' && stack.length ) {
			stack.pop();
			TONES.back();
			render( true );
		}
	} );

	render( false, false );
}

/* ---------------------------------------------------------------- Helpers */

/**
 * Return the control (button or link) of a block with a CSS class, e.g. a Button block.
 *
 * @param {Element} wrapper Element with the CSS class.
 * @return {HTMLElement|null} The control.
 */
function controlOf( wrapper ) {
	const control = wrapper.matches( 'button, a' ) ? wrapper : wrapper.querySelector( 'button, a' );
	if ( control && control.tagName === 'A' && ! control.hasAttribute( 'href' ) ) {
		control.setAttribute( 'role', 'button' );
		control.tabIndex = 0;
	}
	return control;
}

/**
 * Tell screen readers about a change (live region, visually hidden).
 *
 * @param {string} text The message.
 */
function announce( text ) {
	let region = document.getElementById( 'starship-announcer' );
	if ( ! region ) {
		region = document.createElement( 'div' );
		region.id = 'starship-announcer';
		region.className = 'starship-sr-only';
		region.setAttribute( 'aria-live', 'assertive' );
		document.body.append( region );
	}
	region.textContent = '';
	window.setTimeout( () => {
		region.textContent = text;
	}, 50 );
}

/* --------------------------------------------------------------- Stardate */

/**
 * Return the date parts in the time zone of the website.
 *
 * @param {Date} date The date.
 * @return {{year: number, month: number, day: number, hour: number, minute: number}} The parts.
 */
function siteDateParts( date ) {
	const tz = CONFIG.timezone || {};
	if ( tz.name ) {
		try {
			const parts = {};
			new Intl.DateTimeFormat( 'en-US', {
				timeZone: tz.name,
				year: 'numeric',
				month: 'numeric',
				day: 'numeric',
				hour: 'numeric',
				minute: 'numeric',
				hourCycle: 'h23',
			} )
				.formatToParts( date )
				.forEach( ( part ) => {
					parts[ part.type ] = Number( part.value );
				} );
			return { year: parts.year, month: parts.month, day: parts.day, hour: parts.hour % 24, minute: parts.minute };
		} catch ( e ) {
			// Unknown time zone: use the offset.
		}
	}
	const shifted = new Date( date.getTime() + ( tz.offset || 0 ) * 60000 );
	return {
		year: shifted.getUTCFullYear(),
		month: shifted.getUTCMonth() + 1,
		day: shifted.getUTCDate(),
		hour: shifted.getUTCHours(),
		minute: shifted.getUTCMinutes(),
	};
}

/**
 * Format a date as stardate, with the same formula as PHP (Site_Status::format_stardate()):
 * 1000 units per year, counted from 1970.
 *
 * @param {Date} date The date.
 * @return {string} The stardate, e.g. "23634.4".
 */
function formatStardate( date ) {
	const { year, month, day, hour, minute } = siteDateParts( date );
	const dayOfYear = ( Date.UTC( year, month - 1, day ) - Date.UTC( year, 0, 1 ) ) / 86400000;
	const days = ( year % 4 === 0 && year % 100 !== 0 ) || year % 400 === 0 ? 366 : 365;
	const progress = ( dayOfYear + ( hour * 60 + minute ) / 1440 ) / days;
	const stardate = ( year - 1970 ) * 1000 + Math.floor( progress * 10000 ) / 10;
	return stardate.toFixed( 1 ).replace( '.', CONFIG.decimalPoint || '.' );
}

function initStardateClock() {
	const clocks = document.querySelectorAll( '.starship-stardate-clock' );
	if ( ! CONFIG.stardateClock || ! clocks.length ) {
		return;
	}
	const update = () => {
		const text = CONFIG.i18n.stardate.replace( '%s', formatStardate( new Date() ) );
		clocks.forEach( ( clock ) => {
			if ( clock.textContent !== text ) {
				clock.textContent = text;
			}
		} );
	};
	update();
	window.setInterval( update, 30000 );
}

/* -------------------------------------------------------------- Red alert */

const RED_ALERT_SECONDS = 8;
let redAlertTimer = null;

/**
 * Return whether a red alert is active: from the button or from Site Health (set by PHP).
 *
 * @return {boolean} Whether a red alert is active.
 */
function redAlertActive() {
	return document.body.classList.contains( 'starship-red-alert' ) || document.body.classList.contains( 'starship-alert-red' );
}

/**
 * Show the state of the alert on all red alert buttons.
 */
function renderRedAlertButtons() {
	const on = redAlertActive();
	document.querySelectorAll( '.starship-red-alert-toggle' ).forEach( ( wrapper ) => {
		const control = controlOf( wrapper );
		if ( control ) {
			control.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
			control.textContent = on ? CONFIG.i18n.cancelAlert : CONFIG.i18n.redAlert;
		}
	} );
}

/**
 * Switch the red alert on (for a few seconds) or cancel every alert of the page,
 * including the alerts from the 404 page and from Site Health.
 *
 * @param {boolean} on Whether the red alert is switched on.
 */
function setRedAlert( on ) {
	window.clearTimeout( redAlertTimer );
	if ( on ) {
		document.body.classList.add( 'starship-red-alert' );
		announce( CONFIG.i18n.redAlertActive );
		TONES.klaxon();
		redAlertTimer = window.setTimeout( () => {
			document.body.classList.remove( 'starship-red-alert' );
			renderRedAlertButtons();
		}, RED_ALERT_SECONDS * 1000 );
	} else {
		document.body.classList.remove( 'starship-red-alert', 'starship-alert-red', 'starship-alert-yellow' );
		announce( CONFIG.i18n.alertCancelled );
		TONES.back();
	}
	renderRedAlertButtons();
}

function initRedAlert() {
	if ( ! CONFIG.redAlert ) {
		return;
	}
	document.querySelectorAll( '.starship-red-alert-toggle' ).forEach( ( wrapper ) => {
		const control = controlOf( wrapper );
		if ( control ) {
			control.addEventListener( 'click', ( event ) => {
				event.preventDefault();
				setRedAlert( ! redAlertActive() );
			} );
		}
	} );
	renderRedAlertButtons();
}

/* -------------------------------------------------------- Computer search */

function initComputerSearch() {
	if ( ! CONFIG.computerSearch ) {
		return;
	}
	document.querySelectorAll( 'form.wp-block-search' ).forEach( ( form ) => {
		const input = form.querySelector( 'input[type="search"]' );
		if ( input && ( ! input.placeholder || input.placeholder === CONFIG.i18n.searchPlaceholder ) ) {
			input.placeholder = CONFIG.i18n.computerSearch;
		}
		const button = form.querySelector( '.wp-block-search__button' );
		const label = button ? button.innerHTML : '';

		form.addEventListener( 'submit', ( event ) => {
			if ( form.dataset.starshipSending ) {
				return;
			}
			if ( button ) {
				button.classList.add( 'is-working' );
				if ( ! button.querySelector( 'svg' ) ) {
					button.textContent = CONFIG.i18n.working;
				}
			}
			TONES.acknowledge();
			if ( soundEnabled() && CONFIG.delay > 0 ) {
				event.preventDefault();
				form.dataset.starshipSending = '1';
				window.setTimeout( () => form.submit(), CONFIG.delay + 150 );
			}
		} );

		// Coming back with the back button: show the button as before.
		window.addEventListener( 'pageshow', () => {
			delete form.dataset.starshipSending;
			if ( button ) {
				button.classList.remove( 'is-working' );
				button.innerHTML = label;
			}
		} );
	} );
}

/* ------------------------------------------------------------- Read aloud */

/**
 * Split a text into parts of at most 200 characters at the end of sentences,
 * as some browsers stop reading long texts.
 *
 * @param {string} text The text.
 * @return {Array<string>} The parts.
 */
function splitIntoChunks( text ) {
	const sentences = text.replace( /\s+/g, ' ' ).match( /[^.!?…]+[.!?…]*\s*/g ) || [];
	const chunks = [];
	let current = '';
	for ( const sentence of sentences ) {
		if ( current && ( current + sentence ).length > 200 ) {
			chunks.push( current.trim() );
			current = '';
		}
		current += sentence;
	}
	if ( current.trim() ) {
		chunks.push( current.trim() );
	}
	return chunks;
}

/**
 * Return the text of the post to read: title and content, block by block, without the capital letters
 * of the CSS (some speech outputs spell words in capital letters). Headings and list items get a full
 * stop, so the voice pauses after them.
 *
 * @param {Element|Document} scope The element with title and content of the post.
 * @return {string} The text.
 */
function readableText( scope ) {
	const blocks = 'p, h1, h2, h3, h4, h5, h6, li, figcaption, pre, td, th';
	const parts = [];
	const title = scope.querySelector( '.wp-block-post-title' );
	if ( title ) {
		parts.push( title.textContent );
	}
	const content = scope.querySelector( '.wp-block-post-content' );
	if ( content ) {
		content.querySelectorAll( blocks ).forEach( ( element ) => {
			if ( ! element.querySelector( blocks ) ) {
				parts.push( element.textContent );
			}
		} );
	}
	return parts
		.map( ( part ) => part.replace( /\s+/g, ' ' ).trim() )
		.filter( ( part ) => part )
		.map( ( part ) => ( /[.!?…:]$/.test( part ) ? part : part + '.' ) )
		.join( ' ' );
}

/**
 * Return a voice installed on the device for the language of the page, if there is one.
 *
 * Some browsers (e.g. Chrome) also offer online voices of their vendor, which send the text to its servers.
 * They are never used.
 *
 * @param {SpeechSynthesis} synth The speech output.
 * @return {SpeechSynthesisVoice|null} The voice, or null if the device has none.
 */
function localVoice( synth ) {
	const voices = typeof synth.getVoices === 'function' ? synth.getVoices() : [];
	const lang = ( document.documentElement.lang || '' ).toLowerCase();
	const base = lang.split( '-' )[ 0 ];
	const local = voices.filter( ( voice ) => voice.localService );
	return (
		local.find( ( voice ) => voice.lang.toLowerCase() === lang ) ||
		local.find( ( voice ) => voice.lang.toLowerCase().split( '-' )[ 0 ] === base ) ||
		null
	);
}

function initReadAloud() {
	const wrappers = document.querySelectorAll( '.starship-read-aloud' );
	if ( ! wrappers.length ) {
		return;
	}
	const synth = window.speechSynthesis;
	if ( ! CONFIG.readAloud || ! synth || typeof window.SpeechSynthesisUtterance !== 'function' ) {
		// Without speech output there is nothing to press.
		wrappers.forEach( ( wrapper ) => wrapper.remove() );
		return;
	}

	let reading = false;
	const render = () => {
		// Without a voice of the device there is no button. Some browsers load their voices later (see below).
		const available = !! localVoice( synth );
		wrappers.forEach( ( wrapper ) => {
			wrapper.style.display = available ? '' : 'none';
			const control = controlOf( wrapper );
			if ( control ) {
				control.setAttribute( 'aria-pressed', reading ? 'true' : 'false' );
				control.textContent = reading ? CONFIG.i18n.stopReading : CONFIG.i18n.readAloud;
			}
		} );
	};
	const stop = () => {
		reading = false;
		synth.cancel();
		render();
	};

	wrappers.forEach( ( wrapper ) => {
		const control = controlOf( wrapper );
		if ( ! control ) {
			return;
		}
		control.addEventListener( 'click', ( event ) => {
			event.preventDefault();
			if ( reading ) {
				stop();
				return;
			}
			const voice = localVoice( synth );
			if ( ! voice ) {
				render();
				return;
			}
			const chunks = splitIntoChunks( readableText( wrapper.closest( 'main, article' ) || document ) );
			if ( ! chunks.length ) {
				return;
			}
			synth.cancel();
			reading = true;
			render();
			chunks.forEach( ( chunk, index ) => {
				const utterance = new window.SpeechSynthesisUtterance( chunk );
				utterance.lang = document.documentElement.lang || '';
				utterance.voice = voice;
				if ( index === chunks.length - 1 ) {
					utterance.onend = () => {
						reading = false;
						render();
					};
				}
				utterance.onerror = () => {
					reading = false;
					render();
				};
				synth.speak( utterance );
			} );
		} );
	} );
	render();
	synth.addEventListener?.( 'voiceschanged', render );
	window.addEventListener( 'pagehide', () => synth.cancel() );
}

/* ------------------------------------------------------------- Bridge hum */

let hum = null;

/**
 * Start the quiet hum of the bridge: filtered noise and a low tone, generated in the browser.
 * Browsers only allow audio after a click or key press, so it starts with the first one.
 */
function startHum() {
	if ( ! CONFIG.ambientHum || hum || ! soundEnabled() ) {
		return;
	}
	try {
		audioCtx = audioCtx || new ( window.AudioContext || window.webkitAudioContext )();
		if ( audioCtx.state === 'suspended' ) {
			audioCtx.resume();
		}
		const t = audioCtx.currentTime;

		// Brown noise: random steps, smoothed.
		const buffer = audioCtx.createBuffer( 1, audioCtx.sampleRate * 2, audioCtx.sampleRate );
		const data = buffer.getChannelData( 0 );
		let last = 0;
		for ( let i = 0; i < data.length; i++ ) {
			last = ( last + 0.02 * ( Math.random() * 2 - 1 ) ) / 1.02;
			data[ i ] = last * 3.5;
		}
		const noise = audioCtx.createBufferSource();
		noise.buffer = buffer;
		noise.loop = true;
		const filter = audioCtx.createBiquadFilter();
		filter.type = 'lowpass';
		filter.frequency.setValueAtTime( 160, t );

		const tone = audioCtx.createOscillator();
		tone.type = 'sine';
		tone.frequency.setValueAtTime( 58, t );
		const toneGain = audioCtx.createGain();
		toneGain.gain.setValueAtTime( 0.35, t );

		const master = audioCtx.createGain();
		master.gain.setValueAtTime( 0.0001, t );
		master.gain.exponentialRampToValueAtTime( 0.0001 + 0.12 * ( CONFIG.volume / 100 ), t + 2 );

		noise.connect( filter ).connect( master );
		tone.connect( toneGain ).connect( master );
		master.connect( audioCtx.destination );
		noise.start( t );
		tone.start( t );

		hum = {
			stop() {
				const now = audioCtx.currentTime;
				master.gain.cancelScheduledValues( now );
				master.gain.setValueAtTime( master.gain.value, now );
				master.gain.exponentialRampToValueAtTime( 0.0001, now + 0.4 );
				noise.stop( now + 0.45 );
				tone.stop( now + 0.45 );
			},
		};
	} catch ( e ) {
		hum = null;
	}
}

function stopHum() {
	if ( hum ) {
		hum.stop();
		hum = null;
	}
}

/* -------------------------------------------------------- Status messages */

function initStatusMessages() {
	const elements = document.querySelectorAll( '.starship-status-messages' );
	const messages = CONFIG.i18n.statusMessages || [];
	if ( ! CONFIG.statusMessages || ! elements.length || ! messages.length ) {
		return;
	}
	let index = Math.floor( Math.random() * messages.length );
	const show = () => {
		elements.forEach( ( element ) => {
			element.textContent = messages[ index % messages.length ];
			if ( ! reduceMotion ) {
				element.classList.remove( 'is-changing' );
				void element.offsetWidth; // Restart the animation.
				element.classList.add( 'is-changing' );
			}
		} );
	};
	show();
	window.setInterval( () => {
		index++;
		show();
	}, 6000 );
}

/* ------------------------------------------------------------ Easter eggs */

const KONAMI = [ 'ArrowUp', 'ArrowUp', 'ArrowDown', 'ArrowDown', 'ArrowLeft', 'ArrowRight', 'ArrowLeft', 'ArrowRight', 'b', 'a' ];
let konamiPosition = 0;

/**
 * Jump to light speed: stars streak past, with a rising tone.
 */
function warp() {
	if ( document.querySelector( '.starship-warp' ) ) {
		return;
	}
	TONES.warp();
	const overlay = document.createElement( 'div' );
	overlay.className = 'starship-warp';
	overlay.setAttribute( 'aria-hidden', 'true' );
	const label = document.createElement( 'p' );
	label.className = 'starship-warp__label';
	label.textContent = CONFIG.i18n.engage;

	let frame = 0;
	if ( ! reduceMotion ) {
		const canvas = document.createElement( 'canvas' );
		overlay.append( canvas );
		const context = canvas.getContext( '2d' );
		const stars = Array.from( { length: 260 }, () => ( { x: Math.random() * 2 - 1, y: Math.random() * 2 - 1, z: Math.random() } ) );
		const start = performance.now();
		const draw = ( now ) => {
			if ( ! context ) {
				return;
			}
			const width = ( canvas.width = window.innerWidth );
			const height = ( canvas.height = window.innerHeight );
			const elapsed = ( now - start ) / 1000;
			const speed = 0.004 + elapsed * elapsed * 0.03;
			context.fillStyle = '#000';
			context.fillRect( 0, 0, width, height );
			context.strokeStyle = '#d9ccf2';
			context.lineCap = 'round';
			for ( const star of stars ) {
				const previous = star.z;
				star.z -= speed;
				if ( star.z <= 0.01 ) {
					star.x = Math.random() * 2 - 1;
					star.y = Math.random() * 2 - 1;
					star.z = 1;
					continue;
				}
				const scale = Math.min( width, height ) / 2;
				context.lineWidth = Math.max( 0.5, ( 1 - star.z ) * 3 );
				context.beginPath();
				context.moveTo( width / 2 + ( star.x / previous ) * scale, height / 2 + ( star.y / previous ) * scale );
				context.lineTo( width / 2 + ( star.x / star.z ) * scale, height / 2 + ( star.y / star.z ) * scale );
				context.stroke();
			}
			frame = window.requestAnimationFrame( draw );
		};
		frame = window.requestAnimationFrame( draw );
	}
	overlay.append( label );
	document.body.append( overlay );
	announce( CONFIG.i18n.engage );
	window.setTimeout( () => {
		window.cancelAnimationFrame( frame );
		overlay.remove();
	}, reduceMotion ? 1500 : 2400 );
}

function initEasterEggs() {
	if ( ! CONFIG.easterEggs ) {
		return;
	}

	document.addEventListener( 'keydown', ( event ) => {
		if ( event.target.closest?.( 'input, textarea, select, [contenteditable="true"]' ) ) {
			return;
		}
		// Modifier keys (e.g. Shift for a capital B) and held keys do not count.
		if ( event.repeat || [ 'Shift', 'Control', 'Alt', 'AltGraph', 'Meta', 'CapsLock' ].includes( event.key ) ) {
			return;
		}
		const key = event.key.length === 1 ? event.key.toLowerCase() : event.key;
		if ( key === KONAMI[ konamiPosition ] ) {
			konamiPosition++;
			if ( konamiPosition === KONAMI.length ) {
				konamiPosition = 0;
				warp();
			}
		} else {
			konamiPosition = key === KONAMI[ 0 ] ? 1 : 0;
		}
	} );

	document.querySelectorAll( '.starship-self-destruct' ).forEach( ( element ) => {
		let seconds = 10;
		const tick = () => {
			if ( seconds > 0 ) {
				element.textContent = CONFIG.i18n.selfDestruct.replace( '%d', String( seconds ) );
				seconds--;
				window.setTimeout( tick, 1000 );
			} else {
				element.textContent = CONFIG.i18n.selfDestructCancel;
				element.classList.add( 'is-aborted' );
			}
		};
		tick();
	} );
}

/* --------------------------------------------------------- Random numbers */

/**
 * Re-roll the digits in elements with the CSS class "starship-random".
 * Format and length stay the same. A leading panel number such as "03-"
 * is kept so that the panels keep their order.
 *
 * @param {Element} root Element with the class starship-random.
 */
function randomizeDigits( root ) {
	const walker = document.createTreeWalker( root, NodeFilter.SHOW_TEXT );
	let first = true;
	for ( let node = walker.nextNode(); node; node = walker.nextNode() ) {
		let text = node.nodeValue;
		let keep = '';
		if ( first ) {
			const prefix = text.match( /^\s*\d{1,2}-/ );
			if ( prefix ) {
				keep = prefix[ 0 ];
				text = text.slice( keep.length );
			}
			first = false;
		}
		node.nodeValue = keep + text.replace( /\d/g, () => String( Math.floor( Math.random() * 10 ) ) );
	}
}

function init() {
	if ( CONFIG.randomNumbers ) {
		document.querySelectorAll( '.starship-random' ).forEach( randomizeDigits );
	}
	if ( CONFIG.navMode === 'rearrange' ) {
		document.querySelectorAll( '.wp-block-navigation.starship-nav' ).forEach( initNavigation );
	}
	initSoundToggles();
	initStardateClock();
	initRedAlert();
	initComputerSearch();
	initReadAloud();
	initStatusMessages();
	initEasterEggs();

	// The bridge hum needs a click or key press before the browser allows audio.
	if ( CONFIG.ambientHum ) {
		document.addEventListener( 'pointerdown', startHum );
		document.addEventListener( 'keydown', startHum );
	}
}

if ( document.readyState === 'loading' ) {
	document.addEventListener( 'DOMContentLoaded', init );
} else {
	init();
}
