// Extract the goeurogolf.com packages and golf courses into structured JSON for `php artisan source:import`.
//
// Input: a dump folder made by scripts/source-import/dump-geg.sh (WordPress REST JSON + rendered HTML of every
// package, golf course and listing page). Output: database/seeders/data/source/{packages,courses}.json.
// Usage: node scripts/source-import/extract-geg.mjs storage/source-dump
//
// Text is copied as written (only HTML entities, whitespace and empty tags are normalised). Nothing is invented.
import * as cheerio from 'cheerio';
import { readFileSync, writeFileSync, readdirSync, existsSync } from 'node:fs';
import { join } from 'node:path';

const dump = process.argv[2] || 'storage/source-dump';
const out = 'database/seeders/data/source/';
const json = (f) => JSON.parse(readFileSync(join(dump, f), 'utf8'));
const many = (base) => [1, 2, 3].map((n) => `${base}-${n}.json`).filter((f) => existsSync(join(dump, f))).flatMap(json);
const html = (dir, slug) => { const f = join(dump, 'html', dir, `${slug}.html`); return existsSync(f) ? readFileSync(f, 'utf8') : null; };

const squash = (s) => (s || '').replace(/[​ ]/g, ' ').replace(/\s+/g, ' ').trim();
const decode = (s) => cheerio.load(`<i>${s}</i>`)('i').text();
// "…-1024x576.jpg" -> original upload; Elementor thumbs stay as they are
const full = (src) => (src || '').replace(/-\d+x\d+(\.(jpe?g|png|webp|gif))$/i, '$1');
const imgSrc = ($, el) => full($(el).attr('data-lazy-src') || $(el).attr('data-src') || $(el).attr('src') || '');
const isUpload = (u) => /goeurogolf\.com\/wp-content\/uploads\//.test(u);

/** Rich text with a small allow-list: p, br, ul/ol/li, strong/b, em/i, h2-h4, a (href only). */
function richText($, el) {
  const c = $(el).clone();
  c.find('script,style,noscript,svg,img,figure,button,form,iframe').remove();
  c.find('*').each((_, n) => {
    const tag = n.tagName?.toLowerCase();
    const keep = ['p', 'br', 'ul', 'ol', 'li', 'strong', 'b', 'em', 'i', 'h2', 'h3', 'h4', 'a'];
    if (!keep.includes(tag)) { $(n).replaceWith($(n).contents()); return; }
    const href = tag === 'a' ? $(n).attr('href') : null;
    for (const a of Object.keys(n.attribs || {})) $(n).removeAttr(a);
    if (href) $(n).attr('href', href);
  });
  let h = (c.html() || '').replace(/&nbsp;/g, ' ').replace(/[​]/g, '').replace(/\s+/g, ' ')
    .replace(/<(p|li|strong|em|b|i|h[2-4])>\s*<\/\1>/g, '').replace(/>\s+</g, '><').trim();
  // bare text (no block tags) becomes one paragraph
  if (h && !/^<(p|ul|ol|h[2-4])/.test(h)) h = `<p>${h}</p>`;
  return h;
}

/** Lines of a text widget: one per <p>/<li>/<br>, or the plain text. */
function lines($, el) {
  const c = $(el).clone();
  c.find('br').replaceWith('\n');
  c.find('p,li,div,h1,h2,h3,h4,h5,h6').each((_, n) => { $(n).prepend('\n'); $(n).append('\n'); });
  return c.text().split('\n').map(squash).filter(Boolean);
}

const widgets = ($) => $('[data-widget_type]').toArray().map((el) => ({ el, type: $(el).attr('data-widget_type'), text: squash($(el).text()) }));

// ------------------------------------------------------------ taxonomy + media
const terms = (base) => Object.fromEntries(many(base).map((t) => [t.id, { slug: t.slug, name: decode(t.name) }]));
const countries = terms('package_type');
const tiers = terms('experience-tier');
const locations = terms('location-of-golf-course');
const restPackages = many('packages');
const restCourses = many('golf-course');

