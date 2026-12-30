/**
 * LoopKit editor data provider.
 *
 * Runs in the Elementor editor panel — the top window — not the preview iframe.
 * That distinction matters: Elementor compiles and executes a widget's
 * `content_template()` in the panel, so this is the only window where the
 * template can see `window.LoopKitPreview`. The companion bundle, preview.js,
 * runs inside the iframe and rebuilds Swiper after Elementor swaps the markup.
 *
 * Its job is to make control changes redraw the carousel without a page reload.
 * Almost everything is drawn from data already in the browser: style, motion,
 * card layout and carousel behaviour all redraw locally. Only a change to the
 * product query goes back to the server, and the previous products stay on
 * screen while it does, so the canvas never blanks.
 *
 * @since 1.0.0
 */
const config = window.LoopKitEditorConfig || {};
const schema = config.schema || {};
const i18n = config.i18n || {};

/**
 * Preset stacks by name. Seeded by PHP, then replaced whenever a preset is
 * saved or deleted, so the canvas can draw a new preset without a reload.
 *
 * @type {Object<string, Array>}
 */
let presetStacks = { ...( config.presets || {} ) };

/** @type {Object<string, string>} Preset labels by name, for the Preset control. */
let presetLabels = { ...( config.presetOptions || {} ) };

/** @type {Map<string, {hash: string, products: Array}>} Last payload per widget. */
const cache = new Map();

/** @type {Map<string, string>} Query hash currently being fetched, per widget. */
const inFlight = new Map();

/**
 * Apply the server's normalisation rules to raw widget settings.
 *
 * The rules — defaults, ranges and whitelists — are handed over by PHP, so this
 * function has no opinions of its own and cannot drift from `Renderer::normalize()`.
 *
 * @since 1.0.0
 *
 * @param {Object} settings Raw widget settings.
 * @return {Object} Normalised configuration.
 */
export function normalize( settings ) {
	const raw = settings || {};
	const out = { ...( schema.defaults || {} ) };

	Object.keys( schema.flags || {} ).forEach( ( key ) => {
		const control = schema.flags[ key ];

		if ( Object.prototype.hasOwnProperty.call( raw, control ) ) {
			out[ key ] = !! raw[ control ];
		}
	} );

	Object.keys( schema.integers || {} ).forEach( ( key ) => {
		const rule = schema.integers[ key ];
		let source = raw[ rule.control ];

		// Elementor slider controls hand over { size, unit }.
		if ( source && typeof source === 'object' ) {
			source = source.size;
		}

		const value = parseInt( source, 10 );

		if ( ! isNaN( value ) ) {
			out[ key ] = Math.max( rule.min, Math.min( rule.max, value ) );
		}
	} );

	Object.keys( schema.enums || {} ).forEach( ( key ) => {
		const rule = schema.enums[ key ];
		const value = raw[ rule.control ];

		if (
			typeof value === 'string' &&
			rule.allowed.indexOf( value.toLowerCase() ) > -1
		) {
			out[ key ] = value.toLowerCase();
		}
	} );

	/*
	 * Columns, as numbers. Elementor stores a responsive slider as an object
	 * with a `size`, and an unset breakpoint inherits the one above it — which
	 * is why each falls back to the previous rather than to a constant.
	 *
	 * @since 1.5.0
	 */
	if ( schema.columns ) {
		const size = ( control, fallback ) => {
			const value = raw[ control ];
			const found = value && typeof value === 'object' ? value.size : value;

			if ( found === undefined || found === null || found === '' ) {
				return fallback;
			}

			return Math.max( 1, Math.min( 8, parseInt( found, 10 ) || fallback ) );
		};

		const desktop = size( schema.columns.desktop, 4 );
		const tablet = size( schema.columns.tablet, Math.min( 3, desktop ) );

		out.columns = {
			desktop,
			tablet,
			mobile: size( schema.columns.mobile, 1 ),
		};
	}

	Object.keys( schema.text || {} ).forEach( ( key ) => {
		const value = raw[ schema.text[ key ] ];

		if ( typeof value === 'string' && value.trim() !== '' ) {
			out[ key ] = value;
		}
	} );

	return out;
}

