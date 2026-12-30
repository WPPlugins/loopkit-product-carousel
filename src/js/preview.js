/**
 * LoopKit preview bridge.
 *
 * Runs inside the Elementor preview iframe, alongside the frontend bundle.
 *
 * Elementor replaces a widget's markup on every control change, which orphans
 * the Swiper instance attached to the old DOM. This listens for that swap and
 * rebuilds the carousel in place, so a control change never needs a reload.
 *
 * Registered directly rather than on `elementor/frontend/init`, because that
 * event is jQuery-triggered and unreachable from a native listener. Declaring
 * `elementor-frontend` as a script dependency guarantees `elementorFrontend`
 * already exists when this module runs, and hooks registered before init still
 * fire.
 *
 * @since 1.0.0
 */

/*
 * Both widget types. Only the product carousel was listed until 1.4.2, so the
 * Category Carousel was built once on first render and never rebuilt: every
 * control change replaced its markup and left an uninitialised, clipped row
 * for the rest of the editing session.
 *
 * @since 1.4.2
 */
const WIDGET_HOOKS = [
	'frontend/element_ready/loopkit-product-carousel.default',
	'frontend/element_ready/loopkit-category-carousel.default',
];

/**
 * Rebuild every carousel inside a freshly rendered widget.
 *
 * @since 1.0.0
 *
 * @param {Object} scope Elementor's jQuery-wrapped widget element.
 */
function onWidgetReady( scope ) {
	const element = scope && scope[ 0 ];

	if ( ! element || ! window.LoopKit ) {
		return;
	}

	element
		.querySelectorAll( '[data-loopkit-carousel]' )
		.forEach( ( root ) => window.LoopKit.destroy( root ) );

	window.LoopKit.boot( element );
}

const READY_POLL_MS = 50;
const READY_TIMEOUT_MS = 15000;

/**
 * Whether Elementor's frontend has finished initialising.
 *
 * `elementsHandler` only exists once init has run, and init is what rebuilds the
 * hook registry.
 *
 * @since 1.0.0
 *
 * @return {boolean} True when it is safe to subscribe.
 */
function isFrontendReady() {
	const frontend = window.elementorFrontend;

	return !! ( frontend && frontend.hooks && frontend.elementsHandler );
}

/**
 * Subscribe once Elementor is ready, then catch up on anything already drawn.
 *
 * Elementor rebuilds its hook registry during init, which silently discards
 * anything subscribed beforehand: the widget then re-renders on every control
 * change but the carousel is never rebuilt. Waiting for a post-init marker is
 * deterministic, where `elementor/frontend/init` is jQuery-triggered and
 * unreachable from a native listener.
 *
 * @since 1.0.0
 *
 * @param {number} waited Milliseconds spent waiting so far.
 */
function start( waited ) {
	if ( isFrontendReady() ) {
		WIDGET_HOOKS.forEach( ( hook ) =>
			window.elementorFrontend.hooks.addAction( hook, onWidgetReady )
		);

		// The first render may already have happened while we were waiting.
		if ( window.LoopKit ) {
			window.LoopKit.boot( document );
		}

		return;
	}

	if ( waited >= READY_TIMEOUT_MS ) {
		return;
	}

	window.setTimeout( () => start( waited + READY_POLL_MS ), READY_POLL_MS );
}

start( 0 );
