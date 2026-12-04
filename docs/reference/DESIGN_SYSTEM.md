# Design system (Go Euro Golf)

Hand-built with Tailwind CSS v4, copied from the look of goeurogolf.com (2026-12-03): dark navy and cream sections, gold accents, large light Italiana headings whose last words are gold italic, light Jost text, square gold buttons. **Every brand-specific value lives in one place: the `@theme` block in `resources/css/app.css`.** Re-skinning = editing that block (plus the logo and the seeded copy).

## Tokens (`resources/css/app.css`)
The token names come from the platform (so every view keeps working); the values are goeurogolf.com's Elementor globals.

| Token | Value | Use |
|---|---|---|
| `--color-brand-navy` | `#1F2535` | text, header after scroll, dark sections, survey header |
| `--color-brand-navy-dark` | `#181E2E` | footer bar, darkest bands, overlays |
| `--color-brand-gold` | `#D5A24B` | CTA buttons (**navy text**, 6.6:1), accents and gold text **on navy only** |
| `--color-brand-red` | `#D5A24B` (= gold) | the CTA fill used by `.btn-primary` and older views |
| `--color-brand-blue`, `--color-brand-red-dark` | `#7A5C26` dark gold | accent **text** on light backgrounds (eyebrows, accent words, prices, links): 5:1 on cream |
| `--color-brand-gold-dark` | `#B98A38` | icons, borders on light backgrounds |
| `--color-brand-sky` / `-sky-light` / `-mist` | `#F5E8D3` / `#FFF7EA` / `#F8F4EA` | cream section and card backgrounds |
| `--color-brand-cream` | `#EBD8B8` | borders on cream |
| `--color-brand-orange` | `#B0956A` tan | small decorations (never small text) |
| `--color-ink` / `--color-ink-soft` | `#1F2535` / `#525868` | headings / body text |
| `--color-error` | `#B42318` | form errors |
| `--font-display` | Italiana (one weight, `@fontsource/italiana`) | headings (weight 400) |
| `--font-sans` | Jost (variable, `@fontsource-variable/jost`), base weight 350 | body, buttons, labels |
| `--font-nav` | Lexend Deca 500 (`@fontsource/lexend-deca`) | header menu items (17px) |
| `--font-eyebrow` | DM Sans 400/500/600 (`@fontsource/dm-sans`) | home hero eyebrow (16px), Golf Courses mega menu labels |
| `--font-code-label` | JetBrains Mono 600 (`@fontsource/jetbrains-mono`) | "Explore all golf courses" button in the Golf Courses mega menu (as on the source) |
| `--radius-card` | `.25rem` | cards (the source is nearly square) |

Contrast (WCAG AA): gold on white is 2.3:1, so gold is never used for text on light backgrounds; use `text-brand-blue` (dark gold) there.

## Component classes (`@layer components`)
`.btn` + `.btn-primary` (gold, navy text) `| .btn-gold | .btn-white | .btn-outline | .btn-outline-light`, `.btn-sm` / `.btn-lg` (2px radius, uppercase, letter-spaced); `.field-label`, `.field-input`, `.field-error`; `.geg-eyebrow` (section eyebrow as on the source: DM Sans 14px / 400, 1.2px tracking, uppercase, gold, then a 70px gold gradient rule; gold on cream is below AA, kept at the owner's request), `.geg-h2` (section title: Italiana 600, 60px navy #181E2E, `-54|45|42`, `-deep`), `.geg-accent` (gold #D5A24B italic accent words on every background), `.geg-desc` (description: Jost 300 18px navy, `on-dark`), `.geg-hero-title` / `.geg-hero-intro` (inner hero H1 60px / intro 18px), `.geg-prose` (rich text), `.geg-tab` (golf course tab text: small uppercase sub-headings with a gold rule, square gold bullets), `.geg-marquee` (endless course-name ticker), `.flag-rule` (thin gold line), `.container-x`, `.home-sec` (90px / 60px section padding from tablet up), `.mobile-center`.

## Section partials (`resources/views/partials/geg`)
`heading`, `hero` (photo/video + H1 + survey + ticker), `ticker`, `why`, `reviews`, `experience`, `how`, `travel-band`, `savings`, `moments`, `faq`, `contact-today`. Use them instead of writing a section again; the landing page section types (`landing/sections/*`) wrap them.

## Blade components (`resources/views/components`)
| Component | Purpose |
|---|---|
| `<x-hero-survey>` | the survey card ("Plan Your Golf Journey / Complete the survey. Save up to 27%."), data-driven steps (Admin > Hero quiz), last step = the enquiry form |
| `<x-geg-package-card :package heading-tag>` | package card as on goeurogolf.com listings |
| `<x-course-card :course>` | golf course photo card |
| `<x-enquiry-form form-id form-name :package :extras :modal :quiz>` | the shared enquiry form (consent, reCAPTCHA, honeypot) |
| `<x-picture :path alt sizes priority hires>` | responsive WebP `<img>` from the Media table |
| `<x-video-bg src poster>` | muted looping video from `public/videos/` (never on phones / reduced motion; lazy) |
| `<x-faq-item question open>` | native `<details>` accordion |
| `<x-stars :rating>`, `<x-icon name>`, `<x-button>`, `<x-form-field>` | small pieces |
| Modal | `partials/modal.blade.php`, `$store.modal.show({form, packageId, title, subtitle, prefill})` |
| Admin | `<x-admin.field>`, `<x-admin.rich>` (Trix), `<x-admin.image>` |

## Heading scale
| Level | Size (mobile / desktop) | Use |
|---|---|---|
| Home H1 | 42px / 82px, weight 600, uppercase, last word gold italic | home hero |
| Page H1 | 32px / 60px, weight 600, last words gold italic (course and package names 42px) | every other hero |
| Section H2 (`.geg-h2`) | 36px / 60px, weight 600, navy (54px steps, savings, why travel, moments, FAQ; 45px content pages; 42px why blocks and course lists) | section titles via `partials/geg/heading` |
| Card H3 | 17-24px | cards, steps |
Avoid `!text-*` overrides on headings; change the base scale instead.

## Layout rules
Mobile first; content in `.container-x`; side gutters never below 16px; nothing wider than the viewport. Motion respects `prefers-reduced-motion` (marquees stop, videos do not load). One `<h1>` per page (the hero).

## Re-skinning for another GoTour brand
1. Change the colour and font tokens in `@theme`; fonts: `npm i @fontsource...`, update the `@font-face` blocks and `App\Support\Seo::fontPreloads()`.
2. Check text-on-colour contrast (AA 4.5:1, 3:1 for large text).
3. Admin > Site settings: brand name, company name, logo, favicon, default SEO.
4. Replace `public/images/site/*`, `database/seed-images/*` + `credits.json` + `ImageSeeder::ALT`, the videos in `public/videos/`, and the copy in `partials/geg/*` and `home.blade.php`.
5. `npm run build` and `php artisan test`.