/**
 * Build the Swiper options for a normalised configuration.
 *
 * Mirrors `Renderer::get_carousel_options()`. The `loopkit_carousel_options`
 * PHP filter cannot run here, so a site that filters the options sees its
 * change on the frontend but not in the canvas. That affects behaviour only,
 * never markup or styling.
 *
 * @since 1.0.0
 *
 * @param {Object} settings Normalised configuration.
 * @return {Object} Swiper options.
 */
export function options( settings ) {
	const result = {
		slidesPerView: 'auto',
		spaceBetween: 0,
		speed: settings.speed,
		loop: settings.loop,
		allowTouchMove: settings.drag,
		freeMode: settings.free_mode,
		resistanceRatio: settings.resistance / 100,
		watchSlidesProgress: true,
		a11y: false,
		keyboard: { enabled: true, onlyInViewport: true },
		autoplay: false,
		pagination:
			settings.pagination === 'none'
				? false
				: { type: settings.pagination },
		navigation: settings.arrows,
	};

	if ( settings.autoplay ) {
		result.autoplay = {
			delay: settings.autoplay_delay,
			pauseOnMouseEnter: settings.pause_on_hover,
			disableOnInteraction: false,
		};
	}

	return result;
}

/**
 * The widget id a view belongs to.
 *
 * @since 1.0.0
 *
 * @param {Object} view Elementor widget view.
 * @return {string} The id, or an empty string.
 */
function getWidgetId( view ) {
	if ( ! view || ! view.model ) {
		return '';
	}

	if ( typeof view.model.get === 'function' && view.model.get( 'id' ) ) {
		return String( view.model.get( 'id' ) );
	}

	return view.model.id ? String( view.model.id ) : '';
}

/**
 * The current settings of a widget view.
 *
 * @since 1.0.0
 *
 * @param {Object} view Elementor widget view.
 * @return {Object} Raw settings.
 */
function getSettings( view ) {
	const model =
		view && typeof view.getEditModel === 'function'
			? view.getEditModel()
			: view && view.model;

	if ( ! model || typeof model.get !== 'function' ) {
		return {};
	}

	const settings = model.get( 'settings' );

	if ( ! settings ) {
		return {};
	}

	return typeof settings.toJSON === 'function' ? settings.toJSON() : settings;
}

/**
 * Reduce settings to the part the server needs to answer a preview.
 *
 * Style and motion controls are deliberately left out: they never change the
 * product data, so including them would invalidate the cache on every drag of
 * a colour picker.
 *
 * @since 1.0.0
 *
 * @param {Object} settings Raw widget settings.
 * @return {Object} Just the query controls and the card stack.
 */
function getPayloadSettings( settings ) {
	const keys = ( config.queryControls || [] ).concat(
		config.stackControl ? [ config.stackControl ] : []
	);

	return keys.reduce( ( carry, key ) => {
		if ( settings[ key ] !== undefined ) {
			carry[ key ] = settings[ key ];
		}

		return carry;
	}, {} );
}

/**
 * The key that decides whether the cached payload is still good.
 *
 * Deliberately narrower than the request body. The payload already describes
 * every element, so reordering the card, hiding an element or changing a word
 * limit cannot invalidate it — only the query itself, and the handful of
 * per-element settings that change what the server builds.
 *
 * @since 1.0.0
 *
 * @param {Object} settings Raw widget settings.
 * @return {string} Cache key.
 */
function getCacheKey( settings ) {
	const key = {};

	( config.queryControls || [] ).forEach( ( control ) => {
		if ( settings[ control ] !== undefined ) {
			key[ control ] = settings[ control ];
		}
	} );

	// Only the payload-affecting values matter, as a set. How many elements the
	// card has, and what order they sit in, changes nothing the server would
	// send back — so reordering or removing one must not invalidate the cache.
	const stack = settings[ config.stackControl ];
	const payloadKeys = config.payloadKeys || [];
	const values = [];

	if ( Array.isArray( stack ) ) {
		stack.forEach( ( row ) => {
			payloadKeys.forEach( ( name ) => {
				if ( row && row[ name ] ) {
					values.push( name + ':' + row[ name ] );
				}
			} );
		} );
	}

	key.elements = [ ...new Set( values ) ].sort();

	return JSON.stringify( key );
}

