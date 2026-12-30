# XpertMark WordPress theme

Custom block theme for [xpertmark.com](https://xpertmark.com). There is no page builder: every section uses standard WordPress blocks, so you can edit it in the WordPress dashboard.

## Editing the site

1. Log in at `xpertmark.com/wp-admin`.
2. Go to **Appearance → Editor → Templates → Pages: Front Page** (the homepage).
3. Click any text, button or section and change it. Use **Styles** (the half-circle icon) for site-wide colours and fonts.
4. Click **Save**.

Edits made in WordPress are saved in WordPress's database and take priority over the files in this repository. If you change the homepage in WordPress, say so before the next theme update, so that update builds on your version.

## What's in here

| Path | What it does |
| --- | --- |
| `theme.json` | Colours, fonts, font sizes, button style, content width |
| `style.css` | Theme header and the layout and visual styles (`xm-*` classes) |
| `functions.php` | Loads the stylesheet and Google Fonts, registers the "XpertMark sections" pattern category |
| `parts/header.html`, `parts/footer.html` | Site header (top bar, logo, menu, button) and footer |
| `templates/front-page.html` | Homepage: lists the sections in order |
| `patterns/*.php` | One file per homepage section. They also appear in the block inserter under **Patterns → XpertMark sections** |
| `templates/page.html`, `single.html`, `index.html`, `404.html` | Inner pages, blog posts, blog list, not-found page |

## Booking link

All "Book" buttons point to `https://cal.com/salmansaleem/free-ad-audit` (Cal.com event "Free Ad Account Audit"). `inc/booking.php` also swaps any old `/30min` link still saved in page content, and on `/free-google-ads-audit/` it points every booking button at the inline calendar (`#audit`, pattern `xpertmark/booking`).

## Deploying

Hostinger pulls this repository into `wp-content/themes/xpertmark` on xpertmark.com. Pushing to `main` and deploying again updates the theme.
