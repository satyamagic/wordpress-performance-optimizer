=== Performance Optimizer ===
Contributors: satyanagara
Tags: performance, optimization, speed, core web vitals, database cleanup
Requires at least: 5.8
Tested up to: 6.4
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Lightweight WordPress performance optimization plugin focused on Core Web Vitals, asset optimization, and database hygiene.

== Description ==

Performance Optimizer is a production-ready WordPress plugin that dramatically improves your site's frontend performance, Core Web Vitals scores, and database efficiency. Built with performance-first thinking, it implements industry-standard optimizations without external libraries or frameworks.

= Why Choose Performance Optimizer? =

* **Native WordPress solutions** – Uses WordPress hooks and filters properly
* **No dependencies** – Zero third-party libraries or frameworks
* **Safe by default** – All optimizations are reversible and tested
* **Lightweight** – Minimal overhead, maximum impact
* **Standards-compliant** – Follows WordPress coding standards

= Key Features =

**Asset Optimization**
* Defer non-critical JavaScript
* Async loading for selected scripts
* Remove unused WordPress scripts and styles
* Optional CSS/JS minification (safe approach)

**Image Optimization**
* Native lazy-loading enhancements
* Disable emoji scripts (reduces HTTP requests)
* Optimize image attributes for LCP improvements

**Database Optimization**
* Scheduled cleanup via WP-Cron
* Remove post revisions, auto-drafts
* Clean spam and trashed comments
* Clear expired transients
* Manual cleanup trigger

**HTML Output Optimization**
* Remove unnecessary meta tags
* Disable oEmbed discovery links
* Clean head output safely

**Performance Diagnostics**
* Display Core Web Vitals hints
* Show enqueued scripts/styles count
* Optimization status summary

= Perfect For =

* Site owners who want better Google PageSpeed scores
* Developers building performance-conscious sites
* Agencies managing multiple client websites
* Anyone serious about Core Web Vitals and SEO

== Installation ==

= Automatic Installation =

1. Log in to your WordPress admin panel
2. Navigate to Plugins → Add New
3. Search for "Performance Optimizer"
4. Click "Install Now" and then "Activate"

= Manual Installation =

1. Download the plugin ZIP file
2. Log in to your WordPress admin panel
3. Navigate to Plugins → Add New → Upload Plugin
4. Choose the ZIP file and click "Install Now"
5. Activate the plugin

= After Activation =

1. Go to Settings → Performance Optimizer
2. Enable the optimizations you need
3. Click "Save Changes"
4. Test your site thoroughly

== Frequently Asked Questions ==

= Will this plugin break my site? =

No. Performance Optimizer uses safe, WordPress-native optimizations. All changes are reversible – simply disable options or deactivate the plugin. We recommend testing on a staging site first.

= Do I need a caching plugin? =

This plugin complements caching plugins but doesn't replace them. Performance Optimizer focuses on asset optimization, database cleanup, and HTML optimization, while caching plugins handle page caching.

= Will this work with my theme and plugins? =

Yes. Performance Optimizer works with any properly coded WordPress theme and is compatible with major page builders (Elementor, Gutenberg, etc.) and popular plugins.

= How often does the database cleanup run? =

You can configure the cleanup schedule (daily, weekly, or monthly) in the plugin settings. You can also trigger manual cleanup anytime.

= Does this plugin modify my files? =

No. The plugin doesn't alter theme files, plugin files, or WordPress core files. All optimizations are applied via WordPress hooks and filters.

= What about hosting performance? =

This plugin optimizes WordPress itself. For best results, combine it with quality hosting, a CDN, and caching plugins.

= Can I use this on WooCommerce sites? =

Yes. The plugin is compatible with WooCommerce and other e-commerce plugins. Test carefully with checkout pages.

= Is this plugin translation-ready? =

Yes. Performance Optimizer is fully internationalized and ready for translation.

= Will this improve my Core Web Vitals scores? =

Yes. The plugin specifically addresses common Core Web Vitals issues:
* **LCP** – Optimized asset loading and image attributes
* **FID** – Deferred JavaScript execution
* **CLS** – Reduced render-blocking resources

= How do I test if optimizations are working? =

Use Google PageSpeed Insights, GTmetrix, or WebPageTest to measure performance before and after enabling optimizations.

== Screenshots ==

1. Main settings page with all optimization options
2. Database cleanup interface with manual trigger
3. Performance diagnostics dashboard
4. Asset optimization settings panel

== Changelog ==

= 1.0.0 (2026-01-06) =
* Initial release
* Asset optimization features (defer/async JS, remove unused scripts)
* Image optimization (lazy-loading enhancements, emoji removal)
* Database cleanup (revisions, auto-drafts, spam comments, transients)
* HTML output optimization (clean head, disable oEmbed)
* Performance diagnostics dashboard
* Admin settings interface
* WordPress.org submission ready
* Full internationalization support

== Upgrade Notice ==

= 1.0.0 =
Initial release of Performance Optimizer. A lightweight, safe, and effective WordPress performance plugin.

== Support ==

For support, please visit:
* [WordPress.org Support Forum](https://wordpress.org/support/plugin/performance-optimizer)
* [GitHub Issues](https://github.com/satyanagara/performance-optimizer/issues)

== Privacy Policy ==

Performance Optimizer does not:
* Collect or store any user data
* Use cookies or tracking
* Connect to external services
* Send data to third parties

All optimizations are performed locally on your WordPress installation.

== Credits ==

Developed by Satya Nagara with a focus on performance and WordPress best practices.
