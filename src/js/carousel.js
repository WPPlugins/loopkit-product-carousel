/**
 * The Swiper-backed carousel.
 *
 * Swiper handles movement. Everything a screen reader or a keyboard sees is
 * handled here, because Swiper's own accessibility module is switched off: it
 * and LoopKit would otherwise label the same elements twice, in conflicting
 * ways.
 *
 * @since 1.0.0
 */

import Swiper from 'swiper';
import {
	Autoplay,
	FreeMode,
	Keyboard,
	Navigation,
	Pagination,
} from 'swiper/modules';
import loadModules from './swiper/modules';

const REDUCED_MOTION = '(prefers-reduced-motion: reduce)';

const FOCUSABLE = [
	'a[href]',
	'button:not([disabled])',
	'input:not([disabled])',
	'select:not([disabled])',
	'textarea:not([disabled])',
	'[tabindex]:not([tabindex="-1"])',
].join( ',' );

/**
 * Whether the visitor has asked for reduced motion.
 *
 * @since 1.0.0
 *
 * @return {boolean} True when motion should be suppressed.
 */
function prefersReducedMotion() {
	return (
		typeof window.matchMedia === 'function' &&
		window.matchMedia( REDUCED_MOTION ).matches
	);
}

/**
 * Read the options a carousel was rendered with.
 *
 * @since 1.0.0
 *
 * @param {Element} root Carousel root element.
 * @return {Object} Swiper options, or an empty object when unreadable.
 */
function readOptions( root ) {
	try {
		return JSON.parse( root.dataset.loopkitOptions || '{}' );
	} catch ( error ) {
		return {};
	}
}

/**
 * Set or clear the `inert` attribute, whichever the browser understands.
 *
 * @since 1.0.0
 *
 * @param {Element} element Element to change.
 * @param {boolean} value   Whether the element should be inert.
 */
function setInert( element, value ) {
	if ( 'inert' in element ) {
		element.inert = value;

		return;
	}

	if ( value ) {
		element.setAttribute( 'inert', '' );
	} else {
		element.removeAttribute( 'inert' );
	}
}

/**
 * Move focus to the first focusable element that follows the carousel.
 *
 * Escape must leave the region entirely, so focus goes past it rather than to
 * its wrapper — landing on the wrapper would put the next Tab straight back
 * inside.
 *
 * @since 1.0.0
 *
 * @param {Element} root Carousel root element.
 */
function escapeRegion( root ) {
	const doc = root.ownerDocument;
	const candidates = Array.from( doc.querySelectorAll( FOCUSABLE ) );

	let lastInside = -1;

	candidates.forEach( ( element, index ) => {
		if ( root.contains( element ) ) {
			lastInside = index;
		}
	} );

	const next = candidates[ lastInside + 1 ];

	if ( next && ! root.contains( next ) ) {
		next.focus();

		return;
	}

	const active = doc.activeElement;

	if ( active && typeof active.blur === 'function' ) {
		active.blur();
	}
}

/**
 * Build a carousel on a rendered root element.
 *
 * @since 1.0.0
 *
 * @param {Element} root Element carrying `data-loopkit-carousel`.
 * @return {{destroy: Function}|null} The instance, or null if the markup is incomplete.
 */
