# Link Previews

*Link Previews* is a WordPress plugin that adds Open Graph tags for Facebook, Twitter, iMessage, and others to build a fancy card with a title, a summary, and an image. If a theme doesn't use Link Previews' `link_previews_image` filter, the previews fall back to the page's featured image.

The summary comes from the page's excerpt or content, trimmed to 30 words, and generally doubles as the meta description. The image is the page's featured image, unless a theme provides another image through a filter.


## But why?

Alternatives include [Yoast](https://wordpress.org/plugins/wordpress-seo/), [WP Social Preview](https://wordpress.com/plugins/wp-social-preview), [Social Preview and Open Graph Tags](https://wordpress.org/plugins/wonderm00ns-simple-facebook-open-graph-tags/), [Jetpack Social](https://wordpress.org/plugins/jetpack-social/), [Rank Math](https://wordpress.org/plugins/seo-by-rank-math/), and [All in One SEO](https://wordpress.org/plugins/all-in-one-seo-pack/), and Link Previews is light and simple in comparison. It does one thing, and it does it well. No settings, no upsells, and nothing saved in your database.


## Examples
Here is the ClimbPDX "About" page at https://climbpdx.org/about in three different configurations:

| Default WordPress behavior | With Link Previews | With a theme using `link_previews_image` |
|:---:|:---:|:---:|
| [![Messages default preview](docs/screenshots/compose-messages-default-v3.png)](docs/screenshots/compose-messages-default-v3.png) | [![Messages featured-image preview](docs/screenshots/compose-messages-plugin-v3.png)](docs/screenshots/compose-messages-plugin-v3.png) | [![Messages theme-generated preview](docs/screenshots/compose-messages-theme-v3.png)](docs/screenshots/compose-messages-theme-v3.png) |
| [![Facebook default preview](docs/screenshots/compose-facebook-default-v3.png)](docs/screenshots/compose-facebook-default-v3.png) | [![Facebook featured-image preview](docs/screenshots/compose-facebook-plugin-v3.png)](docs/screenshots/compose-facebook-plugin-v3.png) | [![Facebook theme-generated preview](docs/screenshots/compose-facebook-theme-v3.png)](docs/screenshots/compose-facebook-theme-v3.png) |

Messages on iOS (top) and Facebook mobile (bottom). The link preview cards on the right are real, but the Messages and Facebook UIs are mockups from DALL-E and not actual screenshots.

Link Previews provides the page title, summary, and featured image as metadata. In the last column, the theme draws an image from the page title, photo, and summary, then provides it through `link_previews_image`.

Smith Rock photo by [Ashley Nicole](https://unsplash.com/photos/a-river-with-a-rock-cliff-and-trees-on-the-side-NNyGgx4yUlM).


## Quick start

1. Copy the `link-previews` folder into `wp-content/plugins` or install the zip under Plugins -> Add new.
2. Activate *Link Previews* under Plugins.
3. Assign a featured image to a post. That's the image people see when the link is shared.

[INSTALL.md](INSTALL.md) covers the requirements and how to check the tags.


## What's in a preview

| Part | Where it comes from |
|---|---|
| Title | The page's document title. The separator beside the site name is shown as a pipe (iMessage cuts the site name off otherwise), and `og:site_name` is left out for the same reason. |
| Summary | The excerpt, or else the content with headings skipped, trimmed to 30 words. Category, tag, and taxonomy pages use their description, also trimmed to 30 words. The site tagline fills in when there's nothing else. |
| Image | The featured image. A theme can provide a fallback or its own image. |
| Address | The canonical URL for singular pages, the home URL for the front page, or the request path for other pages (without query parameters). |

The summary is also printed as the meta description for search engines.

Some pages get no preview at all. These are drafts, private and password-protected posts, search results, missing pages, and pages marked `noindex`. The Events Calendar's event archive is an exception: it keeps its preview unless the whole site is hidden from search engines.


## Images for pages without one

A theme can provide a fallback image with the `link_previews_fallback_image` filter. It takes an address and not a file.

```php
add_filter( 'link_previews_fallback_image', fn() => array(
	'url'    => get_theme_file_uri( 'social.jpg' ),
	'width'  => 1200,
	'height' => 630,
	'alt'    => 'A description of the image',
) );
```


## A theme's own image

A theme can replace the image on any page with the `link_previews_image` filter. It gets the image, the post ID (0 for a page that isn't a post), and the summary.

```php
add_filter( 'link_previews_image', fn( $image, $post_id ) => 42 === $post_id ? array(
	'url'    => get_theme_file_uri( 'answer.jpg' ),
	'width'  => 1200,
	'height' => 630,
	'alt'    => 'A description of the image',
) : $image, 10, 2 );
```


## Requirements

Link Previews needs WordPress 6.7 and PHP 8.0, or later. It has no PHP dependencies of its own (no extensions, Composer packages, or other plugins).

A theme that draws its own cards needs PHP-GD with FreeType and `mbstring`.

PHP 8.0 is the oldest version the plugin's syntax has been checked on. Nothing in the code is known to need it, but 7.4 and earlier haven't been tried.


## Limitations

* Yoast, Rank Math, and Jetpack's Open Graph tags take priority. Link Previews does nothing if one of them is active.
* Other SEO plugins aren't detected, so you might get two sets of tags. Turn off link previews in those SEO plugins if you want to use any of them with Link Previews.
* WooCommerce products get generic singular-page tags, and there is no product-specific metadata.
* Services like Facebook and Slack cache previews for a while, so a link that was shared before might show the old preview.


## License

GPL v2 or later.