/**
 * Fetch the product payload for a widget, then redraw it.
 *
 * @since 1.0.0
 *
 * @param {string} id       Widget id.
 * @param {string} hash     Query hash the request answers.
 * @param {Object} settings Raw widget settings.
 * @param {Object} view     Elementor widget view to redraw.
 */
function fetchProducts( id, hash, settings, view ) {
	const apiFetch = window.wp && window.wp.apiFetch;

	if ( ! apiFetch || inFlight.get( id ) === hash ) {
		return;
	}

	inFlight.set( id, hash );

	apiFetch( {
		path: config.path,
		method: 'POST',
		data: { settings: getPayloadSettings( settings ) },
	} )
		.then( ( response ) => {
			cache.set( id, {
				hash,
				products: ( response && response.products ) || [],
			} );
		} )
		.catch( () => {
			cache.set( id, { hash, products: [] } );
		} )
		.then( () => {
			inFlight.delete( id );

			if ( view && typeof view.render === 'function' ) {
				view.render();
			}
		} );
}

/**
 * The products to draw for a widget.
 *
 * Returns synchronously, because the Backbone template cannot wait. When the
 * query has changed it returns the previous products and schedules a fetch that
 * redraws the widget on arrival, so the canvas never flashes empty.
 *
 * @since 1.0.0
 *
 * @param {Object} view Elementor widget view.
 * @return {Array} Product payloads.
 */
export function products( view ) {
	const id = getWidgetId( view );

	if ( ! id ) {
		return [];
	}

	const settings = getSettings( view );
	const hash = getCacheKey( settings );
	const entry = cache.get( id );

	if ( entry && entry.hash === hash ) {
		return entry.products;
	}

	fetchProducts( id, hash, settings, view );

	return entry ? entry.products : [];
}

/**
 * The settings a term payload depends on.
 *
 * @since 1.1.0
 *
 * @param {Object} settings Raw widget settings.
 * @return {Object} Settings to send.
 */
function getTermPayloadSettings( settings ) {
	return ( config.termControls || [] ).reduce( ( carry, key ) => {
		if ( settings[ key ] !== undefined ) {
			carry[ key ] = settings[ key ];
		}

		return carry;
	}, {} );
}

/**
 * Fetch the term payload for a widget, then redraw it.
 *
 * @since 1.1.0
 *
 * @param {string} id       Cache key for the widget.
 * @param {string} hash     Query hash the request answers.
 * @param {Object} settings Raw widget settings.
 * @param {Object} view     Elementor widget view to redraw.
 */
function fetchTerms( id, hash, settings, view ) {
	const apiFetch = window.wp && window.wp.apiFetch;

	if ( ! apiFetch || inFlight.get( id ) === hash ) {
		return;
	}

	inFlight.set( id, hash );

	apiFetch( {
		path: config.path,
		method: 'POST',
		data: { settings: getTermPayloadSettings( settings ), type: 'terms' },
	} )
		.then( ( response ) => {
			cache.set( id, {
				hash,
				products: ( response && response.terms ) || [],
			} );
		} )
		.catch( () => {
			cache.set( id, { hash, products: [] } );
		} )
		.then( () => {
			inFlight.delete( id );

			if ( view && typeof view.render === 'function' ) {
				view.render();
			}
		} );
}

/**
 * The terms to draw for a category carousel.
 *
 * Same contract as products(): synchronous, keeps the previous terms on screen
 * while a changed query is fetched.
 *
 * @since 1.1.0
 *
 * @param {Object} view Elementor widget view.
 * @return {Array} Term payloads.
 */
