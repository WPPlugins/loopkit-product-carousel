/**
 * Fetch the Swiper modules a layout named, and nothing else.
 *
 * The map is explicit rather than a template literal in the import, because a
 * dynamic path webpack cannot statically analyse makes it bundle every file in
 * the directory — the opposite of the point.
 *
 * @since 1.5.0
 */

const LOADERS = {
	grid: () => import( /* webpackChunkName: "loopkit-swiper-grid" */ './grid' ),
	coverflow: () => import( /* webpackChunkName: "loopkit-swiper-coverflow" */ './coverflow' ),
};

/**
 * Resolve the named modules.
 *
 * An unknown name is skipped rather than thrown: a layout registered by a
 * third party may name a module this build does not ship, and a carousel that
 * draws without the effect beats one that does not draw.
 *
 * @since 1.5.0
 *
 * @param {Array<string>} names Module names from the layout.
 * @return {Promise<Array>} The Swiper modules that resolved.
 */
export default function loadModules( names ) {
	const wanted = ( names || [] ).filter( ( name ) => LOADERS[ name ] );

	if ( ! wanted.length ) {
		return Promise.resolve( [] );
	}

	return Promise.all(
		wanted.map( ( name ) =>
			LOADERS[ name ]()
				.then( ( mod ) => mod.default )
				.catch( () => null )
		)
	).then( ( mods ) => mods.filter( Boolean ) );
}
