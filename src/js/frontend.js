/**
 * LoopKit frontend entry point.
 *
 * Owns nothing but lifecycle: it finds carousel roots, initialises them lazily
 * once they approach the viewport, and tears them down cleanly so the Elementor
 * editor can re-render a widget without leaking instances.
 *
 * The carousel implementation itself registers here rather than being imported,
 * so the editor bridge and the frontend share one lifecycle.
 *
 * @since 1.0.0
 */

import '../scss/frontend.scss';

const ROOT_SELECTOR = '[data-loopkit-carousel]';
const COUNTDOWN_SELECTOR = '[data-loopkit-countdown]';
const ROOT_MARGIN = '200px';

/** @type {Map<string, Function>} Registered carousel factories, keyed by name. */
const factories = new Map();

/** @type {WeakMap<Element, object>} Live instances, keyed by their root element. */
const instances = new WeakMap();

/** @type {IntersectionObserver|null} */
let observer = null;

/**
 * Register a carousel implementation.
 *
 * @since 1.0.0
 *
 * @param {string}   name    Implementation name, matching `data-loopkit-carousel`.
 * @param {Function} factory Called with the root element; may return an object with `destroy()`.
 */
export function register( name, factory ) {
	factories.set( name, factory );
}

/**
 * Destroy the instance attached to a root element, if there is one.
 *
 * @since 1.0.0
 *
 * @param {Element} root Carousel root element.
 */
export function destroy( root ) {
	const instance = instances.get( root );

	if ( instance && typeof instance.destroy === 'function' ) {
		instance.destroy();
	}

	// The observer holds its targets strongly, so a root torn down before it
	// ever intersected would stay in the target list for the life of the page.
	// Every editor control change leaked one detached subtree. @since 1.4.2
	if ( observer ) {
		observer.unobserve( root );
	}

	instances.delete( root );
	root.removeAttribute( 'data-loopkit-ready' );
}

/**
 * Initialise a single carousel root immediately.
 *
 * @since 1.0.0
 *
 * @param {Element} root Carousel root element.
 */
function init( root ) {
	const factory = factories.get( root.dataset.loopkitCarousel );

	if ( ! factory ) {
		return;
	}

	destroy( root );

	const instance = factory( root );

	if ( ! instance ) {
		return;
	}

	instances.set( root, instance );

	// An implementation that loads code on demand reports readiness itself, so
	// the ready flag never runs ahead of the carousel actually working.
	if ( ! instance.ready || typeof instance.ready.then !== 'function' ) {
		root.setAttribute( 'data-loopkit-ready', 'true' );
	}
}

/**
 * The shared IntersectionObserver, created on first use.
 *
 * @since 1.0.0
 *
 * @return {IntersectionObserver|null} Observer, or null where unsupported.
 */
function getObserver() {
	if ( observer || ! window.IntersectionObserver ) {
		return observer;
	}

	observer = new window.IntersectionObserver(
		( entries ) => {
			entries.forEach( ( entry ) => {
				if ( ! entry.isIntersecting ) {
					return;
				}

				observer.unobserve( entry.target );
				init( entry.target );
			} );
		},
		{ rootMargin: ROOT_MARGIN }
	);

	return observer;
}

/**
 * Find and prepare every carousel inside a scope.
 *
 * Safe to call repeatedly: roots that are already initialised are skipped.
 *
 * @since 1.0.0
 *
 * @param {Document|Element} scope Element or document to search. Defaults to the document.
 */
export function boot( scope = document ) {
	const roots = scope.querySelectorAll( ROOT_SELECTOR );
	const lazy = getObserver();

	roots.forEach( ( root ) => {
		if ( instances.has( root ) ) {
			return;
		}

		if ( lazy ) {
			lazy.observe( root );
		} else {
			init( root );
		}
	} );

	bootCountdowns( scope );
}

/**
 * Start any sale countdowns in a scope, fetching the ticker the first time one
 * is found.
 *
 * Checked before importing rather than after, so a store with no scheduled sale
 * never requests the chunk at all. Countdowns are not deferred behind the
 * IntersectionObserver the carousels use: an out-of-date time is wrong whether
 * or not it is on screen, and the ticker costs one interval for the page.
 *
 * @since 1.3.0
 *
 * @param {Document|Element} scope Element or document to search.
 */
function bootCountdowns( scope ) {
	if ( ! scope.querySelector( COUNTDOWN_SELECTOR ) ) {
		return;
	}

	import( /* webpackChunkName: "loopkit-countdown" */ './countdown' )
		.then( ( { default: start } ) => start( scope ) )
		.catch( () => {
			// The chunk could not be fetched. Every countdown keeps the end
			// date the server rendered, which is still true — it simply does
			// not tick.
		} );
}