export function terms( view ) {
	const widgetId = getWidgetId( view );

	if ( ! widgetId ) {
		return [];
	}

	// Namespaced so a page holding both kinds of carousel cannot collide.
	const id = 'terms:' + widgetId;
	const settings = getSettings( view );
	const hash = JSON.stringify( getTermPayloadSettings( settings ) );
	const entry = cache.get( id );

	if ( entry && entry.hash === hash ) {
		return entry.products;
	}

	fetchTerms( id, hash, settings, view );

	return entry ? entry.products : [];
}

/**
 * Forget a widget's cached payload.
 *
 * @since 1.0.0
 *
 * @param {string} id Widget id.
 */
export function forget( id ) {
	cache.delete( id );
	inFlight.delete( id );
	cache.delete( 'terms:' + id );
	inFlight.delete( 'terms:' + id );
}

/**
 * Every preset the canvas can draw, keyed by name.
 *
 * @since 1.0.0
 *
 * @return {Object<string, Array>} Preset stacks.
 */
export function presets() {
	return presetStacks;
}

/**
 * Show a short message in the Elementor editor.
 *
 * @since 1.0.0
 *
 * @param {string} message Text to show.
 */
function notify( message ) {
	const notifications = window.elementor && window.elementor.notifications;

	if (
		message &&
		notifications &&
		typeof notifications.showToast === 'function'
	) {
		notifications.showToast( { message } );
	}
}

/**
 * The settings container a panel control belongs to.
 *
 * @since 1.0.0
 *
 * @param {Object} controlView Elementor control view.
 * @return {Object|null} The widget's container.
 */
function getContainer( controlView ) {
	if ( ! controlView ) {
		return null;
	}

	if ( controlView.options && controlView.options.container ) {
		return controlView.options.container;
	}

	return controlView.container || null;
}

/**
 * The raw settings of a container.
 *
 * @since 1.0.0
 *
 * @param {Object|null} container Elementor container.
 * @return {Object} Raw settings.
 */
function getContainerSettings( container ) {
	const settings = container && container.settings;

	if ( ! settings ) {
		return {};
	}

	return typeof settings.toJSON === 'function' ? settings.toJSON() : settings;
}

/**
 * Visit every widget of one type in a container tree.
 *
 * @since 1.0.0
 *
 * @param {Object}   container  Root container.
 * @param {string}   widgetType Widget type to match.
 * @param {Function} callback   Called with each matching container.
 */
function eachWidget( container, widgetType, callback ) {
	if ( ! container ) {
		return;
	}

	const model = container.model;

	if (
		model &&
		typeof model.get === 'function' &&
		model.get( 'widgetType' ) === widgetType
	) {
		callback( container );
	}

	( container.children || [] ).forEach( ( child ) =>
		eachWidget( child, widgetType, callback )
	);
}

/**
 * Take the preset library the server returned after a change.
 *
 * Replaces the canvas's copy, updates the Preset control's choices, and redraws
 * every carousel on the page, so one using a deleted preset switches at once
 * rather than on its next edit.
 *
 * @since 1.0.0
 *
 * @param {Object}      response  REST response.
 * @param {Object|null} container The widget whose button was pressed.
 */
