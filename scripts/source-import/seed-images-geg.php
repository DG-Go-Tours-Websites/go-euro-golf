<?php
// Download the goeurogolf.com design photos used by the home page and the shared sections into
// database/seed-images/{stem}.jpg (converted to JPEG, q90) and write credits.json (owner's own images).
// Usage: php scripts/source-import/seed-images-geg.php
// geg-hero.jpg and geg-reviews.jpg are frames of the two background videos (public/videos/hero.mp4, banner.mp4).

$base = 'https://goeurogolf.com/wp-content/uploads/';
$list = [
    'geg-why' => '2026/09/Discover-Unforgettable-Golf-Adventures-Across-Europe.webp',
    'geg-travel-band' => '2025/05/Untitled-design-3.jpg',
    'geg-guide' => '2024/01/golf-club-ball-grass-golf-concept-1.png',
    'geg-country-ireland' => '2026/02/ireland-6abb96669f654.webp',
    'geg-country-scotland' => '2026/02/scotland-6abb966776a1c.webp',
    'geg-country-england' => '2026/02/england-6abb966679bd6.webp',
    'geg-country-wales' => '2026/02/wales-6abb9668458a1.webp',
    'geg-country-portugal' => '2026/02/portugal-6abb966753d26.webp',
    'geg-country-spain' => '2026/02/spain-6abb966828fa8.webp',
    'geg-moment-ireland' => '2026/09/wild-atlantic-links-6abba5cf338f2.webp',
    'geg-moment-scotland' => '2026/09/highland-golf-and-heritage-6abba5ce74093.webp',
    'geg-moment-england' => '2026/09/timeless-championship-courses-6abba5cf282d9.webp',
    'geg-moment-wales' => '2026/09/coastal-fairways-and-castles-6abba5cdd0ae1.webp',
    'geg-moment-portugal' => '2026/09/algarve-golf-escapes-6abba5cdbcba8.webp',
    'geg-moment-spain' => '2026/09/mediterraenan-golf-retreats-6abba5ce7d0b0.webp',
    'geg-collection-old-course' => '2026/09/st-andrews-scotland-the-old-course-6abb8a822c493.webp',
    'geg-collection-royal-county-down' => '2026/09/newcastle-northern-ireland-royal-county-down-6abb8a815cfa9.webp',
    'geg-collection-lahinch' => '2026/09/county-clare-ireland-lahinch-old-6abb8a808574b.webp',
    'geg-collection-glen' => '2025/03/theglen3.jpg',
    'geg-collection-dunbar' => '2025/03/10th-Hole-Sheiling.jpg',
    'geg-collection-cruden-bay' => '2025/03/cruden-bay-gallery-16-1.jpg',
    'geg-page-hero' => '2026/02/bg-home.jpg',
    'geg-country-hero' => '2026/02/gallery1.jpg',
    'geg-country-why' => '2025/12/day-7-2.webp',
    'geg-courses-hero' => '2024/12/Rectangle-3067.png',
    'geg-courses-why' => '2025/03/Untitled-design-15.jpg',
    'geg-about' => '2026/09/GEG-About-Us.webp',
    'geg-about-2' => '2025/04/estoril_golf_course_portugal5.webp',
    'geg-contact' => '2026/09/GEG-Contact-Us-1st-section.webp',
    'geg-why-contact' => '2025/05/Untitled-design-26.jpg',
    'geg-supplier-1' => '2024/03/medium-shot-woman-posing-with-question-marks_23-2150408193.jpg',
    'geg-supplier-2' => '2024/03/delivery-men-loading-carboard-boxes-van-while-getting-ready-shipment_637285-2289.jpg',
    'geg-supplier-3' => '2024/03/serious-man-thinking_1149-1328.jpg',
    'geg-supplier-4' => '2024/03/young-woman-walks-down-street-listens-music_641386-467.jpg',
    'geg-careers-1' => '2024/12/Frame-1000008510.png',
    'geg-careers-2' => '2026/09/GEG-Careers-1024x576.webp',
    'geg-dest-ireland' => '2025/11/1.jpg',
    'geg-dest-scotland' => '2024/03/Dundonald-2nd-8416-web-min.jpg',
    'geg-dest-portugal' => '2025/12/day-3-2.webp',
    'geg-dest-england' => '2025/04/ChatGPT-Image-Apr-28-2025-06_31_39-PM.png',
    'geg-dest-wales' => '2025/04/ChatGPT-Image-Apr-28-2025-05_52_23-PM.png',
    'geg-dest-spain' => '2025/12/day-9.webp',
    // Destination mega menu (header): side panel, one photo per country group, one thumbnail per country
    // (Portugal uses geg-about-2, the same Estoril photo)
    'geg-menu-hero' => '2025/12/day-8-1.webp',
    'geg-menu-north' => '2024/03/1.jpg',
    'geg-menu-britain' => '2025/04/Apr-28-2025-05_29_51-PM-1024x683.png',
    'geg-menu-iberia' => '2026/02/day-2-son-gual-golf-course-699dbaf94f480.webp',
    'geg-menu-ireland' => '2024/12/Golf-courses-in-ireland-613.jpg',
    'geg-menu-scotland' => '2026/09/scotland-links-DRV0heAw-1024x707.webp',
    'geg-menu-england' => '2025/04/home-1024x576.jpg',
    'geg-menu-wales' => '2026/09/nordic-links-ChFFWMfk-1024x707.webp',
    'geg-menu-spain' => '2026/02/spain-1024x683.png',
    // About Us mega menu, first card ("Explore Ireland"); the other two cards use geg-menu-scotland
    'geg-menu-strand' => '2025/10/the-strand-1-1024x575-1-6904c83c7c933.webp',
];
$dir = __DIR__.'/../../database/seed-images/';
// Optional arguments = only these stems (their credits are merged into the existing credits.json)
$only = array_slice($argv, 1);
$credits = [];
if ($only) {
    $list = array_intersect_key($list, array_flip($only));
    $credits = array_values(array_filter(json_decode((string) @file_get_contents($dir.'credits.json'), true) ?: [], fn ($c) => ! in_array($c['slug'], $only, true)));
} else {
    foreach (['geg-hero' => 'Frame of the home hero video (hero-links.mp4) used on goeurogolf.com', 'geg-reviews' => 'Frame of the reviews band video (european-golf-film-h264.mp4) used on goeurogolf.com'] as $stem => $title) {
        $credits[] = ['slug' => $stem, 'type' => 'owner', 'title' => $title, 'page' => 'https://goeurogolf.com/', 'artist' => 'GoEuroGolf', 'license' => 'Owned by GoEuroGolf (used with the owner\'s confirmation)', 'license_url' => ''];
    }
}
foreach ($list as $stem => $rel) {
    $url = $base.$rel;
    $bytes = @file_get_contents($url, false, stream_context_create(['http' => ['header' => "User-Agent: Mozilla/5.0\r\n", 'timeout' => 120]]));
    $img = $bytes ? @imagecreatefromstring($bytes) : false;
    if (! $img) {
        fwrite(STDERR, "FAILED $stem $url\n");
        continue;
    }
    // flatten transparency (PNG) on white
    $w = imagesx($img); $h = imagesy($img);
    $out = imagecreatetruecolor($w, $h);
    imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));
    imagecopy($out, $img, 0, 0, 0, 0, $w, $h);
    imagejpeg($out, $dir.$stem.'.jpg', 90);
    echo "$stem {$w}x{$h}\n";
    $credits[] = ['slug' => $stem, 'type' => 'owner', 'title' => basename($rel), 'page' => $url, 'artist' => 'GoEuroGolf', 'license' => 'Owned by GoEuroGolf (used with the owner\'s confirmation)', 'license_url' => ''];
}
file_put_contents($dir.'credits.json', json_encode($credits, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n");
