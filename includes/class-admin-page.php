<?php
/**
 * The LoopKit page in wp-admin.
 *
 * @package LoopKit
 * @since   1.0.0
 */

namespace LoopKit;

defined( 'ABSPATH' ) || exit;

/**
 * One information page and one dismissible welcome notice.
 *
 * The page explains where LoopKit works and how to start, lists what the free
 * version includes and what Pro will add, and links to documentation, support
 * and the changelog. It holds no settings: every carousel is still configured on
 * its own widget, so nothing on this page changes how a carousel behaves.
 *
 * The welcome notice appears only on the Plugins screen, only
 * to administrators, and never again once it is dismissed or the page has been
 * opened. There is no redirect on activation.
 *
 * @since 1.0.0
 */
class Admin_Page {

	/**
	 * Menu slug, and the `page` query value of the screen.
	 *
	 * @since 1.0.0
	 * @var   string
	 */
	const MENU_SLUG = 'loopkit';

	/**
	 * Capability needed to see the page and the notice.
	 *
	 * @since 1.0.0
	 * @var   string
	 */
	const CAPABILITY = 'manage_options';

	/**
	 * User meta flag set once the welcome notice is dismissed or the page is seen.
	 *
	 * @since 1.0.0
	 * @var   string
	 */
	const DISMISSED_META = 'loopkit_welcome_dismissed';

	/**
	 * `admin-post.php` action that dismisses the welcome notice.
	 *
	 * @since 1.0.0
	 * @var   string
	 */
	const DISMISS_ACTION = 'loopkit_dismiss_welcome';

	/**
	 * Documentation.
	 *
	 * @since 1.0.0
	 * @var   string
	 */
	const DOCS_URL = 'https://modinatheme.com/loopkit/docs/';

	/**
	 * Support.
	 *
	 * @since 1.0.0
	 * @var   string
	 */
	const SUPPORT_URL = 'https://modinatheme.com/support/';

	/**
	 * One-minute video tour.
	 *
	 * @since 1.0.1
	 * @var   string
	 */
	const VIDEO_URL = 'https://youtu.be/lsB9G_2hmTQ';


	/**
	 * The admin screen hook suffix returned by `add_menu_page()`.
	 *
	 * @since 1.0.0
	 * @var   string
	 */
	private $hook_suffix = '';

	/**
	 * Register the menu, the notice and the handlers.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_notices', array( $this, 'render_welcome_notice' ) );
		add_action( 'admin_post_' . self::DISMISS_ACTION, array( $this, 'handle_dismiss' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( LOOPKIT_PLUGIN_FILE ), array( $this, 'add_action_link' ) );
	}

	/**
	 * Add the top-level LoopKit menu item.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function add_menu() {
		$this->hook_suffix = (string) add_menu_page(
			__( 'LoopKit', 'loopkit-product-carousel' ),
			__( 'LoopKit', 'loopkit-product-carousel' ),
			self::CAPABILITY,
			self::MENU_SLUG,
			array( $this, 'render_page' ),
			'dashicons-slides',
			58.7
		);

		if ( '' !== $this->hook_suffix ) {
			add_action( 'load-' . $this->hook_suffix, array( $this, 'mark_welcome_seen' ) );
		}
	}

	/**
	 * The page's address.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public static function get_url() {
		return admin_url( 'admin.php?page=' . self::MENU_SLUG );
	}

	/**
	 * Enqueue the page stylesheet, on this screen only.
	 *
	 * @since 1.0.0
	 *
	 * @param string $hook_suffix The current admin screen's hook suffix.
	 * @return void
	 */
	public function enqueue_assets( $hook_suffix ) {
		if ( '' === $this->hook_suffix || $hook_suffix !== $this->hook_suffix ) {
			return;
		}

		wp_enqueue_style( Assets::ADMIN_STYLE );
	}

	/**
	 * Opening the page counts as having seen the welcome notice.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function mark_welcome_seen() {
		$this->dismiss_for_current_user();
	}

	/**
	 * Add a "Get started" link under LoopKit on the Plugins screen.
	 *
	 * @since 1.0.0
	 *
	 * @param array $links Existing action links.
	 * @return array
	 */
	public function add_action_link( $links ) {
		$links = is_array( $links ) ? $links : array();

		if ( current_user_can( self::CAPABILITY ) ) {
			array_unshift(
				$links,
				'<a href="' . esc_url( self::get_url() ) . '">' . esc_html__( 'Get started', 'loopkit-product-carousel' ) . '</a>'
			);
		}

		return $links;
	}

