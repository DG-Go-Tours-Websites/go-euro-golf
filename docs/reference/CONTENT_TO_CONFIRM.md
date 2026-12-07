# Content to confirm (Go Euro Golf)

Everything that needs the owner's input before launch. The site is a copy of goeurogolf.com (2026-12-03); facts the source states are copied as written (owner decision, 2026-12-03), so this list is about **keys, legal, contact details and things that look wrong on the source itself**. Placeholders in the code are written `[CONFIRM: ...]`, `SAMPLE` or `PLACEHOLDER`; the admin dashboard's Site health box shows the most important ones.

## 1. Accounts and keys (enter them in the admin, never in code)
| What | Where | Notes |
|---|---|---|
| Domain and `APP_URL` | `.env` on the server | [CONFIRM: domain for the new site (goeurogolf.com itself, or a new one?)] |
| Hosting details | git-ignored `.deploy.env` (`GEG_SSH_HOST`, `GEG_SSH_PORT`, `GEG_SSH_USER`, `GEG_REMOTE_APP`, `GEG_URL`, `GEG_REPO`, DB names) | [CONFIRM: Hostinger account / app folder; GitHub repository for this site]. First install: `GEG_ADMIN_EMAIL=... bash scripts/first-deploy.sh` (docs/reference/DEPLOYMENT.md). |
| GoHighLevel | Admin > GoHighLevel | Its **own** location (sub-account) ID and private integration token; then "Create missing custom fields" (adds `Tour Type`, `Quiz: Transport`, `Quiz: Clubs` ...). Off until set. |
| Google Sheet | Admin > Google Sheets | A **new** sheet + Apps Script (the screen shows the script with a new token). Off until set. |
| reCAPTCHA v2 | Admin > reCAPTCHA | Keys registered for the new domain. Local `.env` uses Google's public test keys (the screen warns while they are live). |
| Google Tag Manager | Admin > Site settings > GTM ID | A new container; attach the **Google Ads conversion** to the `enquiry_thank_you` event. Do not copy the source site's tracking IDs. |
| Notification email | Admin > Site settings > "Send new-enquiry emails to" | Empty = no staff email. |
| Admin users | Admin > Admin users | The local seed admin is `admin@example.com`; create the real accounts (Administrator / Editor). |

## 2. Legal review
- **Legal company name** (Admin > Site settings > Company name): set to `GoEuroGolf` as a placeholder. [CONFIRM: registered company name; it fills `{company}` in the consent text and Terms.]
- **Terms and Conditions** and **Privacy Policy** are the source's own text, copied as written. They need a legal check for this site (they mention payment information, the source's processors, CleanTalk anti-spam ...). After any change, bump **Terms version** (Admin > Site settings, now `2026-12-draft-1`).
- **Consent wording** on every form is the platform's fixed text (`config/goeurogolf.php`, `consent_text`): one box covering Terms, Privacy and SMS. The source uses two boxes (SMS + Privacy/Terms) with slightly different words. [CONFIRM: which wording legal approves; do not reword without sign-off.]

## 3. Contact details (Admin > Site settings)
- Email: the address shown on every goeurogolf.com page is a personal one, `patriciarowland@goeurogolf.com`. [CONFIRM: keep it public, or use a shared inbox such as info@?]
- Phone: `+1 866 217 8751` (the number goeurogolf.com shows). The source's templates also contain `1-800-686-5645`. [CONFIRM: which number(s) to show]
- Address: Kilroys House, Patrick Street, Mullingar, Co. Westmeath, N91 N6CW. Office hours: 9 AM to 5 PM GMT, Monday through Friday. Facebook: facebook.com/goeurogolf (the only social profile on the source).
- Logo / favicon: the source's files (`public/images/site/logo-white.png`, `logo-gold.png`, `favicon.png`). Upload a higher-resolution or SVG logo in Admin > Site settings if you have one.

