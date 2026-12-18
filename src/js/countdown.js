/**
 * Sale countdown ticker.
 *
 * Loaded on demand: a page without a scheduled sale never fetches this chunk.
 *
 * One interval drives every countdown on the page rather than one each, so a
 * carousel of twelve sale products costs a single timer. Nodes are dropped the
 * moment they leave the document, which is what makes the Elementor editor safe
 * — it replaces a widget's markup on every control change, and a per-node timer
 * would keep the old DOM alive.
 *
 * @since 1.3.0
 */

const NODE_SELECTOR = '[data-loopkit-countdown]';
const TICK_MS = 1000;
const SECONDS_PER = { day: 86400, hour: 3600, minute: 60 };

/** @type {Set<Element>} Countdowns currently ticking. */
const nodes = new Set();

/** @type {number|null} The single shared interval. */
let timer = null;

/**
 * Pad a number to two digits.
 *
 * @since 1.3.0
 *
 * @param {number} value Number to pad.
 * @return {string} Two-digit string.
 */
function pad( value ) {
	return value < 10 ? `0${ value }` : String( value );
}

/**
 * Format the time left, dropping units that have run out.
 *
 * Days are shown unpadded because "02d" reads as a stopwatch rather than a
 * date; everything below is padded so the line stops jittering as it counts.
 *
 * @since 1.3.0
 *
 * @param {number}   remaining Seconds left.
 * @param {string[]} units     Short labels for days, hours, minutes, seconds.
 * @return {string} Formatted countdown.
 */
export function format( remaining, units ) {
	const [ d = 'd', h = 'h', m = 'm', s = 's' ] = units;

	const days = Math.floor( remaining / SECONDS_PER.day );
	const hours = Math.floor(
		( remaining % SECONDS_PER.day ) / SECONDS_PER.hour
	);
	const minutes = Math.floor(
		( remaining % SECONDS_PER.hour ) / SECONDS_PER.minute
	);

	if ( days > 0 ) {
		return `${ days }${ d } ${ pad( hours ) }${ h } ${ pad(
			minutes
		) }${ m }`;
	}

	const seconds = Math.floor( remaining % SECONDS_PER.minute );

	if ( hours > 0 ) {
		return `${ hours }${ h } ${ pad( minutes ) }${ m } ${ pad(
			seconds
		) }${ s }`;
	}

	return `${ minutes }${ m } ${ pad( seconds ) }${ s }`;
}

/**
 * Seconds between now and a node's end time.
 *
 * @since 1.3.0
 *
 * @param {Element} node Countdown element.
 * @return {number} Seconds left, never below zero.
 */
function getRemaining( node ) {
	const ends = parseInt( node.dataset.loopkitCountdown, 10 );

	if ( ! Number.isFinite( ends ) ) {
		return 0;
	}

	return Math.max( 0, ends - Math.floor( Date.now() / 1000 ) );
}

/**
 * Write the current value into a node, or finish it.
 *
 * Only the visible span is touched. The hidden <time> beside it states the end
 * date once and must never be rewritten, or a screen reader would be read a new
 * value every second.
 *
 * @since 1.3.0
 *
 * @param {Element} node Countdown element.
 * @return {boolean} False once the node is finished with.
 */
function update( node ) {
	if ( ! node.isConnected ) {
		return false;
	}

	const value = node.querySelector( '.loopkit-card__countdown-value' );

	if ( ! value ) {
		return false;
	}

	const remaining = getRemaining( node );

	if ( remaining <= 0 ) {
		// The price is left exactly as the server rendered it. This runs on
		// cached pages, and a sale the server still believes in is not ours to
		// contradict with a strikethrough that may be wrong.
		value.textContent = node.dataset.loopkitCountdownEnded || '';
		node.setAttribute( 'data-loopkit-countdown-finished', 'true' );

		return false;
	}

	const units = ( node.dataset.loopkitCountdownUnits || 'd|h|m|s' ).split(
		'|'
	);

	value.textContent = format( remaining, units );

	return true;
}

/**
 * Run one tick across every live countdown, stopping when none are left.
 *
 * @since 1.3.0
 */
function tick() {
	nodes.forEach( ( node ) => {
		if ( ! update( node ) ) {
			nodes.delete( node );
		}
	} );

	if ( 0 === nodes.size ) {
		stop();
	}
}

/**
 * Stop the shared interval.
 *
 * @since 1.3.0
 */
export function stop() {
	if ( null !== timer ) {
		window.clearInterval( timer );
		timer = null;
	}
}

/**
 * Start ticking every countdown inside a scope.
 *
 * Safe to call repeatedly; a node already ticking is not added twice.
 *
 * @since 1.3.0
 *
 * @param {Document|Element} scope Element or document to search.
 */
export default function boot( scope = document ) {
	scope.querySelectorAll( NODE_SELECTOR ).forEach( ( node ) => {
		// Seed immediately so the static date is replaced on the first frame
		// rather than a second later.
		if ( update( node ) ) {
			nodes.add( node );
		}
	} );

	if ( nodes.size > 0 && null === timer ) {
		timer = window.setInterval( tick, TICK_MS );
	}
}
