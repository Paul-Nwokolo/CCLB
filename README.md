# CCLB

Websites of the Catholic Church of the Lord's Baptism, Osapa Lekki.

- **cclblekki.com**: the WordPress site. Its code is in `wordpress/`.
- **cclbparish.com**: the older static site, on Netlify. It will redirect to cclblekki.com.

## Where things are

| Path | What it is |
|---|---|
| `wordpress/themes/cclb-waterline/` | WordPress theme: the design |
| `wordpress/plugins/cclb-parish/` | WordPress plugin: Parish Details, forms, saved entries |
| `wordpress/tests/` | Accessibility and menu checks for the WordPress site |
| `index.html`, `404.html`, `give/`, `harvest/`, `join/` | Static site pages, built by `tools/build_pages.py` |
| `assets/`, `images/`, `data/`, `admin/` | Static site files and its CMS |
| `tools/`, `tests/` | Page builder, and accessibility test for the static site |
| `DESIGN.md`, `PORTING.md` | Design system, and notes on moving to WordPress |
| `docs/` | Older reviews |
| `releases/` | Built theme and plugin zips (local only, not in git) |
| `_archive/` | Old one-off scripts and notes (local only, not in git) |

Netlify serves this folder as it is, so do not move the static site files.

## Releasing a WordPress update

1. Raise the version. Theme: `style.css` and `CCLB_VERSION` in `functions.php`. Plugin: three places in `cclb-parish.php`.
2. Run `php -l` on every PHP file, then the checks in `wordpress/tests/`.
3. Zip each folder into `releases/`. Leave `prototype/` out of the theme zip.
4. Upload the theme first, then the plugin, and purge the page cache.

## Never commit

Passwords, tokens, or parishioner data (registrations, pledges, giving records).
