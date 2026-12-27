# Notes

One section per working session, newest first. Decisions are in [`DECISIONS.md`](DECISIONS.md).

## 2026-12-26

### Approved by WordPress.org

- The plugin is approved and its SVN folder exists. The deploys of v0.5.5 and v0.5.6 failed only because the folder was not there yet. The plugin's code has not changed since v0.5.6, so that version's deploy is run again; no new version is needed.
- Checked on v0.5.6: the committed autoloader, PHPCS, 35 unit tests, JS lint, a rebuild that gives the same files, the prerelease check on nhrrob-staging.test, and Plugin Check there with no errors or warnings. In a browser on nhrrob-dev.test and nhrrob-staging.test: every tab, saving, the dark theme, the Posts list links, the editor panel and the buttons on a post.
- On a clean WordPress 7.2 with the built zip: the plugin made no outside request, and deleting it left no option, meta or table.
- Not checked: a real LinkedIn connection and share (no test app).
- Screenshot 5 of the listing is new: it still described how dev.to worked before 0.5.5.
- 0.5.6 is live on WordPress.org since 2026-12-26, and the Playground preview opens the settings screen.
- A new listing banner (DECISIONS, 2026-12-26). Pushed through `trunk` (SVN revision 3892955), but the listing still pointed to the old image 14 minutes later, so 0.5.7 is released to make WordPress.org read the plugin again. No code changed.
- A `dev` branch and the `merged-to-dev` label, as in the other NHR plugins (#58), and CI checks the committed autoloader (#75).

### The committed autoloader, again (0.5.6)

- 0.5.5 had the same fault as 0.5.1: its release commit was made with `git commit -a` after `composer install`, so `vendor/composer/` listed the development packages, and a Composer install from the tag stopped with a fatal error. Found on the blog's local site before it was deployed. 0.5.6 puts `vendor/` back.
- The prerelease check cannot see this: it runs `composer install --no-dev` first, as the WordPress.org deploy does. Check a plain clone of the release commit too: `php -r 'require "vendor/autoload.php";'`.

## 2026-12-25

### dev.to: a short post lost its cover and its opening (#71)

- A post under 8,000 characters of address was sent through `dev.to/new?prefill=`, a longer one was pasted. Only the pasted ones kept the cover and canonical URL. On 2026-12-25 a short post with a table also lost everything above the table's divider row.
- Every post is now copied to paste in. The tests cover a short post with a table.
- Left for #50: `published: true` in the copy, and the "Originally published at" line.

## 2026-12-20

- `/wporg-ready --fix` for the WordPress.org submission, with what the reviews of the other NHR plugins asked about checked first. Released as 0.5.5 once tagged.
- Fixed: the shared filter and JS global have the `nhrrob` prefix; the dark page is a prefixed class; the "Shared on" addresses are sanitized as they are read, without a silenced warning; visitors could read the share texts in the REST API; `uninstall.php` reaches every site of a large network; the LinkedIn expiry notice can be dismissed; `vendor/composer/installed.*` no longer lists the development packages (about 120 KB).
- `readme.txt`: the changelog in the shared format, with dates from the tags. 0.5.2 said "First release on WordPress.org", but WordPress.org has no listing of this plugin, so the line is gone.
- The plugin has a longer name that says what it does; the slug and the menu label are unchanged.
- Seven screenshots in one size, with the scripts and sample data in `docs/wporg/`.
- Checked on a clean WordPress 7.2 with the built zip: Plugin Check has no errors or warnings, a fresh install asks nothing of any network, and deleting the plugin leaves no option or post meta.
- Not checked: a real LinkedIn connection and share (no test app).
- The blog's one-time migration is removed (DECISIONS, 2026-12-20): the live blog ran it on 2026-11-17.

## 2026-12-16

- New issues without `help wanted` get `needs-triage` on their own (`.github/workflows/triage.yml`); contributors start from `help wanted` issues (DECISIONS, 2026-12-16).

## 2026-12-16

### Where posts go (#51)

- One setting, Settings → Social Share → Where posts go: every post to every
  network, or per network all posts, only chosen categories, or off. The old
  Share by hand screen keeps the Reddit targets and rotating layouts; its
  network checkboxes and "Posts for dev.to" list moved here.
- `includes/Destinations.php` (`Destinations`) is the one place that answers
  where a post goes: its own `_nhrrob_social_share_networks` meta when set
  (including an empty list), else the rules checked against its categories,
  then the `nhrrob_social_share_networks` filter. On a post's first publish,
  `wp_after_insert_post` at priority 9 saves that list before LinkedIn's
  auto-share reads it at priority 10; a scheduled post gets it when it goes
  live. Automatic LinkedIn shares, the Posts list links, the LinkedIn row
  link and its handler follow it. A link the post already used or posted
  stays, so "again" and "Shared on" keep working.
- The editor panel lists the networks ticked from the post's saved list or
  from the rules, and can go back to the rules. A post without a list reports
  `null` over REST; saving `null` removes the meta and an empty list stays
  stored.
- `Migration::networks()` runs once on `admin_init`: it turns a saved `hand`
  list and `devto` categories into the `networks` rules, then gives every
  published post without a list the networks it had. Drafts and scheduled
  posts stay without a list until they go live. The old `hand` and `devto`
  keys still read from the rules for one release.
- Checked: `php -l` sweep, PHPCS, 62 PHPUnit tests, JS lint and build, the
  smoke script on a real WordPress 7.2 (PHP 8.4), and a `wp eval-file` check
  of the defaults, category rules, freeze on publish and scheduled publish,
  per-post overrides including `[]`, the filter, legacy conversion, REST
  `null` and `[]`, and the migration.
- Not checked by hand: the settings screen and editor panel in a browser.
  Open Settings → Social Share → Where posts go in light and dark, save
  both modes, then open a post's Social Share panel and untick a network.

## 2026-12-15

- The pull request template has a "Props" section: the contributor lists the
  GitHub usernames to thank in the changelog (DECISIONS, 2026-12-15).

## 2026-12-14

- The pull request template has an "AI assistance" section: a contributor ticks
  whether AI was used and names the tool and the exact model. Robin's own
  pull requests leave it empty, and the first note in the template now only
  rules out "Generated with" and co-author lines (DECISIONS, 2026-12-14).

## 2026-12-12

### What dev.to's editor takes (0.5.4)

With the line breaks back (0.5.1), dev.to's editor took the title and tags,
but kept the quotation marks around the title, and left the canonical URL
and cover image empty, quoted or not (checked by hand on 2026-12-12). Its
prefill reads only the title and tags. 0.5.4 writes the front matter
unquoted and has the click copy the post's address for Advanced Options →
Canonical URL. The front matter keeps `canonical_url` and `cover_image`,
which dev.to's basic Markdown editor and a pasted long post still read. An
unquoted title with ": " in it is not strict YAML, which that editor may
refuse; the default editor is the one used.

### The committed autoloader (0.5.3)

The "Tested up to: 7.2" commit for 0.5.1 was made with `git commit -a` after
`composer dump-autoload` for the tests, so `vendor/composer/` went in with the
development packages (PHPUnit's `myclabs/deep-copy` among its files). A
Composer install from the tag, as on the blog's staging site, stopped with a
fatal error. 0.5.3 puts back `vendor/` as it was in 0.5.0. The release
workflow runs `composer install --no-dev`, so a WordPress.org zip never had it.
After running the tests, `git checkout -- vendor` before committing, and never
`git commit -a`.

### Approved on WordPress.org (0.5.2)

(Corrected 2026-12-20: it was not. WordPress.org has no listing and no SVN
repository for this plugin, and every deploy has failed.)

WordPress.org approved the plugin. 0.5.2 changes no code; its tag is the first
release meant for the WordPress.org listing.

### dev.to lost the line breaks (0.5.1)

The first real "Copy to dev.to" on the blog opened an editor with the whole
post on one line: the front matter unread (no title, canonical URL or tags)
and the opening paragraph a heading, from the `---` after it. The address
was right when built; `wp_safe_redirect()` in `RowActions::open()` removes
`%0A` and `%0D` (WordPress's header-injection guard), so they never reached
dev.to. The tests checked the built address only. `open()` now sends a plain
`Location` header after `RowActions::location()` checks the host, and a test
checks the `%0A`s survive. The X text had lost its line breaks the same way.

## 2026-12-07

### Where things stood

0.4.1 ran the blog. Ten issues were open: the checks before submitting to
WordPress.org (#33, #35 to #38, #40), the notes file (#34), dev.to (#39),
weighted layouts (#23, waiting on the Results numbers) and the v0.4.0 tag
(#32, done: v0.4.0 and v0.4.1 are tagged).

### What was done

- #40 and #35: the GitHub and Slack links at the top of the description, and
  a blank line after each section heading in `readme.txt`.
- #37: `package.json` ships in the zip. #38: the six dark-theme rules stay,
  recorded in `DECISIONS.md` and as rule 8 in `CLAUDE.md`. #36: WP-CLI is
  installed in CI from its official build. #33: a Playground blueprint.
- #34: the notes are this one file. The duplicated rows in `DECISIONS.md`
  were removed.
- #39: "Copy to dev.to" in the Posts list (`Hand\Markdown`, `Links::devto()`),
  off until chosen, with a setting of categories. Four of the blog's posts,
  run through Parsedown and back through `Markdown::from_html()`, came out
  as their source Markdown. A 1,500-word post is about 10,000 characters
  in the address, over the 8,000 limit, so most posts are copied rather than
  filled in. Version 0.5.0.

### Not checked from the cloud session

- The settings screen and the Posts list in a browser: no WordPress could run
  there. Check Settings → Social Share → Share by hand (tick dev.to, pick
  categories, save) and the link on a short and a long post.
- That dev.to takes a prefill of up to 8,000 characters: the session could
  not reach dev.to. Lower `Links::DEVTO_MAX` if a short post fails.

### Left open

- #23 waits on the Results numbers from the blog.
- #32 can be closed.

## 2026-11-25

### Where things stood

0.3.0 ran the blog. "Share on Facebook" copied the LinkedIn text, so a post
for Facebook in another language had to be edited by hand each time (#24).

### What was done

- #24: a Facebook text per post, `Keys::FACEBOOK_TEXT`, in the editor panel
  under the LinkedIn text, registered through `Keys::EDITABLE`. `Share::text()`
  uses it for `facebook` and falls back to the LinkedIn text, then the title
  and excerpt. Uninstall deletes it. Two tests in `LinksTest`.
- Version 0.4.0. `readme.txt`, `.ai/PRD.md` and `docs/DECISIONS.md` updated.

### Next

- Release 0.4.0 (push the tag `v0.4.0`), then the blog fills the field from a
  post file's `facebook: |` block (nazmulrobin_blog#178).

### Later: the UI contract (0.4.1)

- 0.4.1: adopted the NHR UI contract (shared `--nhr-*` tokens with the old values as fallback, `nhr-app` class, `window.nhrUi.theme`, `nhr_admin_parent_menu`). The screen looks the same when nothing sets them.

## 2026-11-24

### Where things stood

0.2.1 ran the blog. #25 listed what WordPress.org needs.

### What was done

- `/wporg-ready --fix`. The decisions moved from `.ai/PRD.md` to `docs/DECISIONS.md`.
- A review of every request handler: nonce and capability on each
  `admin_post` action, REST routes behind `manage_options`, editor meta behind
  `edit_post`, options not autoloaded, `uninstall.php` complete on every site.
  Nothing to fix.
- Plugin Check (1.9.0) on the files the zip holds: `.eslintrc.js` and `docs/`
  were in it, and the short description was over 150 characters. Fixed.
- `readme.txt`: shorter summary, FAQ on the source and building, screenshots,
  changelog. Listing assets in `.wordpress-org/`, drawn from `docs/wporg/`.
- Releases by hand with the WordPress.org deploy workflows; `release.yml`
  removed. Release 0.3.0.

### Later the same day

- Robin made the repository public and corrected the release steps: a
  pushed `v<version>` tag deploys to WordPress.org, no GitHub release; the
  readme and images go through `trunk`. `trunk` was created from `main`.
  The v0.3.0 tag's deploy run failed as expected (not approved yet, no SVN
  secrets).

- The tag push now also makes the GitHub release (a second job in
  `deploy-on-pushing-a-new-tag.yml`, independent of the WordPress.org one).

### Left open (Robin's)

- Submit the zip at https://wordpress.org/plugins/developers/add/, then set
  `SVN_USERNAME` and `SVN_PASSWORD` after approval.

### The name

- Robin kept "NHR Social Share" for the submission, with no trademark
  such as LinkedIn in the name.
