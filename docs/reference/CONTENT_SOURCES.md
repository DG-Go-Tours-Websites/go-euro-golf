# Content sources (goeurogolf.com)

Every page of https://goeurogolf.com/ used for this site, copied on **2026-12-03** from the owner's own site (the owner confirmed they hold the rights to the text and images). Text is copied as written (only spelling and obvious formatting fixed: see the notes at the end). Old URLs answer with a 301 to the new address (`routes/web.php`).

## How the copy was made (and how to refresh it)

1. `bash scripts/source-import/dump-geg.sh`: WordPress REST API (packages, pages, posts, golf courses, taxonomies) + the rendered HTML of every page, package and golf course in the sitemaps, into `storage/source-dump` (git-ignored).
2. `node scripts/source-import/extract-geg.mjs storage/source-dump`: writes `database/seeders/data/source/{packages,courses,pages,hubs}.json` (`posts.json` was written by hand from /blogs/).
3. `php artisan source:import` (the seeders run it without photos; a plain run adds the photos; `--refresh` overwrites rows).
4. Design photos of the home page and shared sections: `php scripts/source-import/seed-images-geg.php` -> `database/seed-images/*.jpg` + `credits.json`. Videos: `public/videos/hero.mp4` (https://euro-links-luxe.lovable.app/…/hero-links.mp4) and `banner.mp4` (https://page-play-booster.lovable.app/…/european-golf-film-h264.mp4), the films goeurogolf.com plays in its home hero and reviews band.

## Site pages

| Source URL | Here | Template |
|---|---|---|
| https://goeurogolf.com/ | `/` | home.blade.php |
| https://goeurogolf.com/destinations/ | `/destinations` | destinations/index (Page `destinations`) |
| https://goeurogolf.com/golf-courses/ | `/golf-courses` | golf-courses/index (Page `golf-courses`) |
| https://goeurogolf.com/ireland/ | `/destinations/ireland` | destinations/show (Admin > Destinations) |
| https://goeurogolf.com/ireland-golf-courses/ | `/golf-courses/ireland` | golf-courses/country (Page `courses-ireland`) |
| https://goeurogolf.com/list-golf-courses-ireland/ | `/golf-courses/ireland` | 301 (all courses are on the hub) |
| https://goeurogolf.com/scotland/ | `/destinations/scotland` | destinations/show (Admin > Destinations) |
| https://goeurogolf.com/scotland-golf-courses/ | `/golf-courses/scotland` | golf-courses/country (Page `courses-scotland`) |
| https://goeurogolf.com/list-golf-courses-scotland/ | `/golf-courses/scotland` | 301 (all courses are on the hub) |
| https://goeurogolf.com/england/ | `/destinations/england` | destinations/show (Admin > Destinations) |
| https://goeurogolf.com/england-golf-courses/ | `/golf-courses/england` | golf-courses/country (Page `courses-england`) |
| https://goeurogolf.com/list-golf-courses-england/ | `/golf-courses/england` | 301 (all courses are on the hub) |
| https://goeurogolf.com/wales/ | `/destinations/wales` | destinations/show (Admin > Destinations) |
| https://goeurogolf.com/wales-golf-courses/ | `/golf-courses/wales` | golf-courses/country (Page `courses-wales`) |
| https://goeurogolf.com/list-golf-courses-wales/ | `/golf-courses/wales` | 301 (all courses are on the hub) |
| https://goeurogolf.com/portugal/ | `/destinations/portugal` | destinations/show (Admin > Destinations) |
| https://goeurogolf.com/portugal-golf-courses/ | `/golf-courses/portugal` | golf-courses/country (Page `courses-portugal`) |
| https://goeurogolf.com/list-golf-courses-portugal/ | `/golf-courses/portugal` | 301 (all courses are on the hub) |
| https://goeurogolf.com/spain/ | `/destinations/spain` | destinations/show (Admin > Destinations) |
| https://goeurogolf.com/spain-golf-courses/ | `/golf-courses/spain` | golf-courses/country (Page `courses-spain`) |
| https://goeurogolf.com/list-golf-courses-spain/ | `/golf-courses/spain` | 301 (all courses are on the hub) |
| https://goeurogolf.com/about-us/ | `/about` | own page |
| https://goeurogolf.com/how-to-book/ | `/how-to-book` | pages/content (Page `src-how-to-book`) |
| https://goeurogolf.com/why-book-with-us/ | `/why-book-with-us` | pages/content (Page `src-why-book-with-us`) |
| https://goeurogolf.com/careers/ | `/careers` | pages/content (Page `src-careers`) |
| https://goeurogolf.com/becoming-a-supplier/ | `/becoming-a-supplier` | pages/content (Page `src-becoming-a-supplier`) |
| https://goeurogolf.com/press/ | `/press` | pages/content (Page `src-press`) |
| https://goeurogolf.com/price-guarantee/ | `/price-guarantee` | pages/content (Page `src-price-guarantee`) |
| https://goeurogolf.com/partners-who-we-work-with/ | `/partners-who-we-work-with` | pages/content (Page `src-partners-who-we-work-with`) |
| https://goeurogolf.com/guest-reviews-ratings/ | `/testimonials` | own page |
| https://goeurogolf.com/contact-us/ | `/contact` | own page |
| https://goeurogolf.com/terms-and-conditions/ | `/terms-and-conditions` | own page |
| https://goeurogolf.com/privacy-policy/ | `/privacy-policy` | own page |
| https://goeurogolf.com/blogs/ | `/guides` | own page |
| https://goeurogolf.com/thank-you/ | `/thank-you` | own page |
| https://goeurogolf.com/experience-tier/signature-golf-tour/ | `/tours/signature-golf-tour` | tours/show (tour type) |
| https://goeurogolf.com/experience-tier/premium-golf-tour/ | `/tours/premium-golf-tour` | tours/show (tour type) |
| https://goeurogolf.com/experience-tier/classic-golf-tour/ | `/tours/classic-golf-tour` | tours/show (tour type) |
| https://goeurogolf.com/italy/ | `(hidden)` | destination inactive, owner decision 3 |
| https://goeurogolf.com/south-africa/ | `(hidden)` | destination inactive, owner decision 3 |
| https://goeurogolf.com/blogs/ (3 posts, no post pages on the source) | `/guides/{slug}` | blog posts |

Not copied (drafts and leftovers in the source sitemap). Those with an equivalent page 301 to it (`-old`/`-test` pages, `/home-testing/`, `/package/`, `/golf-tour(s)/`, `/golf-courses-lists/`, `/list-golf-courses/`, `/testimonial/`); the others answer 404: `-old` and `-test` pages, `/home-testing/`, `/destinations-template/`, `/package/`, `/golf-tour/`, `/golf-tours/`, `/golf-courses-lists/`, `/list-golf-courses/`, `/hello-world/`, `/hello-nature/`, `/free-golf-trips/`, `/group-payments/`, `/travel-agents/`, `/resource/`, `/testimonial/`, `/north-west-tour/`, `/italy-golf-courses/`, `/south-africa-golf-courses/`, `/australia-golf-courses/`, `/new-zealand-golf-courses/`, `/uae-golf-courses/`, taxonomy archives (`/package_type/*`, `/location-of-golf-course/*`, `/golf-course/{region}/`).

## Packages (56)

| Source URL | Country | Tier | Price | Here |
|---|---|---|---|---|
| https://goeurogolf.com/packages/camino-frances-luxury-golf-experience-northern-spains-historic-fairways/ | spain | - | €1999 per person | `/packages/camino-frances-luxury-golf-experience-northern-spains-historic-fairways` |
| https://goeurogolf.com/packages/mallorcas-finest-fairways-coastal-scenery-refined-island-living/ | spain | - | €1999 per person | `/packages/mallorcas-finest-fairways-coastal-scenery-refined-island-living` |
| https://goeurogolf.com/packages/costa-del-sol-golf-odyssey/ | spain | - | €3899 per person | `/packages/costa-del-sol-golf-odyssey` |
| https://goeurogolf.com/packages/signature-golf-retreat-from-ocean-cliffs-to-golden-dunes/ | portugal | - | €2999 per person | `/packages/signature-golf-retreat-from-ocean-cliffs-to-golden-dunes` |
| https://goeurogolf.com/packages/algarve-fairways-seaside-escape/ | portugal | - | €1799 per person | `/packages/algarve-fairways-seaside-escape` |
| https://goeurogolf.com/packages/pga-aroeira-lisbon-golf-experience/ | portugal | - | €1099 per person | `/packages/pga-aroeira-lisbon-golf-experience` |
| https://goeurogolf.com/packages/dom-pedro-vilamoura-golf-retreat/ | portugal | - | €1399 per person | `/packages/dom-pedro-vilamoura-golf-retreat` |
| https://goeurogolf.com/packages/quinta-do-lago-golf-escape-a-luxury-algarve-fairway-experience/ | portugal | - | €1199 per person | `/packages/quinta-do-lago-golf-escape-a-luxury-algarve-fairway-experience` |
| https://goeurogolf.com/packages/gold-coast-brisbane-golf-escape-championship-to-coastal-fairways/ | australia (hidden) | - | - | `/packages/gold-coast-brisbane-golf-escape-championship-to-coastal-fairways` |
| https://goeurogolf.com/packages/adelaides-championship-circuit-a-tour-of-south-australias-finest-fairways/ | australia (hidden) | - | - | `/packages/adelaides-championship-circuit-a-tour-of-south-australias-finest-fairways` |
| https://goeurogolf.com/packages/mornington-peninsula-golf-retreat-coastal-classics-championship-fairways/ | australia (hidden) | - | - | `/packages/mornington-peninsula-golf-retreat-coastal-classics-championship-fairways` |
| https://goeurogolf.com/packages/australias-elite-golf-odyssey-from-coast-to-sandbelt/ | australia (hidden) | - | - | `/packages/australias-elite-golf-odyssey-from-coast-to-sandbelt` |
| https://goeurogolf.com/packages/mornington-peninsula-links-experience-coastal-golf-at-its-finest/ | australia (hidden) | - | - | `/packages/mornington-peninsula-links-experience-coastal-golf-at-its-finest` |
| https://goeurogolf.com/packages/southern-alps-golf-odyssey-from-queenstown-to-canterbury/ | new-zealand (hidden) | - | - | `/packages/southern-alps-golf-odyssey-from-queenstown-to-canterbury` |
| https://goeurogolf.com/packages/a-queenstown-alpine-adventure/ | new-zealand (hidden) | - | - | `/packages/a-queenstown-alpine-adventure` |
| https://goeurogolf.com/packages/alpine-greens-the-millbrook-golf-experience/ | new-zealand (hidden) | - | - | `/packages/alpine-greens-the-millbrook-golf-experience` |
| https://goeurogolf.com/packages/remarkable-rounds-golfing-queenstown-in-style/ | new-zealand (hidden) | - | - | `/packages/remarkable-rounds-golfing-queenstown-in-style` |
| https://goeurogolf.com/packages/scenic-golf-trails-north-island-nz/ | new-zealand (hidden) | - | - | `/packages/scenic-golf-trails-north-island-nz` |
| https://goeurogolf.com/packages/swing-through-the-garden-route/ | south-africa (hidden) | - | €799 (from €1499) per person | `/packages/swing-through-the-garden-route` |
| https://goeurogolf.com/packages/fairways-of-the-lake-golfing-the-beauty-of-como/ | italy (hidden) | - | €4599 (from €5499) per person | `/packages/fairways-of-the-lake-golfing-the-beauty-of-como` |
| https://goeurogolf.com/packages/the-best-of-veneto-golf/ | italy (hidden) | - | €1499 (from €1999) per person | `/packages/the-best-of-veneto-golf` |
| https://goeurogolf.com/packages/piedmont-golf-escape-7-nights-at-relais-montemarino/ | italy (hidden) | - | €1099 (from €2499) per person | `/packages/piedmont-golf-escape-7-nights-at-relais-montemarino` |
| https://goeurogolf.com/packages/italian-fairways-a-ryder-cup-adventure/ | italy (hidden) | - | €3899 (from €4999) per person | `/packages/italian-fairways-a-ryder-cup-adventure` |
| https://goeurogolf.com/packages/fairways-and-frontiers-a-western-cape-experience/ | south-africa (hidden) | - | €1999 (from €2599) per person | `/packages/fairways-and-frontiers-a-western-cape-experience` |
| https://goeurogolf.com/packages/the-coastal-swing-golf-wine-wilderness-in-south-africa/ | south-africa (hidden) | - | €1499 (from €2499) per person | `/packages/the-coastal-swing-golf-wine-wilderness-in-south-africa` |
| https://goeurogolf.com/packages/timeless-mackenzie-designs/ | england | - | €4499 per person | `/packages/timeless-mackenzie-designs` |
| https://goeurogolf.com/packages/the-surrey-sandbelt-experience/ | england | - | €6099 per person | `/packages/the-surrey-sandbelt-experience` |
| https://goeurogolf.com/packages/tee-off-in-north-wales/ | wales | - | €1199 per person | `/packages/tee-off-in-north-wales` |
| https://goeurogolf.com/packages/exploring-the-fairways-of-south-wales/ | wales | - | €1499 per person | `/packages/exploring-the-fairways-of-south-wales` |
| https://goeurogolf.com/packages/sotogrande-golfing-excellence/ | spain | - | €4999 per person | `/packages/sotogrande-golfing-excellence` |
| https://goeurogolf.com/packages/golf-glamour-in-catalonia/ | spain | - | €2899 per person | `/packages/golf-glamour-in-catalonia` |
| https://goeurogolf.com/packages/sotogrande-beyond-a-journey-through-andalusias-legendary-golf-courses/ | spain | - | €2899 per person | `/packages/sotogrande-beyond-a-journey-through-andalusias-legendary-golf-courses` |
| https://goeurogolf.com/packages/a-scenic-golf-tour-of-lisbon-beyond/ | portugal | - | €1799 per person | `/packages/a-scenic-golf-tour-of-lisbon-beyond` |
| https://goeurogolf.com/packages/the-algarve-golf-leisure-escape/ | portugal | - | €1999 per person | `/packages/the-algarve-golf-leisure-escape` |
| https://goeurogolf.com/packages/lisbon-cascais-championship-golf-atlantic-coast-views/ | portugal | - | €2299 per person | `/packages/lisbon-cascais-championship-golf-atlantic-coast-views` |
| https://goeurogolf.com/packages/algarve-golf-escape-championship-courses-coastal-luxury/ | portugal | - | €1899 per person | `/packages/algarve-golf-escape-championship-courses-coastal-luxury` |
| https://goeurogolf.com/packages/wales-golf-adventure/ | wales | - | €3599 per person | `/packages/wales-golf-adventure` |
| https://goeurogolf.com/packages/wales-golf-escape/ | wales | - | €3599 per person | `/packages/wales-golf-escape` |
| https://goeurogolf.com/packages/golfing-the-north-wests-best/ | england | - | €3899 per person | `/packages/golfing-the-north-wests-best` |
| https://goeurogolf.com/packages/the-open-courses-adventure/ | england | - | €5299 per person | `/packages/the-open-courses-adventure` |
| https://goeurogolf.com/packages/golfing-in-the-heart-of-london/ | england | - | €3899 per person | `/packages/golfing-in-the-heart-of-london` |
| https://goeurogolf.com/packages/scottish-castle-links-golf-experience/ | scotland | - | €4890 | `/packages/scottish-castle-links-golf-experience` |
| https://goeurogolf.com/packages/scottish-highlands-golf-safari/ | scotland | - | €4495 | `/packages/scottish-highlands-golf-safari` |
| https://goeurogolf.com/packages/whisky-trail-golf-expedition/ | scotland | - | €2400 | `/packages/whisky-trail-golf-expedition` |
| https://goeurogolf.com/packages/celtic-coast-golf-retreat/ | scotland | - | €4075 | `/packages/celtic-coast-golf-retreat` |
| https://goeurogolf.com/packages/lochs-and-links-golf-expedition/ | scotland | - | €6065 | `/packages/lochs-and-links-golf-expedition` |
| https://goeurogolf.com/packages/highland-heritage-golf-tour/ | scotland | - | €4240 | `/packages/highland-heritage-golf-tour` |
| https://goeurogolf.com/packages/island-links-adventure/ | scotland | - | €4690 | `/packages/island-links-adventure` |
| https://goeurogolf.com/packages/mystic-south-west-ireland-golf-voyage/ | ireland | signature-golf-tour | €3699 (from €3999) | `/packages/mystic-south-west-ireland-golf-voyage` |
| https://goeurogolf.com/packages/celtic-seascapes-the-south-west-dublin-links-tour/ | ireland | signature-golf-tour | €3532 (from €3799) | `/packages/celtic-seascapes-the-south-west-dublin-links-tour` |
| https://goeurogolf.com/packages/northern-ireland-golf-odyssey/ | ireland | signature-golf-tour | €4890 (from €5190) | `/packages/northern-ireland-golf-odyssey` |
| https://goeurogolf.com/packages/ring-of-kerry-golf-experience/ | ireland | premium-golf-tour | €3787 (from €3999) | `/packages/ring-of-kerry-golf-experience` |
| https://goeurogolf.com/packages/dublin-the-norths-links-adventure/ | ireland | premium-golf-tour | €4495 (from €4695) | `/packages/dublin-the-norths-links-adventure` |
| https://goeurogolf.com/packages/wild-atlantic-way-north-west-golf-escape/ | ireland | classic-golf-tour | €2662 (from €2862) | `/packages/wild-atlantic-way-north-west-golf-escape` |
| https://goeurogolf.com/packages/dublins-fair-city-golf-expedition/ | ireland | classic-golf-tour | €2410 (from €2610) | `/packages/dublins-fair-city-golf-expedition` |
| https://goeurogolf.com/packages/emerald-isle-hidden-treasures-golf-journey/ | ireland | classic-golf-tour | €2675 (from €2875) | `/packages/emerald-isle-hidden-treasures-golf-journey` |

## Golf courses (132)

| Source URL | Country | Here |
|---|---|---|
| https://goeurogolf.com/golf-course/t-golf-calvia/ | spain | `/golf-course/t-golf-calvia` |
| https://goeurogolf.com/golf-course/real-club-de-golf-sotogrande/ | spain | `/golf-course/real-club-de-golf-sotogrande` |
| https://goeurogolf.com/golf-course/son-servera-golf-club/ | spain | `/golf-course/son-servera-golf-club` |
| https://goeurogolf.com/golf-course/golf-son-gual/ | spain | `/golf-course/golf-son-gual` |
| https://goeurogolf.com/golf-course/the-san-roque-club-old-course/ | spain | `/golf-course/the-san-roque-club-old-course` |
| https://goeurogolf.com/golf-course/the-san-roque-club-new-course/ | spain | `/golf-course/the-san-roque-club-new-course` |
| https://goeurogolf.com/golf-course/real-golf-de-pedrena/ | spain | `/golf-course/real-golf-de-pedrena` |
| https://goeurogolf.com/golf-course/real-golf-club-de-zarauz/ | spain | `/golf-course/real-golf-club-de-zarauz` |
| https://goeurogolf.com/golf-course/real-club-valderrama/ | spain | `/golf-course/real-club-valderrama` |
| https://goeurogolf.com/golf-course/real-club-de-golf-el-prat-yellow-course/ | spain | `/golf-course/real-club-de-golf-el-prat-yellow-course` |
| https://goeurogolf.com/golf-course/real-club-de-golf-el-prat-pink-course/ | spain | `/golf-course/real-club-de-golf-el-prat-pink-course` |
| https://goeurogolf.com/golf-course/real-aero-club-de-santiago/ | spain | `/golf-course/real-aero-club-de-santiago` |
| https://goeurogolf.com/golf-course/pula-golf-resort/ | spain | `/golf-course/pula-golf-resort` |
| https://goeurogolf.com/golf-course/la-reserva-club-sotogrande/ | spain | `/golf-course/la-reserva-club-sotogrande` |
| https://goeurogolf.com/golf-course/la-hacienda-links-golf-resort-links-course/ | spain | `/golf-course/la-hacienda-links-golf-resort-links-course` |
| https://goeurogolf.com/golf-course/finca-cortesin-golf-club/ | spain | `/golf-course/finca-cortesin-golf-club` |
| https://goeurogolf.com/golf-course/emporda-golf-forest-course/ | spain | `/golf-course/emporda-golf-forest-course` |
| https://goeurogolf.com/golf-course/leon-club-de-golf-el-cueto/ | spain | `/golf-course/leon-club-de-golf-el-cueto` |
| https://goeurogolf.com/golf-course/camiral-golf-wellness-stadium-course/ | spain | `/golf-course/camiral-golf-wellness-stadium-course` |
| https://goeurogolf.com/golf-course/west-cliffs-golf-links/ | portugal | `/golf-course/west-cliffs-golf-links` |
| https://goeurogolf.com/golf-course/troia-golf/ | portugal | `/golf-course/troia-golf` |
| https://goeurogolf.com/golf-course/terras-da-comporta-torre-course/ | portugal | `/golf-course/terras-da-comporta-torre-course` |
| https://goeurogolf.com/golf-course/terras-da-comporta-dunas-course/ | portugal | `/golf-course/terras-da-comporta-dunas-course` |
| https://goeurogolf.com/golf-course/san-lorenzo-golf-course/ | portugal | `/golf-course/san-lorenzo-golf-course` |
| https://goeurogolf.com/golf-course/royal-obidos-spa-golf-resort/ | portugal | `/golf-course/royal-obidos-spa-golf-resort` |
| https://goeurogolf.com/golf-course/quinta-do-lago-south-course/ | portugal | `/golf-course/quinta-do-lago-south-course` |
| https://goeurogolf.com/golf-course/quinta-do-lago-north-course/ | portugal | `/golf-course/quinta-do-lago-north-course` |
| https://goeurogolf.com/golf-course/quinta-do-lago-laranjal-course/ | portugal | `/golf-course/quinta-do-lago-laranjal-course` |
| https://goeurogolf.com/golf-course/quinta-da-marinha-golf-course/ | portugal | `/golf-course/quinta-da-marinha-golf-course` |
| https://goeurogolf.com/golf-course/praia-del-rey-golf-beach-resort/ | portugal | `/golf-course/praia-del-rey-golf-beach-resort` |
| https://goeurogolf.com/golf-course/pga-aroeira-no-2-challenge/ | portugal | `/golf-course/pga-aroeira-no-2-challenge` |
| https://goeurogolf.com/golf-course/pga-aroeira-no-1-pines-classic/ | portugal | `/golf-course/pga-aroeira-no-1-pines-classic` |
| https://goeurogolf.com/golf-course/penha-longa-resort-atlantico-course/ | portugal | `/golf-course/penha-longa-resort-atlantico-course` |
| https://goeurogolf.com/golf-course/palmares-ocean-living-golf/ | portugal | `/golf-course/palmares-ocean-living-golf` |
| https://goeurogolf.com/golf-course/oitavos-dunes-golf-course/ | portugal | `/golf-course/oitavos-dunes-golf-course` |
| https://goeurogolf.com/golf-course/monte-rei-golf-country-club-north-course/ | portugal | `/golf-course/monte-rei-golf-country-club-north-course` |
| https://goeurogolf.com/golf-course/estoril-golf-club/ | portugal | `/golf-course/estoril-golf-club` |
| https://goeurogolf.com/golf-course/espiche-golf/ | portugal | `/golf-course/espiche-golf` |
| https://goeurogolf.com/golf-course/dom-pedro-golf-the-old-course/ | portugal | `/golf-course/dom-pedro-golf-the-old-course` |
| https://goeurogolf.com/golf-course/dom-pedro-golf-pinhal-course/ | portugal | `/golf-course/dom-pedro-golf-pinhal-course` |
| https://goeurogolf.com/golf-course/dom-pedro-golf-millennium-course/ | portugal | `/golf-course/dom-pedro-golf-millennium-course` |
| https://goeurogolf.com/golf-course/boavista-golf-spa-resort/ | portugal | `/golf-course/boavista-golf-spa-resort` |
| https://goeurogolf.com/golf-course/tenby-golf-club/ | wales | `/golf-course/tenby-golf-club` |
| https://goeurogolf.com/golf-course/st-pierres-old-course/ | wales | `/golf-course/st-pierres-old-course` |
| https://goeurogolf.com/golf-course/southerndown-golf-club/ | wales | `/golf-course/southerndown-golf-club` |
| https://goeurogolf.com/golf-course/royal-st-davids-golf-club/ | wales | `/golf-course/royal-st-davids-golf-club` |
| https://goeurogolf.com/golf-course/royal-porthcawl-golf-club/ | wales | `/golf-course/royal-porthcawl-golf-club` |
| https://goeurogolf.com/golf-course/pyle-kenfig-golf-club/ | wales | `/golf-course/pyle-kenfig-golf-club` |
| https://goeurogolf.com/golf-course/north-wales-golf-club/ | wales | `/golf-course/north-wales-golf-club` |
| https://goeurogolf.com/golf-course/nefyn-golf-club/ | wales | `/golf-course/nefyn-golf-club` |
| https://goeurogolf.com/golf-course/conwy-golf-club/ | wales | `/golf-course/conwy-golf-club` |
| https://goeurogolf.com/golf-course/celtic-manors-twenty-ten-course/ | wales | `/golf-course/celtic-manors-twenty-ten-course` |
| https://goeurogolf.com/golf-course/aberdovey-golf-club/ | wales | `/golf-course/aberdovey-golf-club` |
| https://goeurogolf.com/golf-course/woodhall-spa-golf-club-hotchkin-course/ | england | `/golf-course/woodhall-spa-golf-club-hotchkin-course` |
| https://goeurogolf.com/golf-course/walton-heath-golf-club-old-course/ | england | `/golf-course/walton-heath-golf-club-old-course` |
| https://goeurogolf.com/golf-course/wallasey-golf-club/ | england | `/golf-course/wallasey-golf-club` |
| https://goeurogolf.com/golf-course/royal-st-georges-golf-club/ | england | `/golf-course/royal-st-georges-golf-club` |
| https://goeurogolf.com/golf-course/the-berkshire-golf-club-red-course/ | england | `/golf-course/the-berkshire-golf-club-red-course` |
| https://goeurogolf.com/golf-course/sunningdale-golf-club-old-course/ | england | `/golf-course/sunningdale-golf-club-old-course` |
| https://goeurogolf.com/golf-course/sunningdale-golf-club-new-course/ | england | `/golf-course/sunningdale-golf-club-new-course` |
| https://goeurogolf.com/golf-course/st-georges-hill-golf-club/ | england | `/golf-course/st-georges-hill-golf-club` |
| https://goeurogolf.com/golf-course/seaton-carew-golf-club/ | england | `/golf-course/seaton-carew-golf-club` |
| https://goeurogolf.com/golf-course/royal-lytham-st-annes-golf-club/ | england | `/golf-course/royal-lytham-st-annes-golf-club` |
| https://goeurogolf.com/golf-course/royal-liverpool-golf-club-hoylake/ | england | `/golf-course/royal-liverpool-golf-club-hoylake` |
| https://goeurogolf.com/golf-course/royal-cinque-ports-golf-club/ | england | `/golf-course/royal-cinque-ports-golf-club` |
| https://goeurogolf.com/golf-course/royal-birkdale-golf-club/ | england | `/golf-course/royal-birkdale-golf-club` |
| https://goeurogolf.com/golf-course/princes-golf-club/ | england | `/golf-course/princes-golf-club` |
| https://goeurogolf.com/golf-course/notts-golf-club-hollinwell/ | england | `/golf-course/notts-golf-club-hollinwell` |
| https://goeurogolf.com/golf-course/moortown-golf-club/ | england | `/golf-course/moortown-golf-club` |
| https://goeurogolf.com/golf-course/hillside-golf-club/ | england | `/golf-course/hillside-golf-club` |
| https://goeurogolf.com/golf-course/hankley-common-golf-club/ | england | `/golf-course/hankley-common-golf-club` |
| https://goeurogolf.com/golf-course/ganton-golf-club/ | england | `/golf-course/ganton-golf-club` |
| https://goeurogolf.com/golf-course/formby-golf-club/ | england | `/golf-course/formby-golf-club` |
| https://goeurogolf.com/golf-course/alwoodley-golf-club/ | england | `/golf-course/alwoodley-golf-club` |
| https://goeurogolf.com/golf-course/fortrose-rosemarkie-golf-club/ | scotland | `/golf-course/fortrose-rosemarkie-golf-club` |
| https://goeurogolf.com/golf-course/machrihanish-golf-club/ | scotland | `/golf-course/machrihanish-golf-club` |
| https://goeurogolf.com/golf-course/southerness-golf-club/ | scotland | `/golf-course/southerness-golf-club` |
| https://goeurogolf.com/golf-course/brora-golf-club/ | scotland | `/golf-course/brora-golf-club` |
| https://goeurogolf.com/golf-course/glen-golf-club-north-berwick/ | scotland | `/golf-course/glen-golf-club-north-berwick` |
| https://goeurogolf.com/golf-course/murcar-links-golf-club/ | scotland | `/golf-course/murcar-links-golf-club` |
| https://goeurogolf.com/golf-course/balcomie-links-crail-golfing-society-2/ | scotland | `/golf-course/balcomie-links-crail-golfing-society-2` |
| https://goeurogolf.com/golf-course/dunbar-golf-club/ | scotland | `/golf-course/dunbar-golf-club` |
| https://goeurogolf.com/golf-course/royal-aberdeen-golf-club-balgownie-course/ | scotland | `/golf-course/royal-aberdeen-golf-club-balgownie-course` |
| https://goeurogolf.com/golf-course/cruden-bay-golf-club/ | scotland | `/golf-course/cruden-bay-golf-club` |
| https://goeurogolf.com/golf-course/prestwick-golf-club/ | scotland | `/golf-course/prestwick-golf-club` |
| https://goeurogolf.com/golf-course/north-berwick-golf-club-west-links/ | scotland | `/golf-course/north-berwick-golf-club-west-links` |
| https://goeurogolf.com/golf-course/kingsbarns-golf-links/ | scotland | `/golf-course/kingsbarns-golf-links` |
| https://goeurogolf.com/golf-course/carnoustie-golf-links-championship-course/ | scotland | `/golf-course/carnoustie-golf-links-championship-course` |
| https://goeurogolf.com/golf-course/royal-dornoch-golf-club/ | scotland | `/golf-course/royal-dornoch-golf-club` |
| https://goeurogolf.com/golf-course/the-old-course-at-st-andrews/ | scotland | `/golf-course/the-old-course-at-st-andrews` |
| https://goeurogolf.com/golf-course/killeen-castle-golf-club/ | ireland | `/golf-course/killeen-castle-golf-club` |
| https://goeurogolf.com/golf-course/castlerock-golf-club/ | ireland | `/golf-course/castlerock-golf-club` |
| https://goeurogolf.com/golf-course/ardglass-golf-club/ | ireland | `/golf-course/ardglass-golf-club` |
| https://goeurogolf.com/golf-course/portstewart-golf-club/ | ireland | `/golf-course/portstewart-golf-club` |
| https://goeurogolf.com/golf-course/royal-county-down-golf-club/ | ireland | `/golf-course/royal-county-down-golf-club` |
| https://goeurogolf.com/golf-course/royal-portrush-golf-club/ | ireland | `/golf-course/royal-portrush-golf-club` |
| https://goeurogolf.com/golf-course/royal-belfast-golf-club/ | ireland | `/golf-course/royal-belfast-golf-club` |
| https://goeurogolf.com/golf-course/carton-house-golf-club/ | ireland | `/golf-course/carton-house-golf-club` |
| https://goeurogolf.com/golf-course/county-louth-golf-club-baltray/ | ireland | `/golf-course/county-louth-golf-club-baltray` |
| https://goeurogolf.com/golf-course/druids-glen-golf-club/ | ireland | `/golf-course/druids-glen-golf-club` |
| https://goeurogolf.com/golf-course/portmarnock-golf-club/ | ireland | `/golf-course/portmarnock-golf-club` |
| https://goeurogolf.com/golf-course/portmarnock-resort-and-jameson-golf-links/ | ireland | `/golf-course/portmarnock-resort-and-jameson-golf-links` |
| https://goeurogolf.com/golf-course/royal-dublin-golf-club/ | ireland | `/golf-course/royal-dublin-golf-club` |
| https://goeurogolf.com/golf-course/the-european-golf-club/ | ireland | `/golf-course/the-european-golf-club` |
| https://goeurogolf.com/golf-course/the-island-golf-club/ | ireland | `/golf-course/the-island-golf-club` |
| https://goeurogolf.com/golf-course/the-k-club-golf-course/ | ireland | `/golf-course/the-k-club-golf-course` |
| https://goeurogolf.com/golf-course/mount-juliet-golf-club/ | ireland | `/golf-course/mount-juliet-golf-club` |
| https://goeurogolf.com/golf-course/castlemartyr-golf-club/ | ireland | `/golf-course/castlemartyr-golf-club` |
| https://goeurogolf.com/golf-course/ballybunion-cashen-course/ | ireland | `/golf-course/ballybunion-cashen-course` |
| https://goeurogolf.com/golf-course/adare-manor-golf-club/ | ireland | `/golf-course/adare-manor-golf-club` |
| https://goeurogolf.com/golf-course/cork-golf-club/ | ireland | `/golf-course/cork-golf-club` |
| https://goeurogolf.com/golf-course/dingle-golf-links-ceaan-sibeal/ | ireland | `/golf-course/dingle-golf-links-ceaan-sibeal` |
| https://goeurogolf.com/golf-course/dooks-golf-links/ | ireland | `/golf-course/dooks-golf-links` |
| https://goeurogolf.com/golf-course/ring-of-kerry-golf-club/ | ireland | `/golf-course/ring-of-kerry-golf-club` |
| https://goeurogolf.com/golf-course/lahinch-golf-club/ | ireland | `/golf-course/lahinch-golf-club` |
| https://goeurogolf.com/golf-course/old-head-of-kinsale-golf-club/ | ireland | `/golf-course/old-head-of-kinsale-golf-club` |
| https://goeurogolf.com/golf-course/tralee-golf-club/ | ireland | `/golf-course/tralee-golf-club` |
| https://goeurogolf.com/golf-course/trump-international-doonbeg/ | ireland | `/golf-course/trump-international-doonbeg` |
| https://goeurogolf.com/golf-course/waterville-golf-club/ | ireland | `/golf-course/waterville-golf-club` |
| https://goeurogolf.com/golf-course/killarney-golf-and-fishing-club/ | ireland | `/golf-course/killarney-golf-and-fishing-club` |
| https://goeurogolf.com/golf-course/ballybunion-old-course/ | ireland | `/golf-course/ballybunion-old-course` |
| https://goeurogolf.com/golf-course/ballyliffin-golf-club/ | ireland | `/golf-course/ballyliffin-golf-club` |
| https://goeurogolf.com/golf-course/carne-golf-links/ | ireland | `/golf-course/carne-golf-links` |
| https://goeurogolf.com/golf-course/connemara-golf-club/ | ireland | `/golf-course/connemara-golf-club` |
| https://goeurogolf.com/golf-course/county-sligo-golf-club/ | ireland | `/golf-course/county-sligo-golf-club` |
| https://goeurogolf.com/golf-course/donegal-golf-club/ | ireland | `/golf-course/donegal-golf-club` |
| https://goeurogolf.com/golf-course/enniscrone-golf-club/ | ireland | `/golf-course/enniscrone-golf-club` |
| https://goeurogolf.com/golf-course/galway-bay-golf-resort/ | ireland | `/golf-course/galway-bay-golf-resort` |
| https://goeurogolf.com/golf-course/narin-and-portnoo-golf-club/ | ireland | `/golf-course/narin-and-portnoo-golf-club` |
| https://goeurogolf.com/golf-course/portsalon-golf-club/ | ireland | `/golf-course/portsalon-golf-club` |
| https://goeurogolf.com/golf-course/rosapenna-golf-resort/ | ireland | `/golf-course/rosapenna-golf-resort` |
| https://goeurogolf.com/golf-course/strandhill-golf-club/ | ireland | `/golf-course/strandhill-golf-club` |

## Notes on the copy

- Spain country page: the "Explore the magic of Spanish golf" paragraph on the source has the Scotland paragraph pasted on after its last full stop; that pasted part is left out.
- Ireland country page: the source's "Explore the magic of Ireland golfing" paragraph is about Scotland. Copied as it is (listed in CONTENT_TO_CONFIRM.md).
- Course countries: 21 courses have no country tag on the source; their country is taken from the country course hub that lists them or from their own text.
- Package photos: the photo each listing card shows; day photos from the itinerary.
- Golf course pages: the four fact boxes and the five tabs are copied as shown; the photos in the Facilities/Dining/Events tabs are the same stock photos on many source pages.
