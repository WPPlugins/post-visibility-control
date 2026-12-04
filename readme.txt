=== Post Visibility Control ===
Contributors: fernandot, ayudawp
Tags: visibility, exclude, search, archive, hide posts
Requires at least: 5.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Control post visibility in archives and search results for all content types.

== Description ==

Post Visibility Control adds visibility options to posts, pages, and custom post types. Control exactly where your content appears without making it private.

The plugin integrates seamlessly into the native WordPress interface. In the Block Editor (Gutenberg), you will find the options in the Summary panel of the settings sidebar, together with the rest of the status controls. In the Classic Editor, the options appear within the Visibility section of the Publish metabox, right where you would expect them.

**Features:**

* Works with posts, pages, and custom post types
* Four visibility options: Visible, Archive only, Search only, Hidden
* Compatible with both Classic Editor and Block Editor (Gutenberg)
* Hidden content remains accessible via direct URL
* Automatically excludes WooCommerce products (they have their own visibility)
* Lightweight and follows WordPress coding standards
* Translation ready

**Visibility Options:**

* **Visible** - Content appears in archives and search results (default)
* **Archive only** - Content appears in archives but not in search results
* **Search only** - Content appears in search results but not in archives
* **Hidden** - Content is hidden from archives and search, accessible only via direct link

**Use Cases:**

* Hide landing pages from blog archives
* Exclude specific posts from search results
* Create content accessible only via direct links
* Control which posts appear on your homepage

== How to Use ==

**Block Editor (Gutenberg):**

1. Edit any post or page
2. Open the settings sidebar (gear icon) and select the document tab (Post or Page)
3. In the Summary panel you will see "Visibility Control" with four radio buttons
4. Select your preferred visibility option
5. Save or publish your post

**Classic Editor:**

1. Edit any post or page
2. In the Publish metabox (right sidebar), find the "Visibility" section
3. Click "Edit" next to Visibility if needed to expand the options
4. Below the standard WordPress visibility options, you will find "Visibility Control"
5. Select your preferred option from the radio buttons
6. Save or publish your post

== Installation ==

1. Upload the `post-visibility-control` folder to `/wp-content/plugins/`
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Edit any post or page and find the visibility control options in the Visibility section (Classic Editor) or the Summary panel (Block Editor)

== Frequently Asked Questions ==

= Where do I find the visibility options? =

In the Block Editor (Gutenberg): Edit your post and open the settings sidebar. The Visibility Control options appear in the Summary panel with four radio buttons.

In the Classic Editor: Edit your post and look at the Publish metabox in the right sidebar. The Visibility Control options appear within the Visibility section, below the standard WordPress visibility settings.

= Does this work with custom post types? =

Yes, the plugin automatically supports all public custom post types that use the editor.

= Will hidden content still be accessible? =

Yes, hidden content is only removed from archives and search results. Anyone with the direct URL can still access the content.

= Does this work with WooCommerce products? =

WooCommerce products are excluded because they have their own built-in visibility feature.

= Is the plugin compatible with caching plugins? =

Yes, but you may need to clear your cache after changing visibility settings.

= Does this work with the random content links of WordPress 7.2? =

Yes, and there is nothing to set up. Hidden and search only content never comes out of them.

= My theme shows a hidden post in its recent or related posts. What now? =

It should not any more: the plugin also filters the listings that themes and plugins build with get_posts(). If one still shows it, that listing is probably not built with a WordPress query, so please open a thread in the support forum. Developers can leave a single query out with the ayudawp_pvc_exclude_by_id filter.

= Does this affect SEO? =

Hidden or excluded content can still be indexed by search engines if accessible via direct URL. Consider using noindex if you want to prevent indexing.

= What happens to my visibility settings if I delete the plugin? =

They go with it. Deleting removes the plugin's options and the visibility of every post, in every site of a network, and WordPress asks before it does. Deactivating removes nothing, so deactivate instead if you only want to stop the filtering for a while.

== Screenshots ==

1. Visibility options in Classic Editor
2. Visibility options in Block Editor (Gutenberg)

== Changelog ==

= 1.2.0 =
Hidden content now also stays out of listings built with get_posts, such as the recent or related posts of many themes, and out of the random content links of WordPress 7.2. Tested up to 7.2.

* New: The visibility setting now reaches the listings built with get_posts() and wp_get_recent_posts(), which many themes and plugins use for recent or related posts. Those queries run with suppress_filters, so they never reached the WHERE clause the plugin used, and hidden content kept showing up in them. Code that looked up a hidden post with get_posts(), by title or by a list of IDs, will not find it any more either, WP-CLI commands and cron jobs included: the new ayudawp_pvc_exclude_by_id filter is the way back for a single query. The list of excluded IDs is cached, and the plugin keeps one autoloaded option, ayudawp_pvc_excluded_ids_version, to drop that cache the moment a visibility changes.
* New: Support for the random content links of WordPress 7.2. Hidden and search only content never comes out of them, the ten minute fallback pool included: the excluded IDs now travel inside the query, so a pool selected before a post was hidden cannot keep serving it.
* New: Two filters for developers. ayudawp_pvc_exclude_by_id leaves one query out of the exclusion by ID, and ayudawp_pvc_max_inline_excluded_ids caps how many IDs travel inside a query, which is 1000 by default.
* New: Deleting the plugin now removes everything it wrote: its two options and the visibility of every post, in every site of a network. Deactivating it removes nothing, and WordPress asks before it deletes anything. So if you only want to stop the filtering for a while, deactivate the plugin instead of deleting it: reinstalling starts from scratch and every post goes back to being visible.
* Improved: Tested up to WordPress 7.2.
* Improved: Writing the visibility of a post now asks for permission to edit that very post, instead of the generic permission to edit posts.
* Improved: The Classic Editor options are built as nodes instead of as a string of HTML, which is what the block editor ones have done since 1.1.0.
* Improved: The option that remembers the dismissed activation notice is now always there and autoloaded. It was deleted on activation and saved without autoload when dismissed, and both of those made every visit to the Plugins screen pay a database query for it.

For older changelog entries, please check the [changelog.txt](https://plugins.svn.wordpress.org/post-visibility-control/trunk/changelog.txt) file

== Upgrade Notice ==

= 1.2.0 =
Hidden content now also stays out of listings built with get_posts, such as the recent or related posts of many themes, and out of the random content links of WordPress 7.2. Tested up to 7.2.

== Support ==

Need private support or custom development?

Do you need one-on-one help, priority troubleshooting, or a custom feature, integration, or tweak built specifically for your site? I offer private support and custom development. Just [contact me](mailto:post-visibility-control@ayudawp.com) and tell me what you need.

Need help or have suggestions?

* [Official website](https://servicios.ayudawp.com)
* [WordPress support forum](https://wordpress.org/support/plugin/post-visibility-control/)
* [YouTube channel](https://www.youtube.com/AyudaWordPressES)
* [Documentation and tutorials](https://ayudawp.com)

Love the plugin? Please leave us a 5-star review and help spread the word!

== About AyudaWP ==

We are specialists in WordPress security, SEO, and performance optimization plugins. We create tools that solve real problems for WordPress site owners while maintaining the highest coding standards and accessibility requirements.