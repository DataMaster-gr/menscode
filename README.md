# MEN'S CODE website

Static site for MEN'S CODE (dating & relationship coaching). No build step: deploy the folder as-is to any static host.

- `index.html`: the whole site. The three pages (Αρχική, Υπηρεσίες, Η προσέγγισή μου) are views switched by the URL hash (`#home`, `#services`, `#approach`).
- `img/`: logo and photos. The two portraits are temporary crops from the design mockups and should be replaced with the final photos.

## Contact form setup

The form sends each request by email through [Web3Forms](https://web3forms.com), so no server is needed.

1. Go to web3forms.com, enter the inbox that should receive the requests and get the free access key.
2. In `index.html`, search for `FORM_ACCESS_KEY` and replace `YOUR-WEB3FORMS-ACCESS-KEY` with that key.
3. Deploy, then send a test request from the live site.

Until the key is set, the form shows a "not configured" message and sends nothing. A hidden honeypot field filters simple spam bots.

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

FAQ and "Η προσέγγισή μου" texts are the client's final texts (December 2026). Still open: confirmation of 20 vs 15 minutes and button wording, controller name and email in the privacy policy, final photos. A booking platform integration may be added later.