async function mediaUrls(ids) {
  const cacheFile = join(dump, 'media-urls.json');
  const cache = existsSync(cacheFile) ? JSON.parse(readFileSync(cacheFile, 'utf8')) : {};
  const todo = [...new Set(ids.filter((i) => i && !(i in cache)))];
  for (let i = 0; i < todo.length; i += 50) {
    const chunk = todo.slice(i, i + 50);
    const res = await fetch(`https://goeurogolf.com/wp-json/wp/v2/media?per_page=50&include=${chunk.join(',')}&_fields=id,source_url,alt_text`, { headers: { 'User-Agent': 'Mozilla/5.0' } });
    for (const m of await res.json()) cache[m.id] = { url: m.source_url, alt: m.alt_text || '' };
    for (const id of chunk) if (!(id in cache)) cache[id] = null;
  }
  writeFileSync(cacheFile, JSON.stringify(cache, null, 1));
  return cache;
}

// ------------------------------------------------------------ package cards (listing pages, course pages, carousels)
const cards = {};
function readCards(src) {
  const $ = cheerio.load(src);
  $('.e-loop-item').each((_, item) => {
    const link = $(item).find('a[href*="/packages/"]').attr('href');
    const slug = link && link.match(/\/packages\/([^/?#]+)/)?.[1];
    if (!slug) return;
    const heads = $(item).find('.elementor-heading-title').toArray().map((h) => squash($(h).text()));
    const card = { country: heads[0] || null, tier: heads.find((h) => /golf tour$/i.test(h)) || null };
    const meta = squash($(item).find('.elementor-icon-list-items').first().text());
    card.duration = meta.replace(/\d+\s*customer reviews?/i, '').trim() || null;
    card.reviews = +(squash($(item).text()).match(/(\d[\d,]*)\s*customer reviews?/i)?.[1] || '').replace(/,/g, '') || null;
    const prices = heads.filter((h) => /€|\$/.test(h));
    const num = (s) => +(s.match(/[\d.,]+/)?.[0] || '').replace(/,/g, '').replace(/\.00$/, '') || null;
    const was = prices.find((p) => /^from/i.test(p));
    const now = prices.find((p) => !/^from/i.test(p));
    card.price = now ? num(now) : (was ? num(was) : null);
    card.price_was = now && was ? num(was) : null;
    card.price_label = now && /per person/i.test(now) ? 'per person' : null;
    card.currency = prices.some((p) => p.includes('$')) && !prices.some((p) => p.includes('€')) ? 'USD' : 'EUR';
    const gc = $(item).find('.elementor-widget-text-editor').filter((i, w) => /Golf Courses:/i.test($(w).prev().text())).first();
    card.courses = gc.length ? lines($, gc) : [];
    card.image = $(item).find('[data-dce-background-image-url]').first().attr('data-dce-background-image-url') || null;
    // the same package shows up in several places (header mini cards in $, listing cards in €): keep the fullest card
    const score = (c) => (c.price ? 4 : 0) + (c.currency === 'EUR' ? 2 : 0) + (c.courses.length ? 1 : 0) + (c.tier ? 1 : 0) + (c.image ? 1 : 0);
    if (!cards[slug] || score(card) > score(cards[slug])) cards[slug] = card;
  });
}
for (const dir of ['page', 'course', 'package']) {
  const p = join(dump, 'html', dir);
  if (existsSync(p)) for (const f of readdirSync(p)) readCards(readFileSync(join(p, f), 'utf8'));
}

// ------------------------------------------------------------ packages
const media = await mediaUrls([...restPackages, ...restCourses].map((p) => p.featured_media));
const packages = [];
for (const r of restPackages) {
  const src = html('package', r.slug);
  if (!src) { console.warn('no html for package', r.slug); continue; }
  const $ = cheerio.load(src);
  $('script,style,noscript').remove();
  const w = widgets($);
  const title = decode(r.title.rendered).trim();
  const ti = w.findIndex((x) => x.type === 'heading.default' && x.text === squash(title));
  const subtitle = ti >= 0 && w[ti + 1]?.type === 'text-editor.default' ? w[ti + 1].text : null;
  const iconBoxes = w.filter((x) => x.type === 'icon-box.default').map((x) => x.text);
  const durationBox = iconBoxes.find((t) => /^Tour Duration/i.test(t));
  const rating = w.filter((x) => x.type === 'text-editor.default' && /^\d\.\d$/.test(x.text)).map((x) => x.text)[0] || null;
  const coursesW = w.find((x) => x.type === 'text-editor.default' && /Golf Courses:/i.test($(x.el).prev().text()) && !$(x.el).closest('.e-loop-item').length);

  // itinerary: ACF repeater rows "Day n" / body / image
  const days = [];
  const rep = $('[data-widget_type^="dce-acf-repeater"]').first();
  rep.find('[data-widget_type="dyncontel-acf.default"]').each((_, el) => {
    const t = squash($(el).text());
    const img = $(el).find('img').first();
    if (/^Day\s*\d+$/i.test(t)) days.push({ n: days.length + 1, title: t, body: '', images: [] });
    else if (img.length && days.length) { const u = imgSrc($, img); isUpload(u) && days.at(-1).images.push(u); }
    else if (t && days.length) days.at(-1).body = richText($, el);
  });

  // tabs: What's Included / Accommodation / Transport / Map (in that order after the itinerary)
  const tabs = {};
  const tabTitles = $('[data-widget_type="nested-tabs.default"]').first().find('.e-n-tab-title').toArray().map((t) => squash($(t).text()));
  const panes = $('[data-widget_type="nested-tabs.default"]').first().find('.e-n-tabs-content > .e-con, .e-n-tabs-content > div').toArray();
  tabTitles.forEach((name, i) => {
    const pane = panes[i];
    if (!pane || /itinerary/i.test(name)) return;
    const texts = $(pane).find('.elementor-widget-text-editor').toArray();
    tabs[name] = {
      lines: texts.flatMap((t) => lines($, t)),
      html: texts.map((t) => richText($, t)).join(''),
      images: $(pane).find('img').toArray().map((im) => imgSrc($, im)).filter(isUpload),
    };
  });
  const pick = (re) => Object.entries(tabs).find(([k]) => re.test(k))?.[1] || { lines: [], html: '', images: [] };

  // longer description: the intro paragraphs of the post body (older packages), else the subtitle
  const body = cheerio.load(r.content.rendered);
  const intro = [];
  body('.elementor-widget-text-editor').each((_, el) => {
    const t = squash(body(el).text());
    if (/^Day\s*1\b/i.test(t) || intro.length > 12) return false;
    // the closing call-to-action blocks of the page template are not part of the description
    if (/speak to one of our previous customers|Ready to start planning your dream golf vacation/i.test(t)) return false;
    if (t.length > 120 && !/Complete the survey|Ready to conquer Europe/i.test(t)) intro.push(richText(body, el));
  });

  const country = (r.package_type || []).map((id) => countries[id]?.slug).find((s) => s && s !== 'golf-tour') || null;
  const card = cards[r.slug] || {};
  const cover = media[r.featured_media]?.url || null;
  packages.push({
    source_id: r.id, slug: r.slug, url: r.link, title, subtitle,
    country, tier: (r['experience-tier'] || []).map((id) => tiers[id]?.slug)[0] || null,
    duration: durationBox ? durationBox.replace(/^Tour Duration:\s*/i, '').trim() : card.duration || null,
    rating, reviews: card.reviews || +(squash($('body').text()).match(/(\d+)\s*customer reviews/i)?.[1] || 0) || null,
    courses: coursesW ? lines($, coursesW.el) : card.courses || [],
    price: card.price ?? null, price_was: card.price_was ?? null, price_label: card.price_label ?? null, currency: card.currency || 'EUR',
    card_tier: card.tier || null,
    description: intro.join('') || (subtitle ? `<p>${subtitle}</p>` : ''),
    itinerary: days,
    includes: pick(/included/i).lines,
    accommodation: pick(/accommodation/i).html,
    transport: pick(/transport/i).html,
    map: pick(/map/i).images[0] || null,
    // the listing-card photo is the one goeurogolf.com shows for the package; else the post's featured image
    cover: (card.image && isUpload(card.image) ? card.image : null) || (cover && isUpload(cover) ? cover : (days[0]?.images[0] || null)),
    modified: r.modified,
  });
}

// ------------------------------------------------------------ golf courses
// country of a course without a country term: the country course hub (list-golf-courses-{country}) that links it
const hubCountry = {};
for (const c of ['ireland', 'scotland', 'england', 'wales', 'portugal', 'spain']) {
  for (const f of [`list-golf-courses-${c}`, `${c}-golf-courses`]) {
    const src = html('page', f);
    if (src) for (const m of src.matchAll(/golf-course\/([a-z0-9-]+)\//g)) hubCountry[m[1]] ??= c;
  }
}
const packageCountry = Object.fromEntries(packages.map((p) => [p.slug, p.country]));
// last resort: the country the course's own description names most often
const textCountry = (tabs) => {
  const t = tabs.map((x) => x.html).join(' ');
  const n = { scotland: /Scotland|Scottish/g, ireland: /Ireland|Irish/g, england: /England|English/g, wales: /Wales|Welsh/g, portugal: /Portugal|Portuguese/g, spain: /Spain|Spanish/g };
  const [best, hits] = Object.entries(n).map(([c, re]) => [c, (t.match(re) || []).length]).sort((a, b) => b[1] - a[1])[0];
  return hits ? best : null;
};
const courses = [];
for (const r of restCourses) {
  const src = html('course', r.slug);
  if (!src) { console.warn('no html for course', r.slug); continue; }
  const $ = cheerio.load(src);
  $('script,style,noscript').remove();
  const facts = $('[data-widget_type="icon-box.default"]').toArray().map((el) => ({
    label: squash($(el).find('.elementor-icon-box-title').text()).replace(/:$/, ''),
    value: lines($, $(el).find('.elementor-icon-box-description')).join('\n'),
  })).filter((f) => f.label && f.value);

  const tabsW = $('[data-widget_type="nested-tabs.default"]').first();
  const titles = tabsW.find('.e-n-tab-title').toArray().map((t) => squash($(t).text()));
  const panes = tabsW.find('.e-n-tabs-content > .e-con, .e-n-tabs-content > div').toArray();
  const tabs = titles.map((title, i) => {
    const pane = panes[i];
    if (!pane) return null;
    const texts = $(pane).find('.elementor-widget-text-editor').toArray();
    return {
      title,
      html: texts.map((t) => richText($, t)).join(''),
      images: [...new Set($(pane).find('img').toArray().map((im) => imgSrc($, im)).filter(isUpload))],
    };
  }).filter((t) => t && (t.html || t.images.length));

  const pk = [...new Set($('.e-loop-item a[href*="/packages/"]').toArray().map((a) => $(a).attr('href').match(/\/packages\/([^/?#]+)/)?.[1]).filter(Boolean))];
  const locs = (r['location-of-golf-course'] || []).map((id) => locations[id]).filter(Boolean);
  const cover = media[r.featured_media]?.url || null;
  courses.push({
    source_id: r.id, slug: r.slug, url: r.link, name: decode(r.title.rendered).trim(),
    country: locs.map((l) => l.slug.match(/^(scotland|ireland|england|wale|portugal|spain)-loc/)?.[1]).find(Boolean)?.replace(/^wale$/, 'wales')
      || hubCountry[r.slug] || pk.map((s) => packageCountry[s]).find(Boolean) || textCountry(tabs) || null,
    regions: locs.filter((l) => !/-loc-golf-course$/.test(l.slug)).map((l) => l.name),
    facts, tabs, packages: pk, cover: cover && isUpload(cover) ? cover : null, modified: r.modified,
  });
}

// ------------------------------------------------------------ content pages
// Inner pages: hero (H1 + intro) then the page's own content, up to the shared blocks every page repeats
// ("Why choose us" / "The Go Euro Golf Experience", "How it works", "Contact Us Today"), which our views render once.
const PAGES = ['about-us', 'how-to-book', 'why-book-with-us', 'careers', 'becoming-a-supplier', 'press', 'price-guarantee',
  'partners-who-we-work-with', 'guest-reviews-ratings', 'contact-us', 'terms-and-conditions', 'privacy-policy', 'blogs', 'thank-you'];
const SHARED = /^(Why choose us|The Go Euro Golf Experience|How it works|Contact Us Today|Excellent\s*•)/i;
const restPages = Object.fromEntries(many('pages').map((p) => [p.slug, p]));
const pages = [];
for (const slug of PAGES) {
  const src = html('page', slug);
  const rest = restPages[slug];
  if (!src || !rest) { console.warn('no page', slug); continue; }
  const $ = cheerio.load(src);
  $('script,style,noscript,svg').remove();
  $('[data-elementor-type="header"],[data-elementor-type="footer"],[data-elementor-type="popup"],header,footer').remove();
  const w = widgets($).filter((x) => !$(x.el).parents('[data-widget_type]').length);
  const h1 = $('h1').first();
  const hi = w.findIndex((x) => x.el === h1.closest('[data-widget_type]')[0]);
  const intro = hi >= 0 && w[hi + 1]?.type === 'text-editor.default' ? w[hi + 1].text : null;
  // the body starts after the survey hero (and the "Save 20-30%" ticker) and stops at the shared blocks
  let start = w.findIndex((x, i) => i > hi && x.type === 'html.default' && /Save 20|Premium Service/.test(x.text));
  if (start < 0) start = w.findIndex((x, i) => i > hi && x.type === 'icon-list.default' && /Private & Secure/.test(x.text));
  const body = [];
  const images = [];
  for (const x of w.slice(Math.max(start, hi) + 1)) {
    if (x.type === 'heading.default' && SHARED.test(x.text)) break;
    if (x.type === 'heading.default' && x.text) body.push(x.text.length > 100 ? `<p>${cheerio.load('<i></i>')('i').text(x.text).html()}</p>` : `<h2>${cheerio.load('<i></i>')('i').text(x.text).html()}</h2>`);
    else if (x.type === 'text-editor.default') body.push(richText($, x.el));
    else if (x.type === 'image.default') { const u = imgSrc($, $(x.el).find('img')); if (isUpload(u) && !/Arrow-\d/.test(u)) { images.push(u); body.push(`<img src="${u}" alt="">`); } }
    else if (/accordion|toggle/.test(x.type)) $(x.el).find('.eael-accordion-list, .elementor-toggle-item, .elementor-accordion-item').each((_, it) => {
      body.push(`<h3>${squash($(it).find('.eael-accordion-tab-title, .elementor-tab-title').first().text())}</h3>${richText($, $(it).find('.eael-accordion-content, .elementor-tab-content').first())}`);
    });
  }
  let bodyHtml = body.join('').replace(/(<h2>[^<]*<\/h2>)+$/, '');
  // legal pages are plain WordPress content (no Elementor widgets)
  if (bodyHtml.length < 200 && rest.content.rendered.length > 500) {
    const r$ = cheerio.load(rest.content.rendered);
    bodyHtml = richText(r$, r$('body'));
  }
  const hero = $('[data-dce-background-image-url]').first().attr('data-dce-background-image-url') || null;
  pages.push({ slug, url: rest.link, title: decode(rest.title.rendered).trim(), h1: squash(h1.text()) || null, intro, hero, body: bodyHtml, images, modified: rest.modified });
}

// ------------------------------------------------------------ hub pages (country pages, golf course hubs, overviews)
// Same template everywhere: hero (eyebrow, H1, intro, photo) + survey + course-name ticker, then titled blocks.
// Headings are read by their position relative to known markers, so the copy is taken exactly as shown.
const HUBS = ['ireland', 'scotland', 'england', 'wales', 'portugal', 'spain', 'italy', 'south-africa', 'destinations', 'golf-courses',
  ...['ireland', 'scotland', 'england', 'wales', 'portugal', 'spain'].map((c) => `${c}-golf-courses`)];
const hubs = {};
for (const slug of HUBS) {
  const src = html('page', slug);
  if (!src) { console.warn('no hub', slug); continue; }
  const $ = cheerio.load(src);
  $('script,style,noscript,svg').remove();
  $('[data-elementor-type="header"],[data-elementor-type="footer"],[data-elementor-type="popup"],header,footer').remove();
  const w = widgets($).filter((x) => !$(x.el).parents('[data-widget_type]').filter((i, p) => /loop-|nested-carousel|template/.test($(p).attr('data-widget_type'))).length);
  const text = (x) => x ? lines($, x.el).join(' ') : null;
  const at = (re, type = 'heading.default', from = 0) => w.findIndex((x, i) => i >= from && x.type === type && re.test(x.text));
  const h1i = w.findIndex((x) => $(x.el).find('h1').length);
  const next = (i, type) => { for (let j = i + 1; j < Math.min(i + 4, w.length); j++) if (w[j].type === type) return w[j]; return null; };
  const bgNear = (i) => i < 0 ? null : ($(w[i].el).closest('.e-con.e-parent').find('[data-dce-background-image-url]').first().attr('data-dce-background-image-url')
    || $(w[i].el).closest('.e-con.e-parent').attr('data-dce-background-image-url') || null);
  const imgNear = (i) => { if (i < 0) return null; const im = $(w[i].el).closest('.e-con.e-parent').find('img').toArray().map((e) => imgSrc($, e)).find(isUpload); return im || bgNear(i); };
  const tick = w.find((x, i) => i > h1i && x.type === 'text-editor.default' && lines($, x.el).length > 6);
  const whyI = w.findIndex((x, i) => i > h1i && x.type === 'heading.default' && /^(Why choose us|[A-Z' ]+ FINEST)$/i.test(x.text) && !/^Why choose us$/i.test(w[i + 1]?.text === 'The Go Euro Golf Experience' ? 'Why choose us' : '-'));
  const why = whyI >= 0 && !/Go Euro Golf Experience/.test(w[whyI + 1]?.text || '') ? {
    eyebrow: w[whyI].text, title: lines($, w[whyI + 1].el).join(' '),
    text: text(next(whyI + 1, 'text-editor.default')),
    points: (() => { const p = w.slice(whyI + 2, whyI + 6).find((x) => x.type === 'text-editor.default' && lines($, x.el).length >= 4); return p ? lines($, p.el) : []; })(),
    image: imgNear(whyI),
  } : null;
  const pk = at(/^Play the extraordinary\.$/i);
  const cs = at(/^Play somewhere extraordinary\.$/i);
  // tiles (destinations / golf-courses overviews): heading linking to a page + optional caption around it
  const tiles = [];
  w.forEach((x, i) => {
    const href = $(x.el).find('a[href]').attr('href') || '';
    const m = href.match(/goeurogolf\.com\/([a-z-]+)\/$/);
    if (x.type === 'heading.default' && m && !/^(Discover the course|Explore)$/.test(x.text)) {
      const prev = w[i - 1]?.type === 'heading.default' && !$(w[i - 1].el).find('a').length ? w[i - 1].text : null;
      tiles.push({ slug: m[1], title: x.text, eyebrow: prev, text: w[i + 1]?.type === 'text-editor.default' ? w[i + 1].text : null, image: $(x.el).closest('[data-dce-background-image-url]').attr('data-dce-background-image-url') || bgNear(i) });
    }
  });
  hubs[slug] = {
    url: `https://goeurogolf.com/${slug}/`,
    hero: $('[data-dce-background-image-url]').first().attr('data-dce-background-image-url') || null,
    eyebrow: h1i > 0 && w[h1i - 1].type === 'heading.default' ? w[h1i - 1].text : null,
    h1: h1i >= 0 ? lines($, w[h1i].el).join(' ') : null,
    intro: h1i >= 0 && w[h1i + 1]?.type === 'text-editor.default' ? w[h1i + 1].text : null,
    ticker: tick ? lines($, tick.el) : [],
    packages: pk >= 0 ? { eyebrow: w[pk].text, title: w[pk + 1]?.text } : null,
    why,
    courses: cs >= 0 ? { eyebrow: w[cs].text, title: w[cs + 1]?.text, text: text(next(cs + 1, 'text-editor.default')) } : null,
    tiles,
  };
}

writeFileSync(out + 'hubs.json', JSON.stringify(hubs, null, 1));
writeFileSync(out + 'pages.json', JSON.stringify(pages, null, 1));
writeFileSync(out + 'packages.json', JSON.stringify(packages, null, 1));
writeFileSync(out + 'courses.json', JSON.stringify(courses, null, 1));
console.log(`${packages.length} packages, ${courses.length} courses, ${Object.keys(cards).length} cards`);