## 4. Things on the source that look wrong (copied as they are)
- **Ireland country page**: the "Explore the magic of Ireland golfing" paragraph is about Scotland ("Scotland is the birthplace of golf ..."). [CONFIRM: Ireland text] (Admin > Destinations > Ireland > Description)
- **Spain country page**: the same Scotland paragraph was pasted after the Spain text; that pasted part was left out (only formatting fix made).
- **Review counts differ between pages**: 512+ (home, most pages), 154+ (England page, testimonials page), 586+ (Why Book With Us). The site uses one setting: 512 (Admin > Site settings). Package pages show per-package review counts (e.g. 512, 641, 37) and ratings 4.7 / 4.9 as on the source. [CONFIRM: the real Google review count and rating; never enter a number that is not the real profile]
- **"Since 1999"** (footer) vs **"Over 12 years experience"** (old package pages) vs the About page. [CONFIRM: founding year]
- **Award claim** (About): "the only tour operator in the Midlands Ireland that have won awards for the best established business in county Westmeath and the best overall business IBYE". Copied as written. [CONFIRM: wording and year if you want it kept]
- **Quote service vs tour operator**: the home FAQs describe a free quote-comparison service ("3–5 tailored quotes from trusted Ireland golf tour specialists", "we receive a small commission from the operator"), while other pages describe Go Euro Golf as the operator (own fleet, own payment system). Copied as written. [CONFIRM: which story the site should tell]
- **Blog**: the three posts on goeurogolf.com/blogs are short teasers (no full posts) about Ireland family days out, food and haunted castles, with old branding ("GoEuroTours", "Irish Gold tour", "chauffeur driven tour"). Copied as written. [CONFIRM: replace with real golf travel guides (Admin > Travel guides)]
- **Counters** "214 Europe Locations / 149 Private Tours / 12 Personal Advisors / 24 Hour Support" and "789 people are enjoying this trip!" are copied from the source.
- **Prices**: EUR as on the package pages. The source's header mini cards show "$" for the same packages. [CONFIRM: currency for US visitors]
- **Experience tiers**: only the 8 Ireland packages have a tier (Signature / Premium / Classic). The other 31 visible packages have none. [CONFIRM: give them tiers?] (Admin > Packages > Experience tier)
- **Golf course tabs**: the photos in the Facilities / Dining / Events / Famous Visitors tabs are the same few stock photos on most source course pages; "No. of Par" and "Total Length" list several courses in one line.

## 5. Hidden content (owner decision)
- Italy, South Africa, New Zealand and Australia: destinations are switched off and their 17 packages unpublished. On the source these packages have **no itinerary, inclusions or price** (empty templates). Before switching any of them on: Admin > Destinations (tick "Show on the site", fill the page copy) and Admin > Packages (publish). [CONFIRM]
- Travel styles: hidden (routes answer 404). To bring them back, restore the routes in `routes/web.php` and add styles in Admin > Travel styles.
- Meet Our Team (`/meet-our-team`): the source has no team page; the platform page is kept, **noindex and not in the menus**, with six `[PLACEHOLDER]` cards (Admin > Team). [CONFIRM: add real people or leave hidden]

## 6. Forms and quiz
- The survey copies the source's questions in order. The source also has follow-up questions shown only for some answers ("Is there an area of Ireland you would like to prioritize?" -> Southern / West / East Ireland; "Would you like to try here?" -> Scotland / Wales / England / Northern Ireland). Done 2026-12-04: they are conditional steps, as on the source. Note: on the source the West and East Ireland options save each other's value (a source bug); here each saves the area it shows.
- The home page hero follows the source design ("Where to play" + "Discover Golf Trips"), so the survey card is not in the home hero (it is on every country, course, package, hub and inner page, and every "Get a Quote" button opens the form). [CONFIRM: add the survey to the home hero for Google Ads traffic?]

## 7. Photos and videos
- All photos and the two videos come from goeurogolf.com (owner confirmed the rights). Some are AI-generated on the source (file names such as `ChatGPT-Image-…`, `gemini-generated-image-…`, used for some package day photos and the England/Wales destination cards). [CONFIRM: keep, or replace with real photos; the Photo credits page lists them as GoEuroGolf images]
- The videos (`public/videos/hero.mp4` 11.9 MB, `banner.mp4` 9.4 MB) are hosted for the source on third-party domains (lovable.app). [CONFIRM: rights; compress to ~5 MB each with HandBrake for speed (they never load on phones)]
- Package pages show the listing-card photo of each package plus one photo per itinerary day.
- **Golf course hero videos** (2026-12-07): 109 of the 132 course pages play the same film the source plays behind the hero (Admin > Golf courses > Hero video; list in `database/seeders/data/source/course-videos.json`). 100 are YouTube videos (played through youtube-nocookie.com), 2 Vimeo, and 7 are video files on the clubs' own websites (Finca Cortesin, Ganton, Royal Birkdale, Royal Porthcawl, Southerndown, Terras da Comporta Torre / Dunas), played from there as the source does. They belong to the clubs and channels that published them; if a club moves or deletes a file, that hero shows its photo. [CONFIRM: fine to embed them; mention YouTube / Vimeo in the Privacy Policy and cookie banner.] The other 23 courses have no film on the source and show their photo.

## 7b. Become a Supplier contact email
- [CONFIRM: the supplier contact email.] The source page "Get in Touch" paragraph shows a broken address ("suppliers@92.205.0.153"; our stored text had a Cloudflare placeholder). The page uses the site email (Admin > Site settings) for the link and for "Apply Now". Give the real supplier address if it differs.

## 8. Before launch
- Run `php artisan source:import` on the server once (deploy.sh does it in the background) so every photo is downloaded.
- Lighthouse on the live domain (docs/reference/SEO_CHECKLIST.md).
- Submit one enquiry from each form on the live domain and check GHL, the sheet, the email and the GTM events.