function applyPresets( response, container ) {
	if ( ! response || ! response.presets ) {
		return;
	}

	presetStacks = { ...response.presets };
	presetLabels = { ...( response.options || {} ) };

	const editor = window.elementor;
	const widgetType =
		container &&
		container.model &&
		typeof container.model.get === 'function'
			? container.model.get( 'widgetType' )
			: '';

	// The master control definitions, which carousels added later start from.
	const cached =
		editor && editor.widgetsCache && widgetType
			? editor.widgetsCache[ widgetType ]
			: null;

	if (
		cached &&
		cached.controls &&
		cached.controls[ config.presetControl ]
	) {
		cached.controls[ config.presetControl ].options = { ...presetLabels };
	}

	const current =
		editor &&
		editor.documents &&
		typeof editor.documents.getCurrent === 'function'
			? editor.documents.getCurrent()
			: null;

	eachWidget( current && current.container, widgetType, ( widget ) => {
		// Every carousel keeps its own copy of the control definitions, and the
		// panel draws the Preset dropdown from that copy, not from the master.
		const controls = widget.settings && widget.settings.controls;

		if ( controls && controls[ config.presetControl ] ) {
			controls[ config.presetControl ].options = { ...presetLabels };
		}

		// A carousel still pointing at a deleted preset already draws the default;
		// switch its setting too, so the panel shows what the canvas shows.
		const chosen =
			widget.settings && typeof widget.settings.get === 'function'
				? widget.settings.get( config.presetControl )
				: '';

		/*
		 * Only a *saved* preset can be deleted, so only a saved one may be
		 * switched away from here. Without the prefix test this also caught any
		 * preset the canvas did not know about — which in the free build is
		 * every Pro preset — so saving one custom preset silently rewrote the
		 * Pro carousels on the same page. An unknown preset already renders as
		 * Classic; keeping the stored value means re-licensing restores it.
		 *
		 * @since 1.4.1
		 */
		const isSaved =
			config.savedPrefix && 0 === String( chosen ).indexOf( config.savedPrefix );

		if (
			chosen &&
			isSaved &&
			! presetStacks[ chosen ] &&
			config.defaultPreset &&
			window.$e &&
			typeof window.$e.run === 'function'
		) {
			window.$e.run( 'document/elements/settings', {
				container: widget,
				settings: { [ config.presetControl ]: config.defaultPreset },
			} );
		}

		if ( widget.view && typeof widget.view.render === 'function' ) {
			widget.view.render();
		}
	} );

	const panel =
		editor && typeof editor.getPanelView === 'function'
			? editor.getPanelView()
			: null;
	const page =
		panel && typeof panel.getCurrentPageView === 'function'
			? panel.getCurrentPageView()
			: null;

	// The open panel keeps its own deep copies of every control, made when it
	// opened, and Elementor does not rebuild it for the widget already being
	// edited. Update the Preset control's copy directly, or the dropdown would
	// not list a preset saved from this very panel until another widget is
	// selected.
	const controlModel =
		page &&
		page.collection &&
		typeof page.collection.findWhere === 'function'
			? page.collection.findWhere( { name: config.presetControl } )
			: null;

	if ( controlModel && typeof controlModel.set === 'function' ) {
		controlModel.set( 'options', { ...presetLabels } );
	}

	if ( page && typeof page.render === 'function' ) {
		page.render();
	}
}

/**
 * Save the widget's card under the name typed into the panel.
 *
 * @since 1.0.0
 *
 * @param {Object|null} container The widget's container.
 * @return {Promise<Object|null>} The server's response, or null.
 */
export function savePreset( container ) {
	const apiFetch = window.wp && window.wp.apiFetch;

	if ( ! apiFetch ) {
		return Promise.resolve( null );
	}

	const settings = getContainerSettings( container );
	const name = String( settings[ config.presetNameControl ] || '' ).trim();

	if ( ! name ) {
		notify( i18n.nameRequired );

		return Promise.resolve( null );
	}

	return apiFetch( {
		path: config.presetsPath,
		method: 'POST',
		data: { name, stack: settings[ config.stackControl ] || [] },
	} )
		.then( ( response ) => {
			applyPresets( response, container );
			notify( i18n.saved );

			return response;
		} )
		.catch( ( error ) => {
			notify( ( error && error.message ) || i18n.saveFailed );

			return null;
		} );
}

/**
 * Delete the saved preset the widget has selected, after confirming.
 *
 * @since 1.0.0
 *
 * @param {Object|null} container The widget's container.
 * @return {Promise<Object|null>} The server's response, or null.
 */
export function deletePreset( container ) {
	const apiFetch = window.wp && window.wp.apiFetch;

	if ( ! apiFetch ) {
		return Promise.resolve( null );
	}

	const id = String(
		getContainerSettings( container )[ config.presetControl ] || ''
	);

	if (
		! id ||
		! config.savedPrefix ||
		id.indexOf( config.savedPrefix ) !== 0
	) {
		notify( i18n.deleteBuiltIn );

		return Promise.resolve( null );
	}

	const question = String( i18n.deleteConfirm || '' ).replace(
		'%s',
		presetLabels[ id ] || id
	);

	// eslint-disable-next-line no-alert -- A deliberate, blocking confirmation before a site-wide delete.
	if ( ! window.confirm( question ) ) {
		return Promise.resolve( null );
	}

	return apiFetch( {
		path: config.presetsPath + '/' + encodeURIComponent( id ),
		method: 'DELETE',
	} )
		.then( ( response ) => {
			applyPresets( response, container );
			notify( i18n.deleted );

			return response;
		} )
		.catch( ( error ) => {
			notify( ( error && error.message ) || i18n.deleteFailed );

			return null;
		} );
}

