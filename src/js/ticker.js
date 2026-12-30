/**
 * The ticker engine.
 *
 * The movement itself is CSS — one transform on the track, which keeps it on
 * the compositor. All this does is wire the pause control, because WCAG 2.2.2
 * asks for a mechanism that is always available, and `:hover` is not one: it
 * cannot be reached without first finding the thing that is moving.
 *
 * @since 1.5.0
 */

const PAUSED = 'data-loopkit-paused';

/**
 * Attach the pause control to a ticker root.
 *
 * @since 1.5.0
 *
 * @param {Element} root Carousel root element.
 * @return {{destroy: Function}} Handle matching the engine contract.
 */
export default function createTicker( root ) {
	const button = root.querySelector( '[data-loopkit-rotation]' );

	const toggle = () => {
		const paused = 'true' === root.getAttribute( PAUSED );

		root.setAttribute( PAUSED, paused ? 'false' : 'true' );

		// The label states what pressing it does next, which is the opposite
		// of the state it just entered.
		const label = paused
			? button.getAttribute( 'data-loopkit-label-pause' )
			: button.getAttribute( 'data-loopkit-label-play' );

		if ( label ) {
			button.setAttribute( 'aria-label', label );
		}
	};

	if ( button ) {
		root.setAttribute( PAUSED, 'false' );
		button.addEventListener( 'click', toggle );
	}

	root.setAttribute( 'data-loopkit-ready', 'true' );

	return {
		destroy() {
			if ( button ) {
				button.removeEventListener( 'click', toggle );
			}

			root.removeAttribute( PAUSED );
		},
	};
}