	/**
	 * Whether the welcome notice should show on the current screen.
	 *
	 * @since 1.0.0
	 *
	 * @param string $screen_id Current screen id.
	 * @return bool
	 */
	public function should_show_welcome( $screen_id ) {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return false;
		}

		if ( 'plugins' !== $screen_id ) {
			return false;
		}

		return ! get_user_meta( get_current_user_id(), self::DISMISSED_META, true );
	}

	/**
	 * Show the one welcome notice.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function render_welcome_notice() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( ! $screen || ! $this->should_show_welcome( $screen->id ) ) {
			return;
		}

		$dismiss = wp_nonce_url( admin_url( 'admin-post.php?action=' . self::DISMISS_ACTION ), self::DISMISS_ACTION );

		printf(
			'<div class="notice notice-info is-dismissible"><p><strong>%1$s</strong> %2$s</p><p><a class="button button-primary" href="%3$s">%4$s</a> <a href="%5$s">%6$s</a></p></div>',
			esc_html__( 'LoopKit is ready.', 'loopkit-product-carousel' ),
			esc_html__( 'Edit any page with Elementor and search the widgets for Product Carousel.', 'loopkit-product-carousel' ),
			esc_url( self::get_url() ),
			esc_html__( 'Get started', 'loopkit-product-carousel' ),
			esc_url( $dismiss ),
			esc_html__( 'Dismiss', 'loopkit-product-carousel' )
		);
	}

	/**
	 * `admin-post.php` handler for the Dismiss link.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function handle_dismiss() {
		check_admin_referer( self::DISMISS_ACTION );

		if ( ! $this->dismiss_for_current_user() ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'loopkit-product-carousel' ), '', array( 'response' => 403 ) );
		}

		$back = wp_get_referer();

		wp_safe_redirect( $back ? $back : admin_url( 'plugins.php' ) );
		exit;
	}

	/**
	 * Record that the current user no longer needs the welcome notice.
	 *
	 * @since 1.0.0
	 *
	 * @return bool False when the user may not see the notice in the first place.
	 */
	public function dismiss_for_current_user() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return false;
		}

		update_user_meta( get_current_user_id(), self::DISMISSED_META, 1 );

		return true;
	}

	/**
	 * The changelog, read from readme.txt so it has one source.
	 *
	 * @since 1.0.0
	 *
	 * @param string|null $readme Readme contents. Read from the plugin when omitted.
	 * @return array<int, array{version: string, changes: string[]}>
	 */
	public static function get_changelog( $readme = null ) {
		if ( null === $readme ) {
			$path   = LOOPKIT_PATH . 'readme.txt';
			$readme = is_readable( $path ) ? (string) file_get_contents( $path ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reading the plugin's own local readme, not a remote URL.
		}

		if ( ! preg_match( '/==\s*Changelog\s*==(.*?)(?:\n==[^=]|\z)/s', (string) $readme, $section ) ) {
			return array();
		}

		$entries = array();

		foreach ( preg_split( '/\r\n|\r|\n/', $section[1] ) as $line ) {
			$line = trim( $line );

			if ( preg_match( '/^=\s*(.+?)\s*=$/', $line, $version ) ) {
				$entries[] = array(
					'version' => $version[1],
					'changes' => array(),
				);

				continue;
			}

			if ( $entries && preg_match( '/^[*-]\s*(.+)$/', $line, $change ) ) {
				$entries[ count( $entries ) - 1 ]['changes'][] = $change[1];
			}
		}

		return $entries;
	}

	/**
	 * What the free version includes.
	 *
	 * @since 1.0.0
	 *
	 * @return array<int, array{title: string, text: string}>
	 */
	private function get_free_features() {
		return array(
			array(
				'title' => __( 'Live editing', 'loopkit-product-carousel' ),
				'text'  => __( 'Every control redraws the carousel in the Elementor canvas as you change it. No reloads, no shortcodes.', 'loopkit-product-carousel' ),
			),
			array(
				'title' => __( 'Card Builder', 'loopkit-product-carousel' ),
				'text'  => __( 'Eight elements across the image, content and hover zones, in any order. Hide any of them on the devices you choose.', 'loopkit-product-carousel' ),
			),
			array(
				'title' => __( 'Presets you can save', 'loopkit-product-carousel' ),
				'text'  => __( 'Start from eight built-in cards, or save your own and use it on every carousel on the site.', 'loopkit-product-carousel' ),
			),
			array(
				'title' => __( 'Six product sources', 'loopkit-product-carousel' ),
				'text'  => __( 'Recent, featured, on sale, best selling, top rated, or products you pick by hand, with category, tag and stock filters.', 'loopkit-product-carousel' ),
			),
			array(
				'title' => __( 'Accessible by default', 'loopkit-product-carousel' ),
				'text'  => __( 'Keyboard, screen reader and visible focus support to WCAG AA, with a pause button whenever autoplay runs.', 'loopkit-product-carousel' ),
			),
			array(
				'title' => __( 'Motion with restraint', 'loopkit-product-carousel' ),
				'text'  => __( 'Six hover effects and a staggered entrance, switched off for visitors who ask for reduced motion.', 'loopkit-product-carousel' ),
			),
			array(
				'title' => __( 'Light on the page', 'loopkit-product-carousel' ),
				'text'  => __( 'Styles load only where a carousel is, and the carousel engine only when one scrolls into view. No jQuery.', 'loopkit-product-carousel' ),
			),
			array(
				'title' => __( 'Ready for every language', 'loopkit-product-carousel' ),
				'text'  => __( 'Right-to-left layouts, translation files, and WPML and Polylang support.', 'loopkit-product-carousel' ),
			),
		);
	}

	/**
	 * The Free and Pro comparison, one row per capability.
	 *
	 * @since 1.0.0
	 *
	 * @return array<int, array{feature: string, free: bool|string, pro: bool|string}>
	 */
	private function get_comparison() {
		return array(
			array(
				'feature' => __( 'Live editing in the Elementor canvas', 'loopkit-product-carousel' ),
				'free'    => true,
				'pro'     => true,
			),
			array(
				'feature' => __( 'Card Builder with twelve elements and three zones', 'loopkit-product-carousel' ),
				'free'    => true,
				'pro'     => true,
			),
			array(
				'feature' => __( 'Built-in card presets', 'loopkit-product-carousel' ),
				'free'    => '8',
				'pro'     => '24',
			),
			array(
				'feature' => __( 'Save your own presets', 'loopkit-product-carousel' ),
				'free'    => true,
				'pro'     => true,
			),
			array(
				'feature' => __( 'Six product sources with filters', 'loopkit-product-carousel' ),
				'free'    => true,
				'pro'     => true,
			),
			array(
				'feature' => __( 'WCAG AA accessibility, RTL, WPML and Polylang', 'loopkit-product-carousel' ),
				'free'    => true,
				'pro'     => true,
			),
			array(
				'feature' => __( 'Any Elementor Loop Item template as the slide', 'loopkit-product-carousel' ),
				'free'    => false,
				'pro'     => true,
			),
			array(
				'feature' => __( 'Different card designs by category, stock or sale', 'loopkit-product-carousel' ),
				'free'    => false,
				'pro'     => true,
			),
			array(
				'feature' => __( 'Ticker, multi-row, grid, vertical and coverflow layouts', 'loopkit-product-carousel' ),
				'free'    => false,
				'pro'     => true,
			),
			array(
				'feature' => __( 'AJAX add to cart, Quick View and variation swatches', 'loopkit-product-carousel' ),
				'free'    => false,
				'pro'     => true,
			),
			array(
				'feature' => __( 'Related, cross-sell, up-sell and recently viewed products', 'loopkit-product-carousel' ),
				'free'    => false,
				'pro'     => true,
			),
			array(
				'feature' => __( 'Replace WooCommerce related products and shop archives', 'loopkit-product-carousel' ),
				'free'    => false,
				'pro'     => true,
			),
			array(
				'feature' => __( 'Preset export, white label and role-based control locking', 'loopkit-product-carousel' ),
				'free'    => false,
				'pro'     => true,
			),
		);
	}

	/**
	 * The themes LoopKit is checked against on every release.
	 *
	 * Theme names are product names and are not translated.
	 *
	 * @since 1.0.0
	 *
	 * @return string[]
	 */
	private function get_themes() {
		return array( 'Storefront', 'Astra', 'Hello Elementor', 'GeneratePress', 'Kadence' );
	}

	/**
	 * The URL of a screenshot, or an empty string when it has not been built.
	 *
	 * @since 1.0.0
	 *
	 * @param string $name File name inside `assets/images/admin/`.
	 * @return string
	 */
	private function get_screenshot( $name ) {
		$relative = Assets::BUILD_DIR . 'images/admin/' . $name;

		return is_readable( LOOPKIT_PATH . $relative ) ? LOOPKIT_URL . $relative : '';
	}

	/**
	 * Print one comparison cell.
	 *
	 * @since 1.0.0
	 *
	 * @param bool|string $value True for included, false for not included, or a short value.
	 * @return void
	 */
	private function render_cell( $value ) {
		if ( is_string( $value ) ) {
			echo '<span class="loopkit-admin__value">' . esc_html( $value ) . '</span>';

			return;
		}

		if ( $value ) {
			echo '<span class="loopkit-admin__yes" aria-hidden="true"></span><span class="screen-reader-text">' . esc_html__( 'Included', 'loopkit-product-carousel' ) . '</span>';

			return;
		}

		echo '<span class="loopkit-admin__no" aria-hidden="true"></span><span class="screen-reader-text">' . esc_html__( 'Not included', 'loopkit-product-carousel' ) . '</span>';
	}

	/**
	 * Render the page.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function render_page() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}

		$steps = array(
			array(
				'title' => __( 'Add the widget', 'loopkit-product-carousel' ),
				'text'  => __( 'Edit any page with Elementor and search the widgets for Product Carousel. It sits in the LoopKit group.', 'loopkit-product-carousel' ),
				'image' => $this->get_screenshot( 'widgets.jpg' ),
				'alt'   => __( 'The Elementor widget panel, searched for Product Carousel.', 'loopkit-product-carousel' ),
			),
			array(
				'title' => __( 'Shape the card', 'loopkit-product-carousel' ),
				'text'  => __( 'Pick the products, then start from a preset or build the card yourself. The canvas redraws with every change.', 'loopkit-product-carousel' ),
				'image' => $this->get_screenshot( 'card.jpg' ),
				'alt'   => __( 'The Card Builder in the Elementor panel, listing the card elements.', 'loopkit-product-carousel' ),
			),
			array(
				'title' => __( 'Publish', 'loopkit-product-carousel' ),
				'text'  => __( 'Visitors get the carousel you saw in the editor, fast and usable with a keyboard or a screen reader.', 'loopkit-product-carousel' ),
				'image' => $this->get_screenshot( 'frontend.jpg' ),
				'alt'   => __( 'A published LoopKit product carousel on a store page.', 'loopkit-product-carousel' ),
			),
		);

		$hero      = $this->get_screenshot( 'editor.jpg' );
		$changelog = self::get_changelog();
		?>
		<div class="wrap loopkit-admin">
			<header class="loopkit-admin__hero">
				<div class="loopkit-admin__intro">
					<h1 class="loopkit-admin__title"><?php esc_html_e( 'LoopKit', 'loopkit-product-carousel' ); ?></h1>
					<p class="loopkit-admin__lede"><?php esc_html_e( 'Build WooCommerce product carousels inside Elementor, and watch every change land on the canvas as you make it.', 'loopkit-product-carousel' ); ?></p>
					<p class="loopkit-admin__actions">
						<a class="loopkit-admin__button loopkit-admin__button--primary" href="<?php echo esc_url( admin_url( 'edit.php?post_type=page' ) ); ?>"><?php esc_html_e( 'Add a carousel to a page', 'loopkit-product-carousel' ); ?></a>
						<a class="loopkit-admin__button" href="<?php echo esc_url( self::DOCS_URL ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Read the documentation', 'loopkit-product-carousel' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'loopkit-product-carousel' ); ?></span></a>
						<a class="loopkit-admin__button" href="<?php echo esc_url( self::VIDEO_URL ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Watch the one-minute tour', 'loopkit-product-carousel' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'loopkit-product-carousel' ); ?></span></a>
					</p>
					<p class="loopkit-admin__version">
						<?php
						printf(
							/* translators: %s: plugin version number. */
							esc_html__( 'Version %s', 'loopkit-product-carousel' ),
							'<span class="loopkit-admin__number">' . esc_html( LOOPKIT_VERSION ) . '</span>' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The version is escaped inside the span.
						);
						?>
					</p>
				</div>
				<?php if ( '' !== $hero ) : ?>
					<figure class="loopkit-admin__stage">
						<img src="<?php echo esc_url( $hero ); ?>" width="1280" height="800" alt="<?php esc_attr_e( 'The Elementor editor with a LoopKit product carousel selected and its settings open in the panel.', 'loopkit-product-carousel' ); ?>" />
					</figure>
				<?php endif; ?>
			</header>

			<section class="loopkit-admin__section" aria-labelledby="loopkit-how">
				<h2 id="loopkit-how" class="loopkit-admin__heading"><?php esc_html_e( 'How it works', 'loopkit-product-carousel' ); ?></h2>
				<ol class="loopkit-admin__steps">
					<?php foreach ( $steps as $step ) : ?>
						<li class="loopkit-admin__step">
							<?php if ( '' !== $step['image'] ) : ?>
								<img class="loopkit-admin__shot" src="<?php echo esc_url( $step['image'] ); ?>" alt="<?php echo esc_attr( $step['alt'] ); ?>" loading="lazy" />
							<?php endif; ?>
							<h3 class="loopkit-admin__step-title"><?php echo esc_html( $step['title'] ); ?></h3>
							<p><?php echo esc_html( $step['text'] ); ?></p>
						</li>
					<?php endforeach; ?>
				</ol>
			</section>

			<section class="loopkit-admin__section" aria-labelledby="loopkit-free">
				<h2 id="loopkit-free" class="loopkit-admin__heading"><?php esc_html_e( 'Included, free', 'loopkit-product-carousel' ); ?></h2>
				<dl class="loopkit-admin__features">
					<?php foreach ( $this->get_free_features() as $feature ) : ?>
						<div class="loopkit-admin__feature">
							<dt><?php echo esc_html( $feature['title'] ); ?></dt>
							<dd><?php echo esc_html( $feature['text'] ); ?></dd>
						</div>
					<?php endforeach; ?>
				</dl>
			</section>

			<section class="loopkit-admin__section" aria-labelledby="loopkit-compare">
				<h2 id="loopkit-compare" class="loopkit-admin__heading"><?php esc_html_e( 'Free and Pro', 'loopkit-product-carousel' ); ?></h2>
				<?php
				/*
				 * Pro went on sale on 2026-12-29. Until 1.4.1 this section
				 * still said it was unreleased and that nothing here was for
				 * sale, which read as a contradiction next to Freemius' own
				 * Account menu and told paying customers their purchase did
				 * not exist. @since 1.4.1
				 */
				$loopkit_has_pro = \LoopKit\Pro_Catalog::is_active();
				?>
				<p class="loopkit-admin__note">
					<?php
					echo esc_html(
						$loopkit_has_pro
							? __( 'Everything above stays free. Your Pro licence adds the rest.', 'loopkit-product-carousel' )
							: __( 'Everything above stays free. Pro adds tools for agencies and larger stores.', 'loopkit-product-carousel' )
					);
					?>
				</p>
				<div class="loopkit-admin__table-scroll">
					<table class="loopkit-admin__table">
						<caption class="screen-reader-text"><?php esc_html_e( 'Features in LoopKit Free and LoopKit Pro', 'loopkit-product-carousel' ); ?></caption>
						<thead>
							<tr>
								<th scope="col"><?php esc_html_e( 'Feature', 'loopkit-product-carousel' ); ?></th>
								<th scope="col" class="loopkit-admin__col"><?php esc_html_e( 'Free', 'loopkit-product-carousel' ); ?></th>
								<th scope="col" class="loopkit-admin__col"><?php esc_html_e( 'Pro', 'loopkit-product-carousel' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $this->get_comparison() as $row ) : ?>
								<tr>
									<th scope="row"><?php echo esc_html( $row['feature'] ); ?></th>
									<td class="loopkit-admin__col"><?php $this->render_cell( $row['free'] ); ?></td>
									<td class="loopkit-admin__col"><?php $this->render_cell( $row['pro'] ); ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
				<p class="loopkit-admin__note">
					<?php if ( $loopkit_has_pro ) : ?>
						<?php esc_html_e( 'Your licence is active, so every Pro row above is already available in the Card Builder.', 'loopkit-product-carousel' ); ?>
					<?php else : ?>
						<?php esc_html_e( 'The free version is complete as it is — nothing above is withheld to sell you an upgrade.', 'loopkit-product-carousel' ); ?>
						<a href="<?php echo esc_url( \LoopKit\Pro_Catalog::get_upgrade_url() ); ?>"><?php esc_html_e( 'See the Pro plans', 'loopkit-product-carousel' ); ?></a>
					<?php endif; ?>
				</p>
			</section>

			<section class="loopkit-admin__section" aria-labelledby="loopkit-themes">
				<h2 id="loopkit-themes" class="loopkit-admin__heading"><?php esc_html_e( 'Tested themes', 'loopkit-product-carousel' ); ?></h2>
				<p class="loopkit-admin__note"><?php esc_html_e( 'Every release is checked on these five. Other themes work too; these are the ones between them that cover how a theme usually gets in the way.', 'loopkit-product-carousel' ); ?></p>
				<ul class="loopkit-admin__themes">
					<?php foreach ( $this->get_themes() as $theme ) : ?>
						<li><span class="loopkit-admin__yes" aria-hidden="true"></span><?php echo esc_html( $theme ); ?></li>
					<?php endforeach; ?>
				</ul>
			</section>

			<div class="loopkit-admin__section loopkit-admin__footer">
				<section aria-labelledby="loopkit-changelog">
					<h2 id="loopkit-changelog" class="loopkit-admin__heading"><?php esc_html_e( 'Changelog', 'loopkit-product-carousel' ); ?></h2>
					<?php if ( empty( $changelog ) ) : ?>
						<p><?php esc_html_e( 'No changes recorded yet.', 'loopkit-product-carousel' ); ?></p>
					<?php else : ?>
						<?php
						/*
						 * Every release is listed, so this grows without end and
						 * pushed the rest of the page down. A scrollable region
						 * needs tabindex="0" and a name, or someone navigating by
						 * keyboard can never reach the content inside it.
						 *
						 * @since 1.4.1
						 */
						?>
						<div class="loopkit-admin__changelog-scroll" tabindex="0" role="region" aria-labelledby="loopkit-changelog">
							<?php foreach ( $changelog as $entry ) : ?>
								<h3 class="loopkit-admin__release"><span class="loopkit-admin__number"><?php echo esc_html( $entry['version'] ); ?></span></h3>
								<ul class="loopkit-admin__changes">
									<?php foreach ( $entry['changes'] as $change ) : ?>
										<li><?php echo esc_html( $change ); ?></li>
									<?php endforeach; ?>
								</ul>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				</section>

				<aside class="loopkit-admin__aside" aria-labelledby="loopkit-help">
					<h2 id="loopkit-help" class="loopkit-admin__heading"><?php esc_html_e( 'Help and details', 'loopkit-product-carousel' ); ?></h2>
					<ul class="loopkit-admin__links">
						<li><a href="<?php echo esc_url( self::DOCS_URL ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Documentation', 'loopkit-product-carousel' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'loopkit-product-carousel' ); ?></span></a></li>
						<li><a href="<?php echo esc_url( self::VIDEO_URL ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Video tour', 'loopkit-product-carousel' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'loopkit-product-carousel' ); ?></span></a></li>
						<li><a href="<?php echo esc_url( self::SUPPORT_URL ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Get support', 'loopkit-product-carousel' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'loopkit-product-carousel' ); ?></span></a></li>
					</ul>
					<dl class="loopkit-admin__facts">
						<div><dt><?php esc_html_e( 'LoopKit', 'loopkit-product-carousel' ); ?></dt><dd class="loopkit-admin__number"><?php echo esc_html( LOOPKIT_VERSION ); ?></dd></div>
						<div><dt><?php esc_html_e( 'WooCommerce', 'loopkit-product-carousel' ); ?></dt><dd class="loopkit-admin__number"><?php echo esc_html( defined( 'WC_VERSION' ) ? WC_VERSION : '' ); ?></dd></div>
						<div><dt><?php esc_html_e( 'Elementor', 'loopkit-product-carousel' ); ?></dt><dd class="loopkit-admin__number"><?php echo esc_html( defined( 'ELEMENTOR_VERSION' ) ? ELEMENTOR_VERSION : '' ); ?></dd></div>
						<div><dt><?php esc_html_e( 'WordPress', 'loopkit-product-carousel' ); ?></dt><dd class="loopkit-admin__number"><?php echo esc_html( get_bloginfo( 'version' ) ); ?></dd></div>
					</dl>
				</aside>
			</div>
		</div>
		<?php
	}
}