/**
 * Listen for the Save and Delete buttons in the Card section.
 *
 * Elementor's button control fires a named event on the editor channel, with
 * the control view as its argument.
 *
 * @since 1.0.0
 *
 * @return {boolean} Whether the editor was ready to listen to.
 */
/**
 * The name of the control a change event carried.
 *
 * @since 1.4.1
 *
 * @param {Object} controlView The control view that changed.
 * @return {string} Control name, or an empty string.
 */
function getControlName( controlView ) {
	const model = controlView && controlView.model;

	if ( ! model || typeof model.get !== 'function' ) {
		return '';
	}

	return String( model.get( 'name' ) || '' );
}

/**
 * Put a locked Pro preset back, and say why.
 *
 * @since 1.4.0
 *
 * @param {Object} controlView The control view that changed.
 * @return {boolean} True when a locked preset was reverted.
 */
function revertLockedPreset( controlView ) {
	const locked = config.lockedPresets || [];

	if ( ! locked.length ) {
		return false;
	}

	/*
	 * Only a deliberate change to the preset control may revert anything.
	 *
	 * Elementor's `change` channel fires for every control of every widget, and
	 * this function reads the widget's *current* preset rather than the value
	 * that changed. Without this guard, editing a colour or a gap on a carousel
	 * that already used a Pro preset rewrote that preset to Classic — and the
	 * write below is `external`, so it persisted. A lapsed licence must never
	 * alter what someone already built.
	 *
	 * @since 1.4.1
	 */
	if ( getControlName( controlView ) !== config.presetControl ) {
		return false;
	}

	const container = getContainer( controlView );
	const chosen = String(
		getContainerSettings( container )[ config.presetControl ] || ''
	);

	if ( locked.indexOf( chosen ) === -1 ) {
		return false;
	}

	const $e = window.$e;

	if ( ! $e || ! $e.run || ! container ) {
		return false;
	}

	$e.run( 'document/elements/settings', {
		container,
		settings: { [ config.presetControl ]: config.defaultPreset },
		options: { external: true },
	} );

	notify( i18n.presetIsPro || '' );

	return true;
}

function listenForPresetButtons() {
	const channel =
		window.elementor &&
		window.elementor.channels &&
		window.elementor.channels.editor;
	const events = config.presetEvents || {};

	if ( ! channel || typeof channel.on !== 'function' ) {
		return false;
	}

	if ( events.save ) {
		channel.on( events.save, ( controlView ) =>
			savePreset( getContainer( controlView ) )
		);
	}

	if ( events.delete ) {
		channel.on( events.delete, ( controlView ) =>
			deletePreset( getContainer( controlView ) )
		);
	}

	// A locked preset can only be chosen when there is no licence, so this
	// listener costs nothing on a licensed site.
	if ( ( config.lockedPresets || [] ).length ) {
		channel.on( 'change', ( controlView ) => {
			try {
				revertLockedPreset( controlView );
			} catch ( e ) {
				// Elementor's change channel carries views of every kind. One
				// that does not look like a widget control is not an error.
			}
		} );
	}

	return true;
}

// The editor application can finish starting after this bundle runs.
if ( ! listenForPresetButtons() && config.presetEvents ) {
	let attempts = 0;
	const timer = window.setInterval( () => {
		attempts++;

		if ( listenForPresetButtons() || attempts > 240 ) {
			window.clearInterval( timer );
		}
	}, 250 );
}

window.LoopKitPreview = {
	normalize,
	options,
	products,
	terms,
	forget,
	presets,
	savePreset,
	deletePreset,
};
