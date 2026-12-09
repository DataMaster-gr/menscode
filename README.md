# MEN'S CODE website

Static site for MEN'S CODE (dating & relationship coaching). No build step: deploy the folder as-is to any static host.

- Four separate pages, each a real URL with its own title, description, canonical and Open Graph tags:
  - `index.html` → `/` (Αρχική, with FAQ and the contact form at `/#contact`)
  - `services/index.html` → `/services/` (Υπηρεσίες)
  - `approach/index.html` → `/approach/` (Η φιλοσοφία μου)
  - `privacy/index.html` → `/privacy/` (Πολιτική Απορρήτου & Cookies)
- `css/site.css` and `js/site.js`: shared by all pages (design, effects, contact form). Links between pages are relative, so the site works at the domain root or in a sub-folder.
- The menu, footer, icons and sticky button are repeated in each page: change them in all four files.
- Old one-file links (`/#services`, `/#approach`, `/#privacy`) are redirected to the new pages by a small script in `index.html`.
- `img/`: logo and photos. The two portraits are temporary crops from the design mockups and should be replaced with the final photos.

## Contact form setup

The form sends each request to DataMaster's platform, [booking.datamaster.gr](https://booking.datamaster.gr) (its *Contact forms* product, not bookings). The site keeps its own form design and calls the platform's public API directly; no script is loaded from another domain. Messages land in the platform's inbox and the client gets a "new message" e-mail.

**Setup on the platform (DataMaster)**
1. `/super`: create the client (tenant), switch on *Contact forms*, set the contact e-mail and the privacy notice URL (`https://<domain>/privacy/`).
2. *Sites*: allowed origins = the live domain with and without `www` (plus any staging URL). Copy the `pk_live_…` key.
3. Client admin: *Messages → Contact forms → New*, form code `contact`, keep the default fields (name, email, phone, message, consent), set the notification recipient and decide whether the sender gets the automatic reply.
4. Sign the DPA with the client (`docs/dpa-template.md` in the platform repo).

**In `js/site.js`**: search for `DM_SITE_KEY` and paste the key (and `DM_FORM` if the code is not `contact`). Until then the form shows a "not configured" message and sends nothing. Then send a test request from the live domain and check the e-mail is not in spam. The form only works from an allowed origin, so it cannot be tested from the preview or from a local file.

**How it works** (platform docs: `docs/api.md`)
- `POST https://booking.datamaster.gr/api/v1/forms/{form code}/submissions` with header `X-DM-Site-Key`; CORS is answered for allowed origins only, requests carry no cookies.
- Body: `{ "answers": { "name", "email", "phone", "message", "consent": true }, "locale": "el", "page_url", "altcha", "website": "" }` (`website` = honeypot, must be empty).
- Spam check (ALTCHA): `GET /api/v1/altcha` gives a challenge; the page finds `number` with `sha256(salt + number) == challenge` using `crypto.subtle` and sends `base64(JSON.stringify({algorithm, challenge, number, salt, signature}))`. It starts when the visitor first focuses the form, so sending feels instant. One solution per submission.
- `201 { "data": { "id", "message" } }` on success; errors `{ "error": { "code", "message", "fields" } }` (`validation_failed`, `altcha_failed`, `rate_limited` = 5 per 10 minutes, `invalid_site`, `module_disabled`, `not_found`).
- If a field is added to the form on the platform, add it to the HTML form and to `answers` too.

## Privacy policy & cookies

The site sets no cookies, stores nothing in the browser and loads nothing from third parties (fonts are self-hosted in `fonts/`), so no cookie banner is shown. The policy is linked from the footer and the contact form.

The policy is `privacy/index.html`. Fill in the placeholders highlighted in red before launch: controller name and contact email, inbox provider, retention period. Do not add a postal address or phone number (the controller is a private individual). If analytics, a booking widget or any other cookie-setting tool is added later, update the policy and add a real consent banner.

## SEO & metadata

- The domain is not final. All absolute URLs use `https://menscode.gr` (canonical, Open Graph and structured data in the four pages, plus `robots.txt` and `sitemap.xml`). If the site goes live on another domain, find & replace `https://menscode.gr` in all of them.
- `img/og-image.jpg` (1200×630) is the preview image shown when the link is shared; `img/favicon-32.png` and `img/apple-touch-icon.png` are the browser and home-screen icons.
- The structured data (JSON-LD in the `<head>`) lists the services and prices. If a price changes, update it there too.
- Each page has its own `<title>`, description and canonical in its `<head>`. The structured data with services and prices is in `index.html`; the other pages carry a breadcrumb.
- After launch: add the site to Google Search Console and submit `sitemap.xml`.

## Still pending from the client

FAQ and "Η φιλοσοφία μου" texts are the client's final texts (December 2026). Client confirmed (9 Dec 2026): free intro is 20 minutes, mentioned in nearby copy; every booking button reads exactly «Κλείσε δωρεάν συνάντηση γνωριμίας»; programs say «Online Sessions»; contact email info@menscode.gr. Still open: controller name and email provider in the privacy policy, final photos (new hero photo coming from the client). Contact form: create the client, site key and form on booking.datamaster.gr and paste the key (see "Contact form setup").
