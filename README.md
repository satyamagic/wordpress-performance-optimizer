# Performance Optimizer

**Author:** Satya Nagara  
**Version:** 1.0.0  
**Requires WordPress:** 5.8 or higher  
**License:** GPLv2 or later  

## Description

Performance Optimizer is a lightweight, production-ready WordPress plugin designed to dramatically improve your site's frontend performance, Core Web Vitals scores, and database efficiency. Built with performance-first thinking, this plugin implements industry-standard optimizations without relying on external libraries or frameworks.

This plugin is ideal for:
- Site owners who want better Google PageSpeed scores
- Developers building performance-conscious WordPress sites
- Agencies managing multiple client websites
- Anyone serious about Core Web Vitals and SEO

## Features

### Asset Optimization
- **Defer non-critical JavaScript** – Prevent render-blocking JS from delaying page loads
- **Async script loading** – Load selected scripts asynchronously for better parallelization
- **Remove unused WordPress scripts** – Strip out unnecessary default WordPress assets
- **CSS/JS minification** – Optional safe minification to reduce file sizes

### Image Optimization
- **Native lazy-loading enhancements** – Leverage WordPress's built-in lazy loading
- **Disable emoji scripts** – Remove bloated emoji detection scripts
- **Optimize image attributes** – Improve Largest Contentful Paint (LCP) metrics

### Database Optimization
- **Automated scheduled cleanup** – Keep your database lean with WP-Cron
  - Remove old post revisions
  - Clean auto-drafts
  - Delete spam and trashed comments
  - Clear expired transients
- **Manual cleanup trigger** – Run database optimization on-demand

### HTML Output Optimization
- **Remove unnecessary meta tags** – Clean up WordPress head output
- **Disable oEmbed** – Remove unused oEmbed discovery links
- **Streamlined HTML** – Reduce page weight with safe head cleanup

### Performance Diagnostics
- **Core Web Vitals hints** – Quick insights into performance metrics
- **Asset counter** – See how many scripts and styles are loaded
- **Optimization status** – Dashboard showing what's enabled

## Why This Plugin Exists

Most performance plugins are bloated with features you don't need, bundle external libraries, or implement aggressive caching that can break sites. Performance Optimizer takes a different approach:

- **Native WordPress solutions** – Uses WordPress hooks and filters properly
- **No dependencies** – Zero third-party libraries or frameworks
- **Safe by default** – All optimizations are reversible and tested
- **Standards-compliant** – Follows WordPress coding standards and best practices
- **Lightweight** – Minimal overhead, maximum impact

This plugin focuses on fixing the most common performance bottlenecks without the complexity of caching layers or CDN integrations.

## Installation

### From WordPress Admin (Once Published)
1. Navigate to **Plugins → Add New**
2. Search for "Performance Optimizer"
3. Click **Install Now**
4. Click **Activate**

### Manual Installation
1. Download the plugin files
2. Upload the `performance-optimizer` folder to `/wp-content/plugins/`
3. Activate the plugin through the **Plugins** menu in WordPress

### From GitHub
```bash
cd wp-content/plugins
git clone https://github.com/satyanagara/performance-optimizer.git
cd performance-optimizer
```
Then activate via WordPress admin.

## Usage

### Initial Setup
1. Go to **Settings → Performance Optimizer**
2. Review the available optimization options
3. Enable the features you need (start with safe defaults)
4. Click **Save Changes**

### Recommended Settings

For most sites, these settings provide the best balance of performance and compatibility:

✅ **Enable these first:**
- Defer non-critical JavaScript
- Remove emoji scripts
- Clean HTML head output
- Enable image lazy-loading enhancements

⚠️ **Test carefully:**
- Remove jQuery Migrate (may break older themes/plugins)
- CSS/JS minification (test thoroughly on staging)

🔧 **Enable for maintenance:**
- Schedule database cleanup (weekly or monthly)

### Database Cleanup

The database cleanup runs automatically based on your schedule, but you can also trigger it manually:

1. Go to **Settings → Performance Optimizer**
2. Scroll to **Database Optimization**
3. Click **Clean Database Now**
4. Review the cleanup report

### Monitoring Performance

Use the built-in diagnostics panel to:
- View the count of enqueued scripts and styles
- Check which optimizations are active
- Get Core Web Vitals recommendations

## Safety & Compatibility

### Safe by Design
- **All changes are reversible** – Simply disable options or deactivate the plugin
- **No file modifications** – The plugin doesn't alter your theme or core files
- **Selective optimization** – Choose only the features you need
- **Proper hooks** – Uses WordPress filters and actions correctly

### What Gets Changed
- Enqueued scripts and styles (via filters)
- HTML head output (via actions)
- Database records (only cleanup tasks you enable)

### What Doesn't Get Changed
- Theme files
- Plugin files
- WordPress core files
- Media library files
- .htaccess or server configuration

### Compatibility
- Works with any properly coded WordPress theme
- Compatible with major page builders (Elementor, Gutenberg, etc.)
- Plays nice with caching plugins (W3 Total Cache, WP Super Cache, etc.)
- Tested with popular SEO plugins (Yoast, Rank Math, etc.)

### Best Practices
1. **Test on staging first** – Always test optimizations before deploying to production
2. **Enable incrementally** – Turn on one feature at a time and test
3. **Monitor Core Web Vitals** – Use Google PageSpeed Insights or Search Console
4. **Backup before database cleanup** – Though safe, always have backups

## Roadmap

### Planned Features (v1.1+)
- [ ] Critical CSS generation (inline above-the-fold styles)
- [ ] Preconnect/DNS-prefetch management
- [ ] Resource hints (preload, prefetch)
- [ ] Font display optimization
- [ ] Advanced lazy-loading options
- [ ] Performance metrics dashboard integration
- [ ] WP-CLI commands for cleanup operations
- [ ] Multisite support enhancements

### Under Consideration
- REST API optimizations
- Heartbeat control
- Limit post revisions
- Disable pingbacks/trackbacks
- Google Fonts optimization

## Support

- **Documentation:** [GitHub Wiki](https://github.com/satyanagara/performance-optimizer/wiki)
- **Issues:** [GitHub Issues](https://github.com/satyanagara/performance-optimizer/issues)
- **Support Forum:** [WordPress.org Support](https://wordpress.org/support/plugin/performance-optimizer)

## Contributing

Contributions are welcome! Please:
1. Fork the repository
2. Create a feature branch
3. Follow WordPress coding standards
4. Test thoroughly
5. Submit a pull request

## Credits

**Developed by:** Satya Nagara  
**License:** GPL v2 or later  
**Plugin URI:** https://github.com/satyanagara/performance-optimizer

## License

This plugin is licensed under the GPL v2 or later.

```
Performance Optimizer
Copyright (C) 2026 Satya Nagara

This program is free software; you can redistribute it and/or modify
it under the terms of the GNU General Public License as published by
the Free Software Foundation; either version 2 of the License, or
(at your option) any later version.

This program is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
GNU General Public License for more details.
```

## Changelog

### 1.0.0 (2026-01-06)
* Initial release
* Asset optimization (defer/async JS, remove unused scripts)
* Image optimization (lazy-loading, emoji removal)
* Database cleanup (revisions, drafts, comments, transients)
* HTML output optimization
* Performance diagnostics dashboard
* WordPress.org submission ready

---

**Made with ⚡ by developers who care about performance.**
