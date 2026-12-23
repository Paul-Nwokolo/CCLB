# CCLB Parish (WordPress plugin)

Adds **Parish Details** to the WordPress menu. Editors and Administrators can change Mass times, contacts, the monthly rites, giving accounts, website photos and videos. The CCLB Waterline theme reads the saved values; with this plugin off, the theme falls back to the defaults in `inc/parish.php`.

- One option: `cclb_parish`. The last 10 versions are kept in `cclb_parish_history` ("Undo the last save").
- Account numbers must be 10 digits; bad lines are refused with a warning on the screen.
- Only Editors and Administrators can open the screen (capability `edit_pages`). Because bank accounts are on it, give Editor accounts only to people the parish trusts with that.
- **Harvest season is on** (under Giving, off by default): shows Harvest in the menu and on the home page and opens the commitment form. When off, `/harvest/` still works by its link but takes no new commitments.
- `/join/` is unlisted on purpose (parish policy: the link is given in person): no menu or home page link, noindex, and not in the sitemap.
- **Photos** (`includes/photos.php`, since 0.4.0) are chosen in the Media Library. Each image has "Show on the parish website", "Album" and "Credit"; the caption is its Alternative Text, and a photo without it is refused. The list view has bulk actions to show or hide, and a "Parish website" column. Stored as post meta `_cclb_show`, `_cclb_sort` (when it was switched on; newest first), `_cclb_album`, `_cclb_credit`, `_cclb_focus`.
- **Videos** stay in Parish Details (key `videos`), with an album. "Change the six on the home page" is `gallery_rotate`: `hour`, `day` or `off`.
- The first load after updating to 0.4.0 moves the old gallery list into this system, once (`cclb_photos_version`). The old list stays in the option, unused.
- **Forms** (replace Tally): Join the parish register and Harvest commitment, same fields as the Tally forms. Entries are stored in table `{prefix}cclb_submissions` in the site database and listed under Parish Details > Entries (read, mark dealt with, delete, download CSV). The parish email gets a notice with a link only, never the personal details. Spam guards: hidden trap field, signed time stamp (no nonce, so cached pages work), 6 entries per hour per connection. CSV cells that look like formulas are neutralised.
- Do not cache the pages `/join/` and `/harvest/` with query strings (`?cclb_sent=`).
- Planned: the Parish DB (members and households) as a separate screen, stored in the site's own MySQL database.
