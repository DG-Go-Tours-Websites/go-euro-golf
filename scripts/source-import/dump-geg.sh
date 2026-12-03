#!/usr/bin/env bash
# Dump goeurogolf.com (WordPress REST API + rendered HTML) into storage/source-dump (git-ignored) for extract-geg.mjs.
# Usage (project root, Git Bash):  bash scripts/source-import/dump-geg.sh
# Then:  node scripts/source-import/extract-geg.mjs storage/source-dump   (writes database/seeders/data/source/*.json)
#        php artisan source:import --refresh                              (overwrites the imported rows!)
set -euo pipefail
D=storage/source-dump
mkdir -p "$D/html/page" "$D/html/package" "$D/html/course"
UA="Mozilla/5.0"
api() { curl -sL --max-time 300 -A "$UA" "https://goeurogolf.com/wp-json/wp/v2/$1"; }

# REST: packages, pages, posts and the taxonomies (full content); golf courses without content (it is empty there and huge)
for t in packages pages posts experience-tier package_type location-of-golf-course categories; do
  api "$t?per_page=100&page=1" > "$D/$t-1.json"
done
for p in 1 2; do
  api "golf-course?per_page=100&page=$p&_fields=id,slug,link,title,modified,featured_media,location-of-golf-course" > "$D/golf-course-$p.json"
done

# rendered HTML of every page, package and course in the sitemaps (drafts: -old, -test, templates are skipped)
sm() { curl -sL -A "$UA" "https://goeurogolf.com/$1" | grep -oE "<loc>[^<]+" | sed 's/<loc>//'; }
dl() { f="$2/$(echo "$1" | sed -E 's#https://goeurogolf.com/##; s#^golf-course/##; s#^packages/##; s#/$##; s#/#_#g').html"; [ "$f" = "$2/.html" ] && f="$2/home.html"; curl -sL --max-time 60 -A "$UA" "$1" -o "$f"; }
export -f dl; export UA
sm wp-sitemap-posts-page-1.xml | grep -vE "old|test|template|hello" | xargs -P 6 -I{} bash -c 'dl "{}" '"$D"'/html/page'
sm wp-sitemap-posts-packages-1.xml | xargs -P 6 -I{} bash -c 'dl "{}" '"$D"'/html/package'
sm wp-sitemap-posts-golf-course-1.xml | xargs -P 6 -I{} bash -c 'dl "{}" '"$D"'/html/course'
echo "Dumped to $D"
