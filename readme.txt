=== NHR Social Share – Share Buttons & Social Preview Images ===
Contributors: nhrrob
Tags: social share, linkedin, open graph, share buttons, privacy
Requires at least: 6.6
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.5.7
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Share your posts and see which shares bring readers back. Share buttons without trackers, social preview images and LinkedIn sharing.

== Description ==

🚀 [GitHub Repository](https://github.com/nhrrob/nhrrob-social-share) – Found a bug or have a feature request? Let us know!  
💬 [Slack Community](https://join.slack.com/t/nhrrob/shared_invite/zt-2m3nyrl1f-eKv7wwJzsiALcg0nY6~e0Q) – Got questions or just want to chat? Come hang out with us on Slack!

You share every post, but which shares bring readers to your site? NHR Social Share helps you share your posts, and shows you what works.

### See what brings readers back
- **Three layouts take turns** on LinkedIn, X and Facebook: a link card, a picture with the link in the text, and a picture with the link in the first comment (on X, text with the link in a reply).
- **Results** shows the visits each layout brought in the first 7 days after a share. The visits are counted on your own site by the free [NHR Post Insights](https://wordpress.org/plugins/nhrrob-post-insights/) plugin. Without it, everything else works and Results lists the shares only.

There is no service in between: LinkedIn is connected through your own app, and every other network opens in your browser.

### For readers
- **Share buttons** under each post: LinkedIn, X, Reddit, Facebook, WhatsApp, Email and Copy link, in the order you choose. They are plain links to each network's own share page: no script, cookie or counter from any network.
- **Link previews**: Open Graph and X card tags, so a shared link shows the title, the excerpt and a picture. A post without a featured image gets a card drawn from its title, in your colours. Next to an SEO plugin that prints its own tags, it steps aside.

### For you
- **LinkedIn**: connect your own LinkedIn app and share each post to your profile, automatically when it is first published or from the Posts list. The keys and the token stay on your site.
- **Where posts go**: every post to every network with one click, or per network all posts, only the categories you choose, or off. Automatic LinkedIn shares and the Posts list links follow the rules, and a post can change its networks in the editor. A filter, `nhrrob_social_share_networks`, can decide in code.
- **Share by hand** where an API costs money or is not allowed: X, Facebook, Reddit, Medium and dev.to open from the Posts list with the post filled in. What a page cannot take in its address (Facebook's text, Medium's link, the post for dev.to) is copied for you to paste. Used links say "again", and the post's "Shared on" box keeps where it was posted.
- **dev.to** gets the whole post in Markdown, copied for you to paste, unpublished until you have checked it. Its cover image and canonical URL go with it, so search engines credit the original. Its categories are the dev.to row in Where posts go.
- **Reddit targets**: default subreddits and your own profile (u/name) for every post, or a post's own list.
- **A Social Share panel** in the post editor for the networks the post goes to, the post's LinkedIn text, its Facebook text (the LinkedIn text when empty), its X text with a 280-character count, its Reddit targets and its LinkedIn layout.

Settings → Social Share has a screen for each, in a light and a dark theme.

== Installation ==

1. Install and activate the plugin from Plugins → Add New, or upload the zip.
2. Open Settings → Social Share and choose the buttons and their order. They appear under each post at once.
3. For LinkedIn, follow the steps on the LinkedIn tab: create your own LinkedIn app, add its redirect URL, then save its Client ID and Secret and connect.
4. For Results, install NHR Post Insights, which counts the visits.

== External services ==

The plugin connects to LinkedIn only when you connect it and when a post is shared there:

* **LinkedIn** (www.linkedin.com and api.linkedin.com): to authorize the connection with your own LinkedIn app, read your member id and name, upload the post's picture and post the share and its first comment. Sent: your app's Client ID and Secret during the connection, then the post's text, link, title, excerpt and picture. LinkedIn's terms: https://www.linkedin.com/legal/user-agreement and privacy policy: https://www.linkedin.com/legal/privacy-policy

The share buttons and the share-by-hand links are ordinary links that open the network's page in the browser; the plugin itself sends nothing to X, Facebook, Reddit, Medium, dev.to, WhatsApp or anyone else.

== Frequently Asked Questions ==

= Why are X and Facebook not posted automatically like LinkedIn? =
X charges for every post made through its API, and Facebook lets no app post to a personal profile. The plugin opens their page with the post filled in, and you press Post.

= Why does the X text have to be short? =
Without X Premium a post can have at most 280 characters. A link counts as 23.

= How do I send different posts to different networks? =
Open Settings → Social Share → Where posts go. Choose "Every post to every network", or "Choose per network" and set each network to all posts, only the categories you pick, or off. The rules apply to the automatic LinkedIn share and the Posts list links. They pick a post's networks when the post is first published; a scheduled post gets them when it goes live. In the post editor's Social Share panel you can untick a network for that post only, or go back to the rules. Sites that write posts from files can set `_nhrrob_social_share_networks` on the post, and developers can change the list with the `nhrrob_social_share_networks` filter.

= Does it work with Yoast SEO, Rank Math and the like? =
Yes. On "Automatic" the link preview tags are left to them. The share buttons and the sharing work the same.

= Do I need another plugin for Results? =
Results counts the visits each share brought, which needs NHR Post Insights (free) to count visits. Without it, everything else works and Results shows no visits.

= Where is the source code? =
On GitHub: https://github.com/nhrrob/nhrrob-social-share. The settings screen and the editor panel are React apps; their source is in `admin/src` in the plugin, and `npm install && npm run build` rebuilds `admin/build`.

= What is removed when I delete the plugin? =
Its settings, the LinkedIn connection and the share texts and history it kept with each post. The drawn cards stay in the uploads folder, under nhrrob-social-share.

== Screenshots ==

1. Share buttons under every post: plain links, no tracking.
2. Choose the buttons and their order.
3. Link previews, with a card drawn for posts that have no featured image.
4. Connect your own LinkedIn app and share automatically or from the Posts list.
5. Share by hand on X, Facebook, Reddit, Medium and dev.to, with the post filled in.
6. Every network is one click away in the Posts list.
7. The whole screen has a dark theme.

== Changelog ==

= 0.5.7 - 26/12/2026 =
* Improved: A new banner on the plugin's WordPress.org page. Nothing changes on your site

= 0.5.6 - 26/12/2026 =
* Fixed: A site that installed 0.5.5 with Composer stopped with an error

= 0.5.5 - 25/12/2026 =
* Improved: The plugin's name now says what it does: NHR Social Share – Share Buttons & Social Preview Images
* Improved: You can dismiss the notice about a LinkedIn connection that is about to expire
* Fixed: "Copy to dev.to" left out the cover image and the canonical URL of a short post, and cut the text above a table. Every post is now copied whole, to paste into dev.to's editor
* Fixed: The share texts you write for a post could be read by visitors through your site's public data feed
* Fixed: Deleting the plugin on a network of more than 100 sites left its settings behind on some of them
* Developers: The filter that moves the screen under another menu is now `nhrrob_admin_parent_menu`

= 0.5.4 - 12/12/2026 =
* Improved: "Copy to dev.to" also copies the post's address, to paste as the Canonical URL in dev.to's editor
* Fixed: The title arrived on dev.to in quotation marks

= 0.5.3 - 12/12/2026 =
* Fixed: A site that installed 0.5.1 or 0.5.2 with Composer stopped with an error

= 0.5.2 - 12/12/2026 =
* Improved: Small fixes behind the scenes

= 0.5.1 - 12/12/2026 =
* Fixed: "Copy to dev.to" and the X text lost their line breaks

= 0.5.0 - 07/12/2026 =
* Added: "Copy to dev.to" in the Posts list opens dev.to's editor with your post filled in. Turn it on under Share by hand
* Added: Choose which categories can go to dev.to
* Added: A post's "Shared on" box keeps its dev.to address
* Added: A "From dev.to" tile in NHR Post Insights
* Developers: The `nhrrob_social_share_markdown` filter gives a post's own Markdown

= 0.4.1 - 25/11/2026 =
* Added: The screen can share its colours and its light or dark theme with other NHR plugins

= 0.4.0 - 25/11/2026 =
* Added: A Facebook text for each post, so it can go to Facebook in another language or tone. When it is empty, the LinkedIn text is used

= 0.3.0 - 24/11/2026 =
* Improved: The plugin's page answers where Results gets its numbers and where the source code is

= 0.2.1 - 24/11/2026 =
* Changed: Results needs NHR Post Insights 0.6.0 or later to show visits

= 0.2.0 - 17/11/2026 =
* Fixed: The link preview and the shared picture could show different pictures
* Developers: New hooks let other plugins change a share's picture and text, add to Results and add tabs to the screen

= 0.1.1 - 17/11/2026 =
* Fixed: A warning on PHP 8.6

= 0.1.0 - 17/11/2026 =
* Added: Share buttons under each post, in the order you choose
* Added: Link previews, with a card drawn for posts that have no featured image
* Added: Sharing to LinkedIn from your own LinkedIn app
* Added: Sharing by hand to X, Facebook, Reddit and Medium, with the post filled in
* Added: Three layouts that take turns, and Results to compare them
* Added: A Social Share panel in the post editor
