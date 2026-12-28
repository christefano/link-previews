# Installation

Here's how to install Link Previews.


## Requirements

* WordPress 6.7 or later
* PHP 8.0 or later
* No PHP extensions, libraries, or other plugins beyond what WordPress itself needs

PHP 8.0 is the oldest version the plugin's syntax has been checked on. Nothing in the code is known to need it, but 7.4 and earlier haven't been tried.


## Install

1. Put the plugin's files in `wp-content/plugins/link-previews`. You can also upload a zip of that folder under Plugins -> Add New Plugin -> Upload Plugin.
2. Activate *Link Previews*.
3. There is no step 3.


## Remove

Deactivate *Link Previews* and delete it. It saves nothing in the database or in `uploads`.


## Conflicts

* All in One SEO works alongside it. Its Facebook and Twitter tags are replaced, so its social settings no longer apply.
* With Yoast, Rank Math, or Jetpack's Open Graph tags, Link Previews prints nothing. You don't need it on those sites.
