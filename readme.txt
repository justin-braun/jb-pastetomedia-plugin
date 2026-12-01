=== JB Paste to Media ===
Tags: paste, clipboard, images, media library, screenshot
Requires at least: 6.4
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 0.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Paste clipboard images into posts, pages and the Media Library, with automatic filenames, alt text, captions and folders.

== Description ==

Copy a screenshot or an image and paste it into a post or page. JB Paste to Media uploads it to the Media Library and inserts it at the cursor.

* Works in the block editor and in the Classic editor / Classic block.
* Paste into the Media Library, the Add Media File screen or the media popup to save an image without putting it in a post.
* Filename, alt text, title, caption and description templates with tokens such as `{post_slug}`, `{post_title}`, `{date}`, `{time}`, `{user}` and `{rand}`.
* Saves pasted images to a subfolder of `wp-content/uploads`, for example `pasted/{year}/{month}`.
* By default, a dialog lets you review the name and text before each upload. You can switch it off to upload straight away using the templates.
* Optional conversion to JPEG or WebP in the browser, with a quality setting and a maximum width.
* No external services, no tracking.

== Installation ==

1. Upload the plugin zip via Plugins > Add New > Upload Plugin, then activate it.
2. Configure it under Settings > Paste to Media.

= Updates from GitHub =

The plugin updates itself from its public GitHub Releases, with no setup. WordPress shows new versions on the Plugins and Updates screens, and the plugin's auto-update setting works as usual. To switch this off, add `define( 'JBPTM_DISABLE_GITHUB_UPDATES', true );` to wp-config.php.

== Frequently Asked Questions ==

= Does it change drag-and-drop uploads? =

No. Only images pasted from the clipboard are affected.

= What happens when I paste text that includes images (from Word or a web page)? =

WordPress handles it as usual. The plugin only takes over when the clipboard holds just an image.

== Changelog ==

= Unreleased =
* Added: Paste images straight into the Media Library, the Add Media File screen and the media popup.
* Fixed: The review dialog no longer shows a stray dash in the filename when there is no post title.

= 0.2.0 =
* Added: Automatic updates from GitHub Releases.
* Changed: New installs show the review dialog when pasting by default.
* Changed: Tested up to WordPress 7.1.

= 0.1.0 =
* Added: Paste images from the clipboard at the cursor in the block and Classic editors.
* Added: Filename, alt, title, caption, description and upload subfolder templates.
* Added: Optional review dialog and JPEG/WebP conversion with a max width.
