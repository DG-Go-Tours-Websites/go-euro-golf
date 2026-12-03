<?php

namespace Database\Seeders;

use App\Models\Faq;
use App\Models\Testimonial;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;

/**
 * General FAQs and testimonials as shown on goeurogolf.com (copied 2026-12-03, text as written), and the blog posts
 * (via `source:import --only=posts --no-images`). Only fills what is empty, so admin edits survive. Safe to run again.
 */
class ContentSeeder extends Seeder
{
    public function run(): void
    {
        // "Frequently Asked Questions" on the goeurogolf.com home page
        if (! Faq::whereNull('package_id')->whereNull('tour_type_id')->whereNull('destination_id')->whereNull('travel_style_id')->exists()) {
            $faqs = [
                ['How does the quote process work?', 'Our quote process is simple and hassle-free. Tell us what you’re looking for, including your preferred destination, dates, group size and golf requirements. We’ll match you with suitable golf travel options and help you compare the best available quotes — with no obligation to book.'],
                ['Is the service really free?', 'Yes, completely free. GoEuroGolf never charges golfers to use our service. We receive a small commission from the operator only if you decide to book — and it never affects your price.'],
                ['How many quotes will I receive?', 'You’ll typically receive 3–5 tailored quotes from trusted Ireland golf tour specialists. This gives you a clear comparison of prices, courses, and inclusions before you decide.'],
                ["What if I don't like any of the quotes?", 'No problem at all. There’s no obligation to book. If none of the quotes match your needs, you can simply walk away — no pressure, no follow-ups.'],
                ['How quickly will I get my quotes?', 'Most golfers receive their first quote within 24 hours, with all offers usually arriving within 48 hours of submitting the form. Fast, easy, and efficient.'],
            ];
            foreach ($faqs as $i => [$q, $a]) {
                Faq::create(['question' => $q, 'answer' => $a, 'sort' => $i]);
            }
        }

        // The Google reviews shown on goeurogolf.com ("Excellent • 512+ Reviews on Google")
        if (! Testimonial::exists()) {
            $reviews = [
                ['Leo Stoeckle', 'Hello Go Euro Golf! I wanted to say thank you so much for setting up what will be a trip of a lifetime. Your attention to detail in arranging a hotel that meets all of our needs, along with what sounds like some of the greatest golf courses that Ireland has to offer, is far exceeding all of our expectations. I appreciate you guys and don’t know how to thank you other than to say come over to the west side of Ireland and join us for a round and a pint! Thanks again and cheers! You’re the best!'],
                ['Daves Taxi', 'WOW!! What a great team over at Go Euro Golf! Trish is an excellent resource and helped me with an incredible golf package. I can’t say enough about how friendly and kind this crew is!! We share a passion for golf and I love to play. It’s my zen in these tough times. GoEuroGolf has taken care of everything; flight details, rental car, lodging and all the golf I can handle. Cheers and enjoy. See u out there'],
                ['Jason Andersen', "Well, I've not departed for my holiday of a lifetime yet, but I have to go the extra mile to say that Go Euro Golf has been most accommodating and patient with the planning, booking and confirming all the things that I'm going to do in Ireland. So knowledgeable and forthcoming with suggestions. Truly an amazing experience so far. Looking forward to the trip!"],
            ];
            foreach ($reviews as $i => [$name, $quote]) {
                Testimonial::create(['name' => $name, 'quote' => $quote, 'source' => 'Google review', 'is_placeholder' => false, 'is_active' => true, 'sort' => $i + 1]);
            }
        }

        Artisan::call('source:import', ['--only' => 'posts', '--no-images' => true]);
    }
}
