# findemich: what's left before launch

The site at https://findemich.eu is live, but the business that will run it hasn't opened yet, so it has no listings.
These are the things to do before it's ready for real visitors.

_Last updated: 10 December 2026_

## Legal (must do before launch)

- [ ] **Add an Impressum page** with a link in the footer. German law (§5 DDG) requires it on commercial sites.
  It names the **operator**, meaning the business that runs findemich, not the developer. It needs the operator's:
  - full name or company name, with legal form (e.g. GmbH, UG, Einzelunternehmen)
  - postal address (no PO box)
  - email and phone number
  - trade register entry and VAT ID, once they have them
- [ ] **Update the privacy policy (Datenschutzerklärung)**
  - [ ] Name the operator as the controller, with contact details.
  - [ ] Map: tiles load from OpenStreetMap (OSMF, UK), so visitors' IP addresses are sent there.
  - [ ] Fonts: loaded from Bunny Fonts (bunny.net).
  - [ ] Translation: business descriptions are sent to MyMemory (and DeepL, if a key is set). No visitor data is sent.
  - [ ] Contact form: what is stored and sent (name, email, message) and who receives it.
  - [ ] Cookies: matches what the cookie banner actually sets.
- [ ] **Check the Terms (AGB)** against what the operator actually offers (listing and Meta ads, prices, contract terms).
- [ ] Optional: ask a German lawyer or an Impressum/privacy generator (e.g. e-recht24) to check both texts.

## Content

- [ ] **Add the first real businesses.** Get each owner's permission, and use their own photos or properly licensed ones.
      Never use watermarked stock previews. The old placeholder used one; it was removed on 10 December 2026.
- [ ] Check the About page and the "For business owners" text match the real offer (Meta ads, monthly reports, "no extra cost").
- [ ] Check the email address and phone number on the Contact page (contact@findemich.eu, +49 157 50778415) belong to the operator.

## Technical

- [ ] **Send a real test message through the live contact form** and confirm it arrives. (Mail is set up over SMTP but hasn't been tested live.)
- [ ] **Rename `APP_NAME` in the server's `.env`** from `Laravel` to `findemich`. This changes the session cookie name and logs everyone out once, so do it before launch.
- [ ] Optional: add `DEEPL_API_KEY` (free key, better translations) or `MYMEMORY_EMAIL` (higher free limit) to the server's `.env`.
- [ ] Optional: fix the old starter-kit test `tests/Feature/DashboardTest.php` (expects non-admins to see the dashboard, which is admin-only).
- [ ] Optional: fix the 5 existing TypeScript errors reported by `vue-tsc` (unknown button variants, `getInitials`, `MapDemo` props).

## Good to know

- Deploy: from `main` with a clean working tree, run `./deploy.sh`. It builds the frontend locally, because the server can't run the Vite 8 build.
- Server: SSH alias `findemich`, app in `~/domains/findemich.eu`, backups in `~/backups`.
  The deleted placeholder listing ("Feurige Toscana") is backed up there as `partner-3-20261210-2133.json`, with its photo.
