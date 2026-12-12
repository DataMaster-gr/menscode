# MEN'S CODE website

Static site for MEN'S CODE (dating & relationship coaching). No build step: deploy the folder as-is to any static host.

- Four separate pages, each a real URL with its own title, description, canonical and Open Graph tags:
  - `index.html` → `/` (Αρχική, with FAQ and the contact form at `/#contact`)
  - `services/index.html` → `/services/` (Υπηρεσίες)
  - `approach/index.html` → `/approach/` (Η φιλοσοφία μου)
  - `privacy/index.html` → `/privacy/` (Πολιτική Απορρήτου & Cookies)
  - `terms/index.html` → `/terms/` (Όροι χρήσης)
- `css/site.css` and `js/site.js`: shared by all pages (design, effects, contact form). Links between pages are relative, so the site works at the domain root or in a sub-folder.
- The menu, footer, icons and sticky button are repeated in each page: change them in all four files.
- Old one-file links (`/#services`, `/#approach`, `/#privacy`) are redirected to the new pages by a small script in `index.html`.
- `img/`: logo and photos. The two portraits are temporary crops from the design mockups and should be replaced with the final photos.

## Contact form setup

The form posts to `contact.php` on the same server, which validates it and sends it immediately as an e-mail over SMTP. Nothing is stored (no database, no message files, no cron). The reply-to of each e-mail is the visitor, so the client simply presses Reply. Needs PHP 8.1+ with the OpenSSL extension.

**Settings stay out of this public repository.** `contact.php` holds no passwords or addresses. It reads them from `menscode-config.php`, which lives on the server one level above the web root, so it can never be downloaded and is never committed (it is in `.gitignore`). Only `config.example.php`, with placeholders, is in the repo.

**Deploy on Plesk (Git)**
1. Websites & Domains → the domain → Git → Add Repository → Remote Git hosting. Repository URL `https://github.com/datamaster-gr/menscode.git` while the repo is public, or `git@github.com:datamaster-gr/menscode.git` once it is private: Plesk then shows an SSH public key, add it on GitHub under Settings → Deploy keys (read-only).
2. Deployment mode Automatic, branch `main`, deployment path `httpdocs` (the document root). Copy the webhook URL Plesk shows into GitHub → Settings → Webhooks (push events) so every push to `main` goes live.
3. `.htaccess` keeps `README.md`, `config.example.php` and dot-files from being served (Apache). For nginx-only static serving, also add the directive below under Apache & nginx Settings → Additional nginx directives.
4. Create `menscode-config.php` in the subscription folder above `httpdocs` (e.g. `/var/www/vhosts/<domain>/menscode-config.php`) as in step 2 of "Deploy" below. It is never touched by Git deployments.

```
location ~ (^/\.(?!well-known)|^/README\.md$|^/config\.example\.php$|menscode-config\.php$) { deny all; }
```

**After going live (Plesk settings, not in Git)**
- Hosting Settings → Preferred domain: the domain without www, so www redirects with a 301 (`.htaccess` does it too, for pages Apache serves).
- Hosting Settings: "Redirect visitors from HTTP to HTTPS" on.
- Security headers and HSTS: Apache & nginx Settings → Additional headers (set 2026-12-12): `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()`, `Strict-Transport-Security: max-age=31536000`. Browser caching comes from `.htaccess`.
- CSS and JS links carry `?v=YYYYMMDD`: change it in all pages (and `404.html`) whenever `site.css` or `site.js` changes, so returning visitors get the new file. A changed image needs a new file name.
- On hosts where PHP may only touch the web root (open_basedir), `menscode-config.php` sits next to `contact.php` (blocked by `.htaccess`) and the rate-limit counters go to `.menscode-rl/` there.

