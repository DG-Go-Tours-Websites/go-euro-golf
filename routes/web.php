<?php

use App\Http\Controllers\BlogController;
use App\Http\Controllers\DestinationController;
use App\Http\Controllers\EnquiryController;
use App\Http\Controllers\GolfCourseController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PackageController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\TourTypeController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::get('/packages', [PackageController::class, 'index'])->name('packages.index');
Route::get('/packages/{package:slug}', [PackageController::class, 'show'])->name('packages.show');
Route::get('/destinations', [DestinationController::class, 'index'])->name('destinations.index');
Route::get('/destinations/{slug}', [DestinationController::class, 'show'])->name('destinations.show');
Route::get('/golf-courses', [GolfCourseController::class, 'index'])->name('golf-courses.index');
Route::get('/golf-courses/{country}', [GolfCourseController::class, 'country'])->name('golf-courses.country');
Route::get('/golf-course/{slug}', [GolfCourseController::class, 'show'])->name('golf-courses.show');
// Travel styles are hidden on Go Euro Golf (the source site has none): the pages 404 until they are switched back on here.
Route::get('/travel-styles', fn () => abort(404))->name('travel-styles.index');
Route::get('/travel-styles/{slug}', fn () => abort(404))->name('travel-styles.show');
Route::get('/tours/{slug}', [TourTypeController::class, 'show'])->name('tours.show');

Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/meet-our-team', [PageController::class, 'team'])->name('team');
Route::get('/testimonials', [PageController::class, 'testimonials'])->name('testimonials');
Route::get('/faqs', [PageController::class, 'faqs'])->name('faqs');
Route::get('/contact', [PageController::class, 'contact'])->name('contact');
Route::get('/terms-and-conditions', [PageController::class, 'terms'])->name('terms');
Route::get('/privacy-policy', [PageController::class, 'privacy'])->name('privacy');
Route::get('/photo-credits', [PageController::class, 'credits'])->name('credits');

Route::get('/guides', [BlogController::class, 'index'])->name('blog.index');
Route::get('/guides/{post:slug}', [BlogController::class, 'show'])->name('blog.show');

// Every enquiry form posts here.
Route::post('/enquiry', [EnquiryController::class, 'store'])->middleware('throttle:enquiries')->name('enquiry.store');
Route::get('/thank-you', [EnquiryController::class, 'thankYou'])->name('thank-you');

Route::get('/sitemap.xml', [SitemapController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('robots');

require __DIR__.'/admin.php';

// goeurogolf.com URLs -> the same content here (301), so links, bookmarks and old ads keep working (docs/reference/CONTENT_SOURCES.md)
foreach (['about-us' => 'about', 'old-about-us' => 'about', 'contact-us' => 'contact', 'old-contact-us' => 'contact', 'guest-reviews-ratings' => 'testimonials',
    'testimonial' => 'testimonials', 'blogs' => 'blog.index', 'golf-courses-lists' => 'golf-courses.index', 'list-golf-courses' => 'golf-courses.index',
    'golf-courses-old' => 'golf-courses.index', 'golf-tour' => 'packages.index', 'golf-tours' => 'packages.index', 'package' => 'packages.index', 'home-testing' => 'home'] as $from => $to) {
    Route::get("/$from", fn () => redirect()->route($to, status: 301));
}
foreach (['ireland', 'scotland', 'england', 'wales', 'portugal', 'spain'] as $country) {
    Route::get("/$country", fn () => redirect()->route('destinations.show', $country, 301));
    foreach (["$country-old", "$country-test"] as $old) {
        Route::get("/$old", fn () => redirect()->route('destinations.show', $country, 301));
    }
    foreach (["$country-golf-courses", "$country-golf-courses-old", "list-golf-courses-$country", "list-golf-courses-$country-test"] as $old) {
        Route::get("/$old", fn () => redirect()->route('golf-courses.country', $country, 301));
    }
}
foreach (['old-why-book-with-us' => 'why-book-with-us', 'old-careers' => 'careers', 'press-old' => 'press', 'price-guarantee-old' => 'price-guarantee',
    'becoming-a-supplier-old' => 'becoming-a-supplier', 'test-how-to-book' => 'how-to-book'] as $from => $to) {
    Route::get("/$from", fn () => redirect("/$to", 301));
}
Route::get('/experience-tier/{slug}', fn (string $slug) => redirect()->route('tours.show', $slug, 301))->where('slug', '[a-z0-9-]+');
Route::get('/package_type/{slug}', fn (string $slug) => in_array($slug, ['ireland', 'scotland', 'england', 'wales', 'portugal', 'spain'], true)
    ? redirect()->route('destinations.show', $slug, 301) : redirect()->route('packages.index', status: 301))->where('slug', '[a-z0-9-]+');

// Content pages copied from goeurogolf.com (How to Book, Careers, Press ...): /{slug} (pages.slug; Admin > Pages). Keep last.
Route::get('/{slug}', [PageController::class, 'show'])->where('slug', '[a-z0-9][a-z0-9-]*')->name('pages.show');

// Unknown URLs run through the web middleware (session, CSRF) so the custom 404 page can show the enquiry modal.
Route::fallback(fn () => abort(404));
