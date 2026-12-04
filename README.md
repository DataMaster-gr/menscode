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

The site sets no cookies and loads nothing from third parties (fonts are self-hosted in `fonts/`), so it shows an information-only notice, not a consent banner. The notice remembers its dismissal with one `localStorage` key (`mc-notice`).

The policy is the `#privacy` view in `index.html`. Fill in the placeholders highlighted in red before launch: controller name and contact email, form email provider, inbox provider, hosting provider, retention period. Do not add a postal address or phone number (the controller is a private individual). If analytics, a booking widget or any other cookie-setting tool is added later, update the policy and replace the notice with a real consent banner.

## Still pending from the client

FAQ answers and the "Η προσέγγισή μου" texts (current text is a draft), contact details, privacy policy, final photos. A booking platform integration may be added later.
