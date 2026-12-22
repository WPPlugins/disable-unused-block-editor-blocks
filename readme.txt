=== Disable Unused Block Editor Blocks ===
Contributors:		kubiq
Donate link:		https://www.paypal.me/jakubnovaksl
Tags:				gutenberg, disable gutenberg blocks, manage blocks, find used and unused blocks
Tested up to:		7.2
Requires at least:	5.6
Requires PHP:		5.6
Stable tag:			5.8
License:			GPLv2 or later
License URI:		http://www.gnu.org/licenses/gpl-2.0.html

Remove unused or unwanted blocks from Gutenberg block editor


== Description ==

Disable Unused Block Editor Blocks is a must-have tool for any WordPress website built with Gutenberg Block Editor.
Manage your blocks and enable or disable any block globally.

But how would you know which block you can disable?
What if you disable something that is used somewhere and it will break your website layout?
No worries!
This plugin will show you which block is already used in any post, page, custom post type or even in widgets and sidebars, so you can easily decide if it is safe to disable that block.

<ul>
	<li>list of all blocks with their icons, titles, names and descriptions divided into categories</li>
	<li>globally enable or disable any block</li>
	<li>works with reusable or nested blocks and even with blocks used in widget areas</li>
	<li>works with custom blocks, any additional block plugins and even with blocks created with Advanced Custom Fields (ACF)</li>
	<li>see whether the block is used somewhere, so you will never disable wrong block and break something on your website</li>
</ul>

<strong>PRO version features (<a href="https://wp-speedup.eu/shop/wordpress-plugins/pro-plugins/disable-unused-block-editor-blocks-pro/" target="_blank">BUY HERE</a>):</strong>

<ul>
	<li>see a detailed usage report - where exactly is the block used and you can directly visit or edit that post</li>
	<li>see all styles and variations for every single block</li>
	<li>work with groups - group blocks by category, activation status or usage status</li>
	<li>filter blocks by activation status, usage status, category, source, variations and styles - filters can be combined with each other, with groups and with search</li>
	<li>enable or disable all blocks in a group with a single click</li>
	<li>search and filter blocks by name, title or description</li>
	<li>change post statuses applied for usage status detection - in free version it is set to publish, future, draft, pending and private</li>
	<li>export and import settings</li>
	<li>force disable blocks defined in theme disabled_blocks.json file</li>
	<li>manage core/embed variations as separate blocks</li>
</ul>


== Installation ==

1. Upload the plugin files to the `/wp-content/plugins/` directory, or install the plugin through the WordPress plugins screen directly.
2. Activate the plugin through the 'Plugins' screen in WordPress


== Changelog ==

= 5.8 =
* Tested on WP 7.2
* usage detection is much faster - all content is scanned in a few requests
* usage detection now includes theme template files and patterns used in them
* fix false usage of blocks with similar names (e.g. button / buttons)
* fix usage of blocks with "core/" inside of their namespace
* fix lost changes when toggling more blocks quickly, switch is reverted if saving fails
* fix wrong icons of some blocks and prepare icons for React 19
* fix cached admin scripts and styles after plugin update
* fix translations from translate.wordpress.org - text domain changed to plugin slug
* security: check user permissions in all requests, escape block titles
* clean up settings after uninstall, blocks settings are kept if PRO version is installed

= 5.7 =
* Tested on WP 6.9

= 5.6 =
* Tested on WP 6.5

= 5.5 =
* skip widgets scanning if current theme doesn't support widgets

= 5.4 =
* Tested on WP 6.4

= 5.3 =
* Tested on WP 6.3
* PRO version promo notice

= 5.2 =
* fix for loading block icons

= 5.1 =
* JS fix to make it works with more plugins
* PHP fix to make it works for blocks with missing title attribute

= 5.0 =
* teston on WP 6.1
* fix missing block categories
* fix missing block icons
* fix used status for ACF custom blocks
* remove undefined block descriptions
* hide category slug if same as name

= 4.0 =
* force type array for JS variable

= 3.0 =
* core improvements : better dependency management, simpler unregister script

= 2.0 =
* teston on WP 5.9
* fix loading for widgets screen and FSE editor
* added minified JS version

= 1.0 =
* Release