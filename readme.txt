=== Post Visibility Control ===
Contributors: fernandot, ayudawp
Tags: visibility, exclude, search, archive, hide posts
Requires at least: 5.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.1.1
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

= Does this affect SEO? =

Hidden or excluded content can still be indexed by search engines if accessible via direct URL. Consider using noindex if you want to prevent indexing.

== Screenshots ==

1. Visibility options in Classic Editor
2. Visibility options in Block Editor (Gutenberg)

== Changelog ==

= 1.1.1 =
* Fix: In the Classic Editor, the Visibility Control heading and description lost their spacing on WordPress 7.1, which added new style rules to the Publish box visibility controls.
* Fix: The activation notice still pointed to the old location of the block editor options, the status popup, instead of the Summary panel where they have lived since 1.1.0.

= 1.1.0 =
* Improved: Block editor integration rebuilt on the official PluginPostStatusInfo API. The options now live in the Summary panel of the settings sidebar instead of being injected into the status popup.
* Improved: Tested up to WordPress 7.1.
* Fix: Visibility options did not appear in the block editor when the admin language was other than English or Spanish.
* Fix: After an archive or search query, the visibility exclusion leaked into every later query of the same request, so hidden posts could vanish from unrelated queries such as featured post blocks. The exclusion is now scoped to the query it targets.
* Fix: PHP 8.5 deprecation notice (null used as array offset) on admin screens without a post type context.

For older changelog entries, please check the [changelog.txt](https://plugins.svn.wordpress.org/post-visibility-control/trunk/changelog.txt) file

== Upgrade Notice ==

= 1.1.1 =
Fixes the spacing of the Visibility Control options in the Classic Editor on WordPress 7.1, and corrects the activation notice, which still described the old location of the block editor options.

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