=== LoopKit – Product Carousel, Slider & Card Builder for WooCommerce ===
Contributors: modinatheme
Tags: woocommerce, elementor, product carousel, product slider, woocommerce slider
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.5.0
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

An Elementor-native WooCommerce product carousel. Build it in the editor, watch it update live, and ship it accessible.

== Description ==

**Your product carousel should not be a guessing game.** 🎠

You drop in a carousel widget, set a few options, and then... reload. Squint. Reload again. The editor shows one thing, the live page shows another, and the client is waiting.

Watch it work in one minute:

https://youtu.be/lsB9G_2hmTQ

**[Try the live demo](https://modinatheme.com/loopkit/demo/)** — every preset running on a real WooCommerce catalogue, keyboard support and all. Nothing on that page is a screenshot.

[Read the documentation](https://modinatheme.com/loopkit/docs/)

![A LoopKit product carousel on a WooCommerce storefront](https://ps.w.org/loopkit-product-carousel/assets/screenshot-1.png)

LoopKit fixes that. It adds **one Elementor widget** that builds a WooCommerce product carousel **live in the canvas**. Change a control and the carousel redraws instantly — same markup, same CSS, same result your customers will see. No reload. No preview tab. No shortcode to paste.

= 😤 The four things that make product carousels painful =

* **"It looked fine in the editor."** Most carousel plugins render on the server, so the editor is an approximation and the page is a surprise.
* **"I need custom CSS for every client."** Fixed card layouts force you into the one design the plugin author liked.
* **"My PageSpeed score dropped."** jQuery, a full slider bundle and stylesheets loaded on every page, carousel or not.
* **"The accessibility audit failed."** Keyboard traps, invisible focus, autoplay that cannot be paused — and a plugin that charges you extra to fix it.

LoopKit answers all four, in the free version. 👇

= ✨ What you get =

**🪄 True live editing**
Every control — style, card layout, motion, carousel behaviour — redraws the canvas with no page reload and no server request. Only a change to the product query fetches anything, and your old products stay on screen while it does.

![Switching a preset in the Elementor panel while the canvas redraws instantly](https://ps.w.org/loopkit-product-carousel/assets/screenshot-2.png)

**🧱 A real Card Builder**
Twelve elements: image, sale badge, sale countdown, stock badge, stock bar, title, brand, SKU, price, rating, short description and add to cart. Drag them into the order you want across three zones: image area, content area and a hover overlay. Hide any element per device using your own Elementor breakpoints.

![The Card Builder: ten elements arranged across three zones](https://ps.w.org/loopkit-product-carousel/assets/screenshot-3.png)

**⏳ Urgency that is honest**
A **stock bar** fills as units sell, with the count beside it, and can stay hidden until stock runs low. A **sale countdown** ticks down to the end of a scheduled sale. Both were planned for Pro and ship free. The countdown is rendered as a date by the server and upgraded to a ticker in the browser, so a cached page is never caught showing a sale that has already finished — and screen readers hear the end date once instead of a new value every second.

![The stock bar and the sale countdown on product cards](https://ps.w.org/loopkit-product-carousel/assets/screenshot-10.png)

**🎨 Eight presets that still look like your site**
Classic, Minimal, Overlay, Compact, Editorial, Promo, Reviewed and Showcase. A preset is an arrangement, not a skin — colours and type keep coming from Elementor's Style tab and your Global Fonts. Built a card you love? Save it as your own named preset and reuse it on every carousel on the site.

**🗂️ A category carousel too**
A second widget, Category Carousel, slides your product categories or brands instead of products. Image, name and product count, each card linking to its archive — and it shares the same layout, motion, styling and accessibility as the product carousel.

![A category carousel: product categories with images, each linking to its archive](https://ps.w.org/loopkit-product-carousel/assets/screenshot-8.png)

**🛒 Queries that match how you actually sell**
Six sources — recent, featured, on sale, best selling, top rated and manual selection — plus filters for category, tag, product type, stock and catalog visibility. Variable, grouped, external and out-of-stock products all render correctly, with prices through WooCommerce so multi-currency plugins keep working.

**♿ Accessibility included, not upsold**
Labelled carousel region, slide positions announced as "3 of 12", off-screen slides made inert so focus never disappears, real buttons with `aria-current`, pagination dots as a single Tab stop with arrow-key navigation, a visible pause control whenever autoplay runs, and full `prefers-reduced-motion` support. Escape leaves the carousel — no keyboard traps.

![Keyboard focus on the pagination dots, with a visible focus ring](https://ps.w.org/loopkit-product-carousel/assets/screenshot-6.png)

**⚡ Light enough to forget about**
About 4.6 KB of gzipped CSS and JavaScript on pages that use it, and **nothing at all** on pages that don't. The carousel engine is fetched only when a carousel approaches the viewport. No jQuery.

**🎬 Motion with taste**
Six hover effects (zoom, lift, tilt, overlay fade, slide-up, border draw), six easing curves plus your own cubic-bezier, a staggered entrance as the carousel scrolls into view, and drag with adjustable edge resistance. Transform and opacity only, so it stays smooth on a mid-range phone.

**🌍 Ready for real-world sites**
Right-to-left layouts, translation-ready strings, WPML and Polylang support, HPOS declared, and verified every release on Storefront, Astra, Hello Elementor, GeneratePress and Kadence.

= 🏆 Why LoopKit instead of the others =

* **What you see is what ships.** The editor canvas renders the exact same card as the front end. Not a mockup of it.
* **Accessibility is free here.** Other carousel plugins put WCAG features behind a Pro licence. That seemed like a strange thing to charge for.
* **No advertising noise.** No settings page to hunt through, no recommended-plugin panels, no review nags, no activation redirect, no dashboard banners. One welcome notice on the Plugins screen that disappears the moment you dismiss it. That is the whole footprint.
* **Tracking is opt-in, and skippable.** LoopKit 1.4.0 added licensing through Freemius. Nothing is sent unless you choose to opt in, which you can do — or undo — from the LoopKit page whenever you like. You are never asked on activation and never nagged afterwards. The carousel itself makes no external requests either way.
* **Your design, not ours.** Presets set what a card contains; your Style tab decides how it looks.
* **Built for client work.** Carousel settings live on the widget, so they travel with the page — copy a section to another site and the carousel comes with it.

= 👤 Who it's for =

Freelancers and agencies building WooCommerce stores in Elementor who are judged on PageSpeed scores, accessibility audits, and how rarely the client calls back. And anyone who just wants a carousel that behaves.

= 🚀 Getting started takes a minute =

1. Install WooCommerce and Elementor (the free one is enough).
2. Edit any page with Elementor and search the widgets for **Product Carousel**.
3. Drag it in. It renders immediately with your recent products — there is nothing to configure before you see something real.

= 📋 Requirements =

WordPress 6.0+ · WooCommerce 7.0+ · Elementor (free) 3.15+ · PHP 7.4+

= 📚 Documentation and support =

Every control, filter and accessibility behaviour is documented, with examples:

* [Live demo](https://modinatheme.com/loopkit/demo/)
* [Documentation](https://modinatheme.com/loopkit/docs/)
* [Support](https://modinatheme.com/support/)

= 🔎 Source code and third-party libraries =

The JavaScript and CSS in `assets/` are compiled. Their human-readable source ships with the plugin in `src/`, and is built with `@wordpress/scripts` (webpack).

LoopKit bundles one third-party library:

* [Swiper](https://swiperjs.com) 11.2.10, Copyright 2014-2025 Vladimir Kharlampidi, released under the MIT License. Its source is at https://github.com/nolimits4web/swiper, and its licence text ships with the plugin in `assets/swiper-license.txt`.

== Installation ==

1. Make sure WooCommerce 7.0 or newer and Elementor 3.15 or newer are installed and active.
2. Upload the plugin to `/wp-content/plugins/`, or install it from Plugins > Add New.
3. Activate it.
4. Edit any page with Elementor and search the panel for "Product Carousel".

== Frequently Asked Questions ==

= Can I try it before installing? =

Yes. The [live demo](https://modinatheme.com/loopkit/demo/) runs all eight presets, the Card Builder and the Category Carousel on a real WooCommerce catalogue. Tab into any carousel and try to break the keyboard support.

= Do I need Elementor Pro? =

No. LoopKit works with the free version of Elementor.

= Is there a settings page? =

No, deliberately. Everything is configured on the widget in the Elementor panel, so your settings travel with the page. The LoopKit page in the admin menu is for getting started, documentation, support and the changelog; it has nothing to configure.

= Is there a shortcode? =

No. LoopKit is an Elementor widget.

= Does it work with High-Performance Order Storage? =

Yes. LoopKit declares HPOS compatibility. It only reads products, never orders.

= Where are saved card presets stored? =

In a single WordPress option, shared by every carousel on the site. Saving or deleting one needs the capability to edit other people's posts (Editors and Administrators), because a change reaches pages other people wrote. Deleting the plugin removes the option.

= Does it work with WPML or Polylang? =

Yes. With WPML, the carousel's screen reader name and the sale badge text appear in the translation editor. With Polylang, translate the page as usual; every carousel setting travels with it. Product queries follow the language through WooCommerce.

= Can I use more than one carousel on a page? =

Yes. Each carousel is independent.

== Screenshots ==

1. A product carousel on the storefront, using the Classic preset.
2. Live editing: switching the preset redraws the carousel in the Elementor canvas with no reload.
3. The Card Builder: arrange elements across the image, content and hover zones.
4. Product query controls, with six sources, filters and ordering.
5. Style tab navigation controls for arrows, dots and the focus ring.
6. Keyboard use: the pagination dots are one Tab stop, with arrow keys and a visible focus ring.
7. The LoopKit page: a quick start, what is included, the tested themes and the changelog.
8. The Category Carousel widget: product categories or brands, each card linking to its archive.
9. Brand and SKU on the card, new in 1.2.0.
10. The stock bar and the sale countdown, new in 1.3.0: how much stock has gone, and how long a scheduled sale has left.

== Changelog ==

= 1.5.0 =
Adds carousel layouts. Five of them, all in Pro.

* New: a Layout control on the carousel. Slider is the free layout and works exactly as before.
* New (Pro): **Ticker** — a continuous marquee rather than a slider. Pauses on hover, on keyboard focus, and from a button that is always on screen, and does not move at all for anyone who asks for reduced motion.
* New (Pro): **Vertical** — the carousel scrolls up and down instead of across.
* New (Pro): **Coverflow** — the centred product sits in front, its neighbours angled behind it.
* New (Pro): **Multi-row** — two rows of products scrolling together.
* New (Pro): **Thumbnails** — the pagination dots become the products themselves. The strip is one keyboard stop with arrow keys between the thumbnails, not a second carousel to tab through.
* New: the `loopkit_layouts` filter, so a developer can register a layout of their own, with its own Swiper options.
* Each layout downloads only what it needs. Vertical and Thumbnails add nothing at all; Ticker adds 358 bytes, Multi-row 1.1 KB, Coverflow 1.4 KB. A page with no carousel still downloads none of it.
* A page saved with a Pro layout keeps rendering if the licence lapses — it draws as a slider, and the saved setting is never rewritten, so re-licensing restores it untouched.

= 1.4.2 =
Fixes a conflict with Elementor's own carousels that could collapse a LoopKit carousel to a single column.

* Fixed: LoopKit's slides used Swiper's default class names, which Elementor's own carousel stylesheet also styles. On a page where a LoopKit carousel sat above an Elementor one, every slide stretched to full width and the carousel showed one product at a time. The editor used a different stylesheet order and looked correct, so the problem only appeared on the published page.
* Fixed: a carousel loaded after the page — inside an Elementor Pro Loop Grid using Load More, or any AJAX-inserted content — was never started, leaving a clipped row with dead arrows.
* Fixed: the Category Carousel stopped updating in the Elementor canvas after its first render.
* Fixed: arrows placed over the slides could be covered by them, so a click opened the product instead of moving the carousel.
* Fixed: a memory leak when a carousel was removed before it scrolled into view.
* The changelog on the LoopKit page is now a scrollable panel instead of growing without end.

= 1.4.1 =
Fixes the admin behaviour 1.4.0 changed by accident, and two bugs it exposed.

* Activation no longer redirects anywhere. 1.4.0 shipped the licensing SDK with its defaults, which sent people to an opt-in screen before they had seen the plugin, and that screen replaced the LoopKit page.
* No dashboard banner, no menu badge, and no survey when you deactivate. The 7-day trial that triggered the banner is gone; a 14-day refund covers the same ground.
* Opting in to diagnostics is still offered on the LoopKit page, and is still entirely optional.
* Fixed: with no active licence, editing any setting on a carousel that used a Pro preset silently reset that preset and saved the change. Existing pages are never altered now.
* Fixed: sale countdowns inside a looping carousel's duplicate slides stayed frozen on the server-rendered date.
* Fixed: the LoopKit page said Pro was unreleased and not for sale, which was no longer true.
* Licence checks no longer run while a page renders on the front end.

= 1.4.0 =
* New: LoopKit Pro, with sixteen further card presets — twenty-four in total. The free version keeps every element, preset and accessibility feature it had.
* The free build is unchanged in what it can do. Pro presets appear in the Card Builder marked as Pro; nothing you have already built changes.
* Licensing is handled by Freemius. The opt-in is skippable, and declining it leaves the plugin working exactly as before.

= 1.3.0 =
* New: a Stock bar element, showing how much of a product's stock has gone, with an optional threshold so it appears only once stock runs low.
* New: a Sale countdown element for scheduled sales, ticking down to the end of the sale. The digits are hidden from screen readers, which read the end date once instead of a value every second.
* Both elements were planned for Pro and ship free. Existing carousels are unchanged: new elements are offered in the Card Builder and placed by nobody.
* Fixed: the LoopKit page claimed the Card Builder had eight elements. It has had ten since 1.2.0, and twelve now.

= 1.2.0 =
* New: a Brand element, reading WooCommerce's product brands, with a filter for third-party brand taxonomies.
* New: an SKU element, with an optional label.
* Fixed: changing a control stopped redrawing the product carousel in the Elementor canvas. A variable name introduced in 1.1.0 collided with one in the card template, which broke the preview script. Carousels on published pages were never affected.

= 1.1.0 =
* New: a Category Carousel widget for product categories and brands, with image, name and product count.
* New: `loopkit_card_stack_for_product` filter, so a single carousel can draw different products differently.
* New: `Query_Source` interface and the `loopkit_query_sources` filter, for registering your own product source.
* New: `loopkit_term_taxonomies` and `loopkit_term_query_args` filters for the category carousel.

= 1.0.1 =
* Added a link to the one-minute video tour on the LoopKit page.

= 1.0.0 =
* A Product Carousel widget for Elementor that redraws in the canvas as you change any control.
* Card Builder with eight elements across image, content and hover zones, with per-device hiding.
* Eight card presets, plus presets you save from the panel and reuse across the site.
* Six product sources with category, tag, product type and stock filters.
* Six arrow styles and positions, dots, fraction and progress pagination, autoplay with a pause button.
* Six hover effects, custom easing, a staggered entrance and adjustable drag resistance.
* WCAG AA accessibility: labelled region and slides, inert off-screen slides, single-tab-stop dots.
* Right-to-left layouts, translation files, and WPML and Polylang support.
* A LoopKit admin page with a quick start, documentation, support and this changelog.

== Upgrade Notice ==

= 1.5.0 =
Adds a Layout control with five Pro layouts: Ticker, Vertical, Coverflow, Multi-row and Thumbnails. Existing carousels are unchanged — Slider is the default and behaves exactly as before.

= 1.4.2 =
Fixes a conflict with Elementor's own carousels that could show only one product per slide, and starts carousels that load after the page.

= 1.4.1 =
Restores the quiet admin: no activation redirect, no banners, no deactivation survey. Fixes a bug where an inactive licence could reset a card preset you had already saved.

= 1.4.0 =
Adds LoopKit Pro with sixteen more card presets. The free version loses nothing and existing carousels are unchanged.

= 1.3.0 =
Adds Stock bar and Sale countdown card elements, both of which were planned for Pro. Existing carousels are unchanged.

= 1.2.0 =
Adds Brand and SKU card elements, and restores live editing in the Elementor canvas, which 1.1.0 broke. Carousels on published pages were never affected.

= 1.1.0 =
Adds a Category Carousel widget, plus filters for custom product sources and brand taxonomies.

= 1.0.0 =
Initial release.
