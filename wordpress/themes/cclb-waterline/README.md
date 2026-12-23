# CCLB Waterline (WordPress theme)

Design for cclblekki.com. Ported from the static `redesign/waterline` site; the concept and palette are in `DESIGN.md` of that repo.

**Design only.** Mass times, contact details, social links, the monthly rites and videos are read from `inc/parish.php` (defaults) and, when the *CCLB Parish* plugin is active, from Parish Details. Photos come from the Media Library. Parish staff never edit theme files.

## Pages
Activating the theme creates the pages `give`, `harvest`, `join` and `photos` (if the slug is free). `page-give.php`, `page-harvest.php`, `page-join.php`, `page-photos.php` are used automatically. Updating from a version before 0.5.0 creates `photos` once. Give reads its funds from Parish Details > Giving and renders them with `assets/js/give.js` (a plain list is shown if JavaScript is off). The harvest account is the fund with the short code `harvest`, so the Give and Harvest pages cannot disagree.

**Photos** (`/photos/`) shows everything the parish has switched on, by album, 24 at a time. The home page shows six of the newest 24, a different six each hour (Parish Details can make it each day, or off). `media.js` picks them from the clock, so it works with a cached page. Details in `MEDIA.md`.

## Files
- `front-page.php` home, `404.php` "This page has gone under", `index.php` fallback for editor-made pages.
- `header.php` / `footer.php` curtain, header, mobile menu, footer, lightbox.
- `inc/parish.php` the single source of truth for times and contacts. `inc/parts.php` the waterline hero. `inc/icons.php` SVGs.
- `assets/js/main.js` all behaviour. It reads Mass times from `<script type="application/json" id="cclb-data">`. `assets/js/vendor/` is GSAP, ScrollTrigger, SplitText (GSAP no-charge licence) and Lenis (MIT).
- `assets/css/site.css` the whole design. Fonts are in `assets/fonts/`.
- Media layer (photos and video), **wired in 0.4.0** (`inc/media.php`; slots in Parish Details): `assets/css/media.css`, `assets/js/media.js`, the contracts in `MEDIA.md`, a static `prototype/media.html`, and `SHOTLIST.md` for the parish office.

## Must know
- Do **not** let LiteSpeed Cache (or any plugin) combine, defer or delay JavaScript on this site. Order matters: vendor scripts, then `main.js`.
- The theme prints its own `<script>` tags in `functions.php` (`wp_head`) so the order is exact.
- Page transitions skip `/wp-admin`, `/wp-login.php`, `/wp-json`, links with a query string, and the admin bar.
- Changing Mass times: edit them in the plugin settings, not in `main.js`.

- Join and Harvest forms come from the CCLB Parish plugin (`cclb_form()`); Tally is no longer used. Without the plugin, those pages show the office phone and email instead.
