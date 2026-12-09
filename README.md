# MEN'S CODE website

Static site for MEN'S CODE (dating & relationship coaching). No build step: deploy the folder as-is to any static host.

- `index.html`: the whole site. The three pages (Αρχική, Υπηρεσίες, Η προσέγγισή μου) are views switched by the URL hash (`#home`, `#services`, `#approach`).
- `img/`: logo and photos. The two portraits are temporary crops from the design mockups and should be replaced with the final photos.

## Contact form setup

> **Decision (December 2026): the form will go through DataMaster's own service, [booking.datamaster.gr](https://booking.datamaster.gr), not Web3Forms.** Web3Forms below is only a placeholder until the switch. See "Switching the form to booking.datamaster.gr".

The form currently sends each request by email through [Web3Forms](https://web3forms.com), so no server is needed.

1. Go to web3forms.com, enter the inbox that should receive the requests and get the free access key.
2. In `index.html`, search for `FORM_ACCESS_KEY` and replace `YOUR-WEB3FORMS-ACCESS-KEY` with that key.
3. Deploy, then send a test request from the live site.

Until the key is set, the form shows a "not configured" message and sends nothing. A hidden honeypot field filters simple spam bots.

## Switching the form to booking.datamaster.gr

Do this once the site content is final. Only the *Contact forms* product of the platform is used (not bookings). Source: the platform's `docs/api.md`, `docs/embedding.md` and `docs/tenant-onboarding.md`.

**How the platform's contact form works**
- Endpoint: `POST https://booking.datamaster.gr/api/v1/forms/{form code}/submissions` (the form definition is at `GET …/forms/{form code}`).
- Auth: header `X-DM-Site-Key: pk_live_…` (public key, safe in the page) and the page's `Origin` must be in the site's *allowed origins*. CORS is answered by the platform for those origins only. Requests are sent without cookies.
- Body: `{ "answers": { "name", "email", "phone", "message", "consent": true }, "locale": "el", "page_url", "altcha", "website": "" }`. The answer keys are the field keys set in the form builder; a new form starts with exactly name, email, phone, message, consent. `website` is the honeypot (must be empty).
- Spam check: ALTCHA proof of work is required. `GET /api/v1/altcha` returns `{algorithm, challenge, salt, signature, maxnumber}`; the page finds `number` with `sha256(salt + number) == challenge` and sends `base64(JSON.stringify({algorithm, challenge, number, salt, signature}))` as `altcha`.
- Success: `201 { "data": { "id", "message" } }`. Errors: `{ "error": { "code", "message", "fields" } }`, codes `validation_failed` (fields keyed `answers.{key}`), `altcha_failed`, `invalid_site`, `module_disabled`, `not_found`, `rate_limited` (5 per 10 minutes per IP and key).
- Notifications: the business gets a "new message" e-mail (reply-to = the sender) at the recipients set on the form (empty = the business e-mail). The sender gets a fixed "we got your message" e-mail only if switched on (it never repeats the text).
- Storage: messages are kept encrypted in the platform's inbox (*Messages → Inbox*, owners and managers only), on DataMaster's HappyByte hosting, and deleted after the client's data retention period (GDPR purge job).

**Two ways to integrate**
- **A. Keep this site's form (recommended):** the design stays exactly as it is and no script is loaded from another domain. The submit code calls the API directly and solves the ALTCHA in the page (about 25 lines with `crypto.subtle`).
- **B. Platform widget:** `<script src="https://booking.datamaster.gr/widget/v1/widget.js" defer></script>` and `<dm-contact site="pk_live_…" form="contact"></dm-contact>`. Fields and texts are managed in the admin, but the form renders in its own style (Shadow DOM; only `--dm-primary`, `--dm-radius`, `--dm-font` can be themed) and loads a ~60 KB script from booking.datamaster.gr. It stores nothing in the browser.

**Setup on the platform (DataMaster)**
1. `/super`: create the client (tenant), switch on *Contact forms*, set the contact e-mail and the privacy notice URL (`https://<domain>/#privacy`).
2. *Sites*: allowed origins = the live domain with and without `www` (plus any staging URL). Copy the `pk_live_…` key.
3. Client admin: *Messages → Contact forms → New*, form code e.g. `contact`, keep the default fields, set the Greek success message and the notification recipient. Decide whether the sender gets the automatic reply.
4. Sign the DPA with the client (`docs/dpa-template.md` in the platform repo).

**Changes in `index.html` (option A)**
1. Script block "Contact form": endpoint `https://booking.datamaster.gr/api/v1/forms/contact/submissions`, site key instead of `FORM_ACCESS_KEY`, payload as above, ALTCHA solve before sending, map `validation_failed` / `rate_limited` to messages. Keep the validation and the "not configured" guard.
2. Rename the honeypot input to `website` (or map it).
3. Privacy policy (`#privacy` view): form provider = DataMaster (booking.datamaster.gr) as processor on behalf of the controller, data kept in the platform's inbox on HappyByte servers in the EU, the retention period set on the platform; remove any Web3Forms mention.
4. Update this README (remove the Web3Forms steps) and send a test request from the live domain; check the e-mail is not in spam.

## Privacy policy & cookies

The site sets no cookies, stores nothing in the browser and loads nothing from third parties (fonts are self-hosted in `fonts/`), so no cookie banner is shown. The policy is linked from the footer and the contact form.

The policy is the `#privacy` view in `index.html`. Fill in the placeholders highlighted in red before launch: controller name and contact email, form email provider, inbox provider, hosting provider, retention period. Do not add a postal address or phone number (the controller is a private individual). If analytics, a booking widget or any other cookie-setting tool is added later, update the policy and add a real consent banner.

## SEO & metadata

- The domain is not final. All absolute URLs use `https://menscode.gr` (canonical, Open Graph, structured data in `index.html`, plus `robots.txt` and `sitemap.xml`). If the site goes live on another domain, find & replace `https://menscode.gr` in those three files.
- `img/og-image.jpg` (1200×630) is the preview image shown when the link is shared; `img/favicon-32.png` and `img/apple-touch-icon.png` are the browser and home-screen icons.
- The structured data (JSON-LD in the `<head>`) lists the services and prices. If a price changes, update it there too.
- Each view sets its own browser title and description from the `meta` table in the script.
- After launch: add the site to Google Search Console and submit `sitemap.xml`.

## Still pending from the client

FAQ and "Η προσέγγισή μου" texts are the client's final texts (December 2026). Still open: confirmation of 20 vs 15 minutes and button wording, controller name and email in the privacy policy, final photos. Contact form switch to booking.datamaster.gr (see above: tenant, site key and form code to be created on the platform).
