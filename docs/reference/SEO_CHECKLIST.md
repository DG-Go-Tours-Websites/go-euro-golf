# SEO and launch checklist

## Built in (verify, don't rebuild)
- Fully server-rendered HTML, one `<h1>` per page (a test enforces it), semantic landmarks (`header`, `nav`, `main`, `footer`), skip link, descriptive link text.
- Unique `<title>` and meta description per page (edit in Admin), canonical URL, Open Graph + Twitter cards, per-page `noindex` toggle.
- JSON-LD: `TravelAgency` (all pages), `BreadcrumbList`, `FAQPage` (tour type, destination and travel style pages when they have FAQs of their own, `/faqs` and packages with FAQs; the home page shows no FAQs so it has none), `TouristTrip` (packages; **no price Offer is emitted while a package is flagged Sample**), `Article` (guides).
- `/sitemap.xml` auto-generated (excludes drafts, noindex, thank-you, admin); `/robots.txt` blocks `/admin`, `/thank-you`, `/enquiry` and lists the sitemap. Filtered package listings (`?type=`/`?destination=`) are `noindex`.
- Images: WebP, `srcset`, width/height set (no layout shift), lazy below the fold, hero preloaded, alt text mandatory in admin. Fonts self-hosted, `font-display: swap`, preloaded. About 30 KB gzipped JS and 15 KB CSS (brotli) on public pages. reCAPTCHA loads only when a form is used.
- Security headers, HTTPS HSTS header when served over HTTPS, `.htaccess` compression and long caching for `/build`.

## Lighthouse (Go Euro Golf, 2026-12-03, Lighthouse 12.8, Chrome headless)
**Nothing below 90.** Local copy behind `scripts/lighthouse-proxy.mjs`, full goeurogolf.com content and photos imported.

| Page | Size | Perf | A11y | Best practices | SEO | LCP |
|---|---|---|---|---|---|---|
| `/` | Mobile | 95 | 100 | 96** | 100 | 2.9 s |
| `/` | Desktop | 99 | 100 | 96** | 100 | 0.8 s |
| `/packages/mystic-south-west-ireland-golf-voyage` | Mobile | 98 | 100 | 96** | 100 | 2.4 s |
| `/packages/mystic-south-west-ireland-golf-voyage` | Desktop | 100 | 100 | 96** | 100 | 0.6 s |
| `/destinations/ireland` | Mobile | 94 | 100 | 96** | 100 | 3.0 s |
| `/golf-course/lahinch-golf-club` | Mobile | 99 | 100 | 96** | 100 | 2.0 s |
| `/golf-courses` | Desktop | 98 | 100 | 96** | 100 | 0.8 s |
| `/how-to-book` | Mobile | 99 | 98 | 96** | 100 | 1.8 s |

** Only the proxy CORS noise (fonts linked to `APP_URL` :8000 loaded from :8001); 100 against the real host. Fixed on the way: duplicate "More Info" link text on package cards (the second link now reads "View trip"), the golf course facts `<dl>` structure, and `h4` sub-headings in copied course tabs (rendered as `h3`). The background videos never load on phones, so they do not affect the mobile scores.

**How it was measured.** The live host (Hostinger CDN) answers Lighthouse with `403`, so the live site cannot be audited with it (use PageSpeed Insights or Chrome DevTools on the live site instead). The numbers above are from a local copy behind `scripts/lighthouse-proxy.mjs`, which serves `public/` files directly with brotli and the production cache headers (`php artisan serve` alone is single-threaded and uncompressed: it scored 77 and 86 on mobile purely because of that). Best practices reads 96 if you test through the proxy because assets are linked to `APP_URL` (:8000) and Chrome logs CORS errors; test `php artisan serve` directly for that category, or set `APP_URL=http://127.0.0.1:8001`.
```
php artisan serve                      # terminal 1
node scripts/lighthouse-proxy.mjs      # terminal 2 (project root)
npx lighthouse http://127.0.0.1:8001/ --preset=desktop --view      # or omit --preset for mobile
```
MySQL must be running (XAMPP) for the local copy to render. Run each mobile test a couple of times and ignore a first run straight after editing a Blade file (view recompile makes FCP spike to about 4.5 s).

**Platform history:** the fixes from earlier platform sites (no `sr-only` text inside home carousels, `<dt>` before `<dd>` in counters, descriptive link text) are kept. The photos are served with 7-day cache headers (`/build` is immutable for a year); long-lived caching for `/storage` is a possible later gain.

## Before launch
- [ ] Replace every `[CONFIRM: ...]`, SAMPLE and PLACEHOLDER item (CONTENT_TO_CONFIRM.md).
- [ ] Real **reCAPTCHA keys** (domain registered), test keys removed.
- [ ] Legal company name confirmed (default "Go Euro Golf"; it appears in the consent text).
- [ ] Terms and Privacy **reviewed by a lawyer**; bump the terms version.
- [ ] Phone/email/address set; notification emails set and a real enquiry email received.
- [ ] GTM ID set; conversion fires once on `/thank-you` (Tag Assistant). GHL: `ghl:setup`, `ghl:test`, one live enquiry appears with UTMs.
- [ ] `APP_ENV=production`, `APP_DEBUG=false`, HTTPS forced, `www`/non-www redirect chosen, canonical host matches.
- [ ] Search Console: verify domain, submit `sitemap.xml`; check Coverage/Enhancements for structured data.
- [ ] Rich Results Test on `/faqs` (FAQ) and one package.
- [ ] Titles <= 60-70 chars, descriptions 120-160 chars, unique; share image set; favicon set.
- [ ] Every image has meaningful alt text; photo credits page still linked (CC BY).
- [ ] Mobile check at 360, 768, 1280: no horizontal scroll, tap targets, sticky header, modal, quiz.
- [ ] Keyboard-only pass through the quiz and forms (focus visible); contrast AA (palette is checked: tangerine is never used for small text on white).
- [ ] Google Ads: message match (H1/sub-heading edited per campaign in Admin > Pages > Home), click-to-call number shown, final URL with UTM suffix, auto-tagging on.
- [ ] 404 page, `/robots.txt`, `/sitemap.xml` open on the live domain.
- [ ] Cookie/consent banner needs for your target markets reviewed (US ads only is lighter; EU/UK visitors need more). Not built.
