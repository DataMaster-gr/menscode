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

Do this once the site content is final. The form markup can stay as it is; only the submit code and the policy change.

**Needed from DataMaster first**
- Endpoint URL for a new request (or the widget/embed code, if that is the chosen route).
- How the site authenticates (public site key, form id, none) and whether the key may be public in the page.
- Field names and which are required. The form sends: name, email, phone (optional), message (optional), consent (yes), and a honeypot.
- Response format for success and error, so the page can show the right message.
- CORS allowed for the final domain (and the preview, if needed).
- Who gets notified (email to the client, entry in the platform or both), where the data is stored (EU?) and for how long.
- Whether a widget or script would set cookies or load anything from booking.datamaster.gr in the visitor's browser.

**Changes in `index.html`**
1. In the script, block "Contact form": set `FORM_ENDPOINT` to the booking.datamaster.gr endpoint, replace `FORM_ACCESS_KEY` with its key (or remove it), and change the `body` payload to the service's field names. Keep the honeypot, the validation and the "not configured" guard.
2. Adjust the success/error check to the service's response format.
3. Privacy policy (`#privacy` view): set the form provider to DataMaster / booking.datamaster.gr (as processor on behalf of the controller), the storage location and the retention period, and remove any Web3Forms mention.
4. If the integration loads a script, iframe or anything that sets cookies, update the policy's cookie section and add a real consent banner.
5. Update this README (remove the Web3Forms steps) and send a test request from the live site.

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

FAQ and "Η προσέγγισή μου" texts are the client's final texts (December 2026). Still open: confirmation of 20 vs 15 minutes and button wording, controller name and email in the privacy policy, final photos. Contact form switch to booking.datamaster.gr (details from DataMaster, see above).