**Deploy (any other host)**
1. Upload the site folder to the web root as usual (including `contact.php`; `config.example.php` is not needed on the server).
2. Copy `config.example.php` to `menscode-config.php` one level above the web root (e.g. next to `public_html/`, not inside it) and fill in: SMTP host, port, user and password, `from_email` (a mailbox on the site's domain, for SPF/DKIM), `to_email` (where messages arrive) and a long random `secret` (`php -r 'echo bin2hex(random_bytes(32)), PHP_EOL;'`). Set its permissions to 600 if the host allows it.
3. If the host does not allow files above the web root, set the environment variable `MENSCODE_CONFIG` to the file's path, or as a last resort put `menscode-config.php` next to `contact.php` (PHP files are executed, not shown, but outside the web root is safer).
4. Send a test message from the live domain and check that it does not land in spam.

**How it works**
- `GET contact.php` returns a signed start time (`token`); `site.js` fetches it when the visitor first focuses the form.
- `POST contact.php` with JSON `{ name, email, phone, message, consent, website, token, page_url }`. Answers `{ "ok": true, "message" }` or `{ "ok": false, "error": { "code", "message", "fields" } }`; the form shows the message as it is.
- Spam protection, all on the server and without third parties: honeypot field `website` (must stay empty), minimum fill time of 3 seconds (signed token, valid for 2 hours), rate limit of 5 messages per 10 minutes per IP (timestamps only, under a hash of the IP, in the server's temp folder), no more than 3 links per message, and posts from other sites are refused.
- Server-side validation: name 2–100 characters, valid e-mail, optional phone, message up to 5,000 characters, consent required. CR/LF are rejected in header fields, and the subject and names are UTF-8 encoded, so Greek arrives intact.
- Error codes: `validation_failed` (with `fields`), `too_fast`, `expired`, `rate_limited`, `send_failed`, `not_configured`. SMTP errors are written to the PHP error log without any visitor data.
- Where PHP does not run (GitHub Pages preview, Claude preview, local file) nothing is sent and the form shows its usual generic error. The site shows no developer notes to visitors.
- If a field is added to the form, add it to the POST body in `js/site.js` and to the validation and e-mail text in `contact.php`.

## Privacy policy & cookies

The site sets no cookies, stores nothing in the browser and loads nothing from third parties (fonts are self-hosted in `fonts/`), so no cookie banner is shown. The policy is linked from the footer and the contact form.

The policy is `privacy/index.html`. The controller is Αποστολής Γιώργος, in the last section (10), with contact info@menscode.gr (no address or phone: the controller is a private individual); retention 12 months. The page has `noindex, follow`, is left out of `sitemap.xml` and is not linked from the footer: visitors reach it from the contact form's consent checkbox and from the in-text links in the FAQ and on /approach/. If the client wants the e-mail provider's name or another retention period in it, edit sections 3, 4 and 10. If analytics, a booking widget or any other cookie-setting tool is added later, update the policy and add a real consent banner.

## Terms of use

`terms/index.html` holds the client's «Όροι χρήσης» text (Dec 2026) verbatim, with only typo fixes. It is linked only from the footer «Όροι χρήσης» link on every page (also 404.html), has `noindex, follow` like the privacy policy and is left out of `sitemap.xml`. When the client changes the text, update the «Τελευταία ενημέρωση» date at the top.

## SEO & metadata

- The domain is not final. All absolute URLs use `https://menscode.gr` (canonical, Open Graph and structured data in the four pages, plus `robots.txt` and `sitemap.xml`). If the site goes live on another domain, find & replace `https://menscode.gr` in all of them.
- `img/og-image.jpg` (1200×630) is the preview image shown when the link is shared; `img/favicon-32.png` and `img/apple-touch-icon.png` are the browser and home-screen icons.
- The structured data (JSON-LD in the `<head>`) lists the services and prices. If a price changes, update it there too.
- Each page has its own `<title>`, description and canonical in its `<head>`. The structured data with services and prices is in `index.html`; the other pages carry a breadcrumb.
- After launch: add the site to Google Search Console and submit `sitemap.xml`.

## Still pending from the client

FAQ and "Η φιλοσοφία μου" texts are the client's final texts (December 2026). Still open: final photos. Contact form: create `menscode-config.php` on the server with the SMTP account and recipient (see "Contact form setup").