/**
 * Build a carousel, fetching the implementation the first time one is needed.
 *
 * Swiper is by far the heaviest thing LoopKit ships, and a visitor who never
 * scrolls to a carousel should never download it. Splitting it here rather than
 * inside carousel.js keeps Swiper's own modules statically imported, which is
 * what lets webpack drop the ones this plugin does not use.
 *
 * @since 1.0.0
 *
 * @param {Element} root Carousel root element.
 * @return {{ready: Promise, swiper: Object, destroy: Function}} A handle usable immediately.
 */
function createLazyCarousel( root ) {
	let inner = null;
	let cancelled = false;

	const ready = import(
		/* webpackChunkName: "loopkit-swiper" */ './carousel'
	)
		.then( ( { default: create } ) => {
			if ( ! cancelled ) {
				inner = create( root );

				/*
				 * Swiper's loop mode builds its duplicate slides here, after
				 * boot() has already collected the countdown nodes. Without
				 * this the clones keep the server-rendered date while the real
				 * slides tick, so one product shows two different times in the
				 * same carousel. boot() in countdown.js is idempotent, so a
				 * node already ticking is not added twice.
				 *
				 * @since 1.4.1
				 */
				bootCountdowns( root );
			}
		} )
		.catch( () => {
			// The chunk could not be fetched. The track is still a horizontal
			// scroller and every slide is reachable, so the carousel degrades
			// to something usable rather than vanishing.
			root.removeAttribute( 'data-loopkit-stagger' );
		} );

	return {
		ready,
		get swiper() {
			return inner ? inner.swiper : null;
		},
		destroy() {
			cancelled = true;

			if ( inner ) {
				inner.destroy();
				inner = null;
			}
		},
	};
}

register( 'swiper', createLazyCarousel );

/*
 * The ticker is CSS, so its engine only has to wire the pause control. It is
 * still a lazy chunk: a page with no ticker on it should not carry the code,
 * and the free build can never emit `data-loopkit-carousel="ticker"` because
 * the layout that does is registered by a Pro-only file.
 *
 * @since 1.5.0
 */
register( 'ticker', ( root ) => {
	let inner = null;
	let cancelled = false;

	const ready = import( /* webpackChunkName: "loopkit-ticker" */ './ticker' )
		.then( ( { default: create } ) => {
			if ( ! cancelled ) {
				inner = create( root );
			}
		} )
		.catch( () => {
			// The chunk could not be fetched. The CSS animation runs anyway;
			// what is lost is the pause button, so stop the movement rather
			// than leave motion no one can stop.
			root.setAttribute( 'data-loopkit-paused', 'true' );
		} );

	return {
		ready,
		destroy() {
			cancelled = true;

			if ( inner ) {
				inner.destroy();
			}
		},
	};
} );

const LoopKit = { register, boot, destroy, init };

window.LoopKit = LoopKit;

if ( 'loading' === document.readyState ) {
	document.addEventListener( 'DOMContentLoaded', () => boot() );
} else {
	boot();
}

/*
 * Carousels that arrive after the first paint.
 *
 * DOMContentLoaded was the only entry point until 1.4.2, so a LoopKit carousel
 * inside an Elementor Pro Loop Grid or Loop Carousel item fetched by Load More
 * or infinite scroll was never initialised: the markup sat there with the
 * viewport's overflow hidden, showing a clipped row with dead arrows.
 *
 * Elementor's init event is jQuery-triggered and unreachable from a native
 * listener, so this polls for the post-init marker the same way preview.js
 * does. boot() skips roots it has already built, so catching up is free.
 *
 * @since 1.4.2
 */
( function listenForLateCarousels( waited = 0 ) {
	const frontend = window.elementorFrontend;

	if ( frontend && frontend.hooks && frontend.elementsHandler ) {
		[ 'loopkit-product-carousel', 'loopkit-category-carousel' ].forEach(
			( type ) =>
				frontend.hooks.addAction(
					`frontend/element_ready/${ type }.default`,
					( $scope ) => $scope && $scope[ 0 ] && boot( $scope[ 0 ] )
				)
		);

		return;
	}

	// Elementor may simply not be on this page; stop after a few seconds.
	if ( waited < 5000 ) {
		window.setTimeout( () => listenForLateCarousels( waited + 100 ), 100 );
	}
} )();

export default LoopKit;