export default function createCarousel( root ) {
	const viewport = root.querySelector( '.loopkit-carousel__viewport' );
	const track = root.querySelector( '.loopkit-carousel__track' );

	if ( ! viewport || ! track ) {
		return null;
	}

	const reduced = prefersReducedMotion();
	const options = readOptions( root );
	const rotation = root.querySelector( '[data-loopkit-rotation]' );
	const paginationEl = root.querySelector( '[data-loopkit-pagination]' );
	const thumbs = Array.from( root.querySelectorAll( '[data-loopkit-thumb]' ) );
	const prevEl = root.querySelector( '[data-loopkit-arrow="prev"]' );
	const nextEl = root.querySelector( '[data-loopkit-arrow="next"]' );
	// Read from the element: the editor config this used to come from is not
	// present on the public page, so every control ended up labelled in English.
	const bulletLabel =
		( paginationEl && paginationEl.dataset.loopkitBulletLabel ) ||
		'Show products %d';

	let swiper = null;
	const cleanups = [];

	/**
	 * Register a listener and remember how to remove it again.
	 *
	 * @since 1.0.0
	 *
	 * @param {EventTarget} target  Element to listen on.
	 * @param {string}      type    Event name.
	 * @param {Function}    handler Listener.
	 */
	const listen = ( target, type, handler ) => {
		if ( ! target ) {
			return;
		}

		target.addEventListener( type, handler );
		cleanups.push( () => target.removeEventListener( type, handler ) );
	};

	// A live region plus autoplay is a screen-reader firehose, so the region
	// only becomes polite once the visitor drives the carousel themselves.
	const goPolite = () => track.setAttribute( 'aria-live', 'polite' );

	// Whether a pagination dot holds focus. Cleared only when focus moves
	// somewhere real: a dot deleted by a redraw loses focus with no destination,
	// and that is exactly the case the flag exists to recover from.
	let bulletHasFocus = false;

	/**
	 * Mark every slide that is off screen as inert, so focus cannot land there.
	 *
	 * @since 1.0.0
	 *
	 * @param {Object} instance The Swiper instance.
	 */
	const syncSlides = ( instance ) => {
		instance.slides.forEach( ( slide ) => {
			setInert(
				slide,
				! slide.classList.contains( 'loopkit-carousel__slide--visible' )
			);
		} );
	};

	/**
	 * Keep `aria-current` truthful on the pagination buttons, and make the
	 * pagination a single Tab stop.
	 *
	 * Only the current dot is tabbable. A carousel of a hundred products has
	 * dozens of dots, and without this a keyboard user would tab through every
	 * one of them to get past the carousel. Arrow keys move between the dots.
	 *
	 * @since 1.0.0
	 *
	 * @param {Object} instance The Swiper instance.
	 */
	/*
	 * The thumbnail strip, when the server drew one.
	 *
	 * Swiper's pagination is off for this layout, so the active state is ours
	 * to keep. The buttons carry the bullet class, which means syncControls
	 * below then gives them `aria-current` and the roving tabindex without
	 * knowing they are thumbnails — one Tab stop for the strip, arrow keys
	 * within it, exactly as the dots behave.
	 *
	 * @since 1.5.0
	 *
	 * @param {Object} instance The Swiper instance.
	 */
	const syncThumbnails = ( instance ) => {
		if ( ! thumbs.length ) {
			return;
		}

		// realIndex rather than activeIndex, so a looping carousel highlights
		// the product rather than whichever duplicate is on screen.
		const current = instance.realIndex || 0;

		thumbs.forEach( ( thumb, index ) => {
			thumb.classList.toggle(
				'loopkit-carousel__bullet--active',
				index === current
			);
		} );
	};

	const syncControls = ( instance ) => {
		syncThumbnails( instance );

		if ( paginationEl ) {
			const bullets = Array.from(
				paginationEl.querySelectorAll( '.loopkit-carousel__bullet' )
			);
			const doc = root.ownerDocument;
			// Swiper replaces every dot when the number of stops changes, such as
			// when a phone rotates. If a dot had focus it has just been deleted and
			// focus has fallen to the page; put it back on the current dot.
			const focusLost =
				bulletHasFocus &&
				( ! doc.activeElement || doc.activeElement === doc.body );
			const current = Math.max(
				0,
				bullets.findIndex( ( bullet ) =>
					bullet.classList.contains(
						'loopkit-carousel__bullet--active'
					)
				)
			);

			bullets.forEach( ( bullet, index ) => {
				if ( index === current ) {
					bullet.setAttribute( 'aria-current', 'true' );
				} else {
					bullet.removeAttribute( 'aria-current' );
				}

				bullet.tabIndex = index === current ? 0 : -1;
			} );

			if ( focusLost && bullets[ current ] ) {
				bullets[ current ].focus();
			}
		}

		if ( prevEl ) {
			prevEl.toggleAttribute( 'aria-disabled', instance.isBeginning );
		}

		if ( nextEl ) {
			nextEl.toggleAttribute( 'aria-disabled', instance.isEnd );
		}
	};

	/**
	 * Toggle autoplay from the rotation control.
	 *
	 * @since 1.0.0
	 */
	const toggleRotation = () => {
		if ( ! swiper || ! swiper.autoplay ) {
			return;
		}

		const paused = rotation.getAttribute( 'aria-pressed' ) === 'true';

		if ( paused ) {
			swiper.autoplay.start();
			rotation.setAttribute( 'aria-pressed', 'false' );
			rotation.setAttribute(
				'aria-label',
				rotation.dataset.loopkitLabelPause
			);
			track.setAttribute( 'aria-live', 'off' );

			return;
		}

		swiper.autoplay.stop();
		rotation.setAttribute( 'aria-pressed', 'true' );
		rotation.setAttribute(
			'aria-label',
			rotation.dataset.loopkitLabelPlay
		);
		goPolite();
	};

	/**
	 * Leave the region on Escape, so the carousel is never a keyboard trap.
	 *
	 * @since 1.0.0
	 *
	 * @param {KeyboardEvent} event The key event.
	 */
	const onKeyDown = ( event ) => {
		if ( event.key === 'Escape' ) {
			event.stopPropagation();
			escapeRegion( root );
		}
	};

	/**
	 * Move between pagination dots with the arrow keys, Home and End.
	 *
	 * Focus and the carousel move together. The target dot is clicked rather
	 * than asking Swiper for a slide directly, so Swiper's own mapping from dot
	 * to slide still applies, and so does the click listener that makes the live
	 * region polite. Handled keys stop here, or Swiper's keyboard module would
	 * move the carousel a second time. Escape is left to bubble to the region.
	 *
	 * @since 1.0.0
	 *
	 * @param {KeyboardEvent} event The key event.
	 */
	const onBulletKeyDown = ( event ) => {
		const bullets = Array.from(
			paginationEl.querySelectorAll( '.loopkit-carousel__bullet' )
		);
		const from = bullets.indexOf( event.target );

		if ( from === -1 ) {
			return;
		}

		// Left and right follow reading direction; up and down never flip.
		const flip = swiper && swiper.rtlTranslate ? -1 : 1;
		const steps = {
			ArrowRight: flip,
			ArrowLeft: -flip,
			ArrowDown: 1,
			ArrowUp: -1,
		};

		let to;

		if ( event.key === 'Home' ) {
			to = 0;
		} else if ( event.key === 'End' ) {
			to = bullets.length - 1;
		} else if ( Object.prototype.hasOwnProperty.call( steps, event.key ) ) {
			to = Math.min(
				bullets.length - 1,
				Math.max( 0, from + steps[ event.key ] )
			);
		} else {
			return;
		}

		event.preventDefault();
		event.stopPropagation();

		if ( to === from ) {
			return;
		}

		bullets[ to ].click();
		bullets[ to ].focus();

		if ( swiper ) {
			syncControls( swiper );
		}
	};

	// Controls are wired before Swiper arrives. They are inert until it does,
	// which is better than a button that is missing for the first few hundred
	// milliseconds.
	if ( rotation ) {
		rotation.setAttribute( 'aria-pressed', reduced ? 'true' : 'false' );

		if ( reduced ) {
			rotation.setAttribute(
				'aria-label',
				rotation.dataset.loopkitLabelPlay
			);
			goPolite();
		}

		listen( rotation, 'click', toggleRotation );
	}

	[ prevEl, nextEl, paginationEl ].forEach( ( element ) =>
		listen( element, 'click', goPolite )
	);

	listen( root, 'keydown', onKeyDown );
	listen( paginationEl, 'keydown', onBulletKeyDown );
	listen( paginationEl, 'focusin', ( event ) => {
		bulletHasFocus = event.target.classList.contains(
			'loopkit-carousel__bullet'
		);
	} );
	listen( paginationEl, 'focusout', ( event ) => {
		if ( event.relatedTarget ) {
			bulletHasFocus = paginationEl.contains( event.relatedTarget );
		}
	} );

	root.setAttribute( 'data-loopkit-stagger', '' );

	/**
	 * Fetch Swiper, then build the carousel.
	 *
	 * @since 1.0.0
	 *
	 * @return {Promise<void>} Resolves once the carousel is interactive.
	 */
	const config = {
		...options,
		modules: [ Navigation, Pagination, Autoplay, Keyboard, FreeMode ],
		// Two invariants, asserted here rather than trusted from the payload.
		// Swiper's own accessibility module would label the same elements a
		// second time and contradict what LoopKit renders, and slide-visibility
		// tracking is what tells us which slides to mark inert. A filter on
		// loopkit_carousel_options must not be able to switch either off.
		a11y: false,
		watchSlidesProgress: true,
		// Swiper's default class names are shared ground. Elementor registers
		// the raw Swiper 8 stylesheet globally whenever any of its own
		// carousels is on the page, and that sheet sets
		// `.swiper-slide{width:100%;height:100%}` at the same specificity as
		// LoopKit's own slide rule — so source order decided the layout, and a
		// LoopKit carousel placed above an Elementor one collapsed to a single
		// column. The editor enqueues in a different order and always looked
		// right, which is the worst way for a bug to behave. Telling Swiper to
		// use LoopKit's own names removes the shared ground entirely.
		//
		// @since 1.4.2
		wrapperClass: 'loopkit-carousel__track',
		slideClass: 'loopkit-carousel__slide',
		slideVisibleClass: 'loopkit-carousel__slide--visible',
		slideActiveClass: 'loopkit-carousel__slide--active',
		slideNextClass: 'loopkit-carousel__slide--next',
		slidePrevClass: 'loopkit-carousel__slide--prev',
		containerModifierClass: 'loopkit-carousel--s-',
		speed: reduced ? 0 : options.speed,
		autoplay: reduced ? false : options.autoplay,
		navigation:
			options.navigation && prevEl && nextEl ? { prevEl, nextEl } : false,
		pagination:
			options.pagination && paginationEl
				? {
						el: paginationEl,
						type: options.pagination.type,
						clickable: true,
						bulletElement: 'button',
						bulletClass: 'loopkit-carousel__bullet',
						bulletActiveClass: 'loopkit-carousel__bullet--active',
						progressbarFillClass: 'loopkit-carousel__progress',
						renderBullet: ( index, className ) =>
							`<button type="button" class="${ className }" aria-label="${ bulletLabel.replace(
								'%d',
								index + 1
							) }"></button>`,
				  }
				: false,
	};

	/**
	 * Last chance to change the options, from the page rather than from PHP.
	 *
	 * @since 1.0.0
	 */
	root.dispatchEvent(
		new CustomEvent( 'loopkit/carousel/options', {
			bubbles: true,
			detail: { options: config, root },
		} )
	);

	/*
	 * Modules a layout asked for, fetched before Swiper is built.
	 *
	 * Swiper takes its modules at construction, so this is the one thing that
	 * cannot happen afterwards. Everything below is already written to cope
	 * with `swiper` being null for a moment: destroy() guards on it, and the
	 * handle is returned immediately either way, so the caller never waits.
	 *
	 * @since 1.5.0
	 */
	const extraModules = Array.isArray( config.loopkitModules ) ? config.loopkitModules : [];

	delete config.loopkitModules;

	let destroyed = false;

	const build = ( loaded ) => {
		if ( destroyed ) {
			return;
		}

		swiper = new Swiper( viewport, {
			...config,
			modules: config.modules.concat( loaded ),
		// Re-applied after the options event, so a listener cannot switch off
		// the two settings LoopKit's accessibility depends on. Everything else
		// about the carousel is open to change.
		a11y: false,
		watchSlidesProgress: true,
		// Swiper's default class names are shared ground. Elementor registers
		// the raw Swiper 8 stylesheet globally whenever any of its own
		// carousels is on the page, and that sheet sets
		// `.swiper-slide{width:100%;height:100%}` at the same specificity as
		// LoopKit's own slide rule — so source order decided the layout, and a
		// LoopKit carousel placed above an Elementor one collapsed to a single
		// column. The editor enqueues in a different order and always looked
		// right, which is the worst way for a bug to behave. Telling Swiper to
		// use LoopKit's own names removes the shared ground entirely.
		//
		// @since 1.4.2
		wrapperClass: 'loopkit-carousel__track',
		slideClass: 'loopkit-carousel__slide',
		slideVisibleClass: 'loopkit-carousel__slide--visible',
		slideActiveClass: 'loopkit-carousel__slide--active',
		slideNextClass: 'loopkit-carousel__slide--next',
		slidePrevClass: 'loopkit-carousel__slide--prev',
		containerModifierClass: 'loopkit-carousel--s-',
		on: {
			afterInit: ( instance ) => {
				syncSlides( instance );
				syncControls( instance );
				root.setAttribute( 'data-loopkit-ready', 'true' );
			},
			slideChange: syncControls,
			// Swiper redraws every dot when the number of stops changes, such as
			// on resize, which would otherwise leave them all tabbable again.
			paginationUpdate: syncControls,
			// Not slideChange: Swiper announces the new index before it moves,
			// while the visibility classes still describe the old position, so
			// syncing there left the slide just scrolled away focusable.
			// setTranslate fires after those classes are recalculated, and on
			// every drag frame too.
				setTranslate: syncSlides,
				resize: syncSlides,
			},
		} );
	};

	thumbs.forEach( ( thumb, index ) => {
		listen( thumb, 'click', () => {
			if ( swiper ) {
				swiper.slideToLoop ? swiper.slideToLoop( index ) : swiper.slideTo( index );
			}
		} );
	} );

	if ( extraModules.length ) {
		// A module that will not load must not stop the carousel: build
		// without it, which degrades the effect rather than the page.
		loadModules( extraModules ).then( build ).catch( () => build( [] ) );
	} else {
		build( [] );
	}

	return {
		get swiper() {
			return swiper;
		},
		destroy() {
			destroyed = true;
			cleanups.forEach( ( off ) => off() );
			cleanups.length = 0;

			if ( swiper ) {
				swiper.slides.forEach( ( slide ) => setInert( slide, false ) );
				swiper.destroy( true, true );
				swiper = null;
			}

			root.removeAttribute( 'data-loopkit-ready' );
			root.removeAttribute( 'data-loopkit-stagger' );
		},
	};
}
