<?php

/*
|--------------------------------------------------------------------------
| Go Euro Golf: brand-level configuration
|--------------------------------------------------------------------------
| Anything an editor should change lives in the `settings` table (Admin >
| Site settings). The values below are the defaults used until it is set.
| Values written as [CONFIRM: ...] are placeholders listed in
| docs/reference/CONTENT_TO_CONFIRM.md. Never invent business facts here.
*/

return [

    // Bump when the consent wording or Terms/Privacy change materially.
    'terms_version' => '2026-12-draft-1',

    // Stored with every enquiry as evidence. {company} is replaced by the
    // legal company name. DO NOT edit the wording without legal sign-off.
    'consent_text' => 'I agree to the Terms and Conditions and Privacy Policy provided by {company}. '
        .'By providing my phone number, I consent to receive SMS messages from {company} regarding my enquiry, '
        .'booking updates, itinerary updates, reminders, and customer support. Message and data rates may apply. '
        .'Reply STOP to unsubscribe or HELP for assistance. Consent is not a condition of purchase.',

    // First-touch tracking cookie lifetime in days.
    'tracking_days' => 30,
    'tracking_keys' => ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'gclid', 'gbraid', 'wbraid', 'utm_device', 'utm_adcreative', 'utm_adposition'],

    // Enquiries allowed per IP per minute / per hour.
    'rate_limit_per_minute' => 3,
    'rate_limit_per_hour' => 10,

    'form_names' => [
        'hero_quiz' => 'Hero quiz',
        'header_modal' => 'Header modal',
        'package_quote' => 'Package quote',
        'package_question' => 'Ask a question',
        'contact' => 'Contact page',
    ],

    'statuses' => ['new' => 'New', 'contacted' => 'Contacted', 'quoted' => 'Quoted', 'won' => 'Won', 'lost' => 'Lost'],

    // Default site settings (override in admin).
    'defaults' => [
        'brand_name' => 'Go Euro Golf',
        'company_name' => 'GoEuroGolf',   // [CONFIRM: legal company name] (Admin > Site settings)
        'tagline' => 'Play. Explore. Experience.',
        'phone' => '+18662178751',          // from goeurogolf.com (2026-12-03)
        'phone_display' => '+1 866 217 8751',
        'email' => 'patriciarowland@goeurogolf.com',   // the address goeurogolf.com shows on every page
        'address' => 'Kilroys House, Patrick Street, Mullingar, Co. Westmeath, N91 N6CW',
        'hours' => '9 AM to 5 PM GMT, Monday through Friday',
        'facebook_url' => 'https://www.facebook.com/goeurogolf',
        'instagram_url' => '',
        'youtube_url' => '',
        'notification_emails' => '',
        'gtm_id' => '',
        'google_rating_enabled' => '1',   // as goeurogolf.com shows it: "Excellent - 512+ Reviews on Google", 4.7 on package pages (copied 2026-12-03)
        'google_rating' => '4.7',
        'google_reviews_count' => '512',
        'google_reviews_url' => '',
        'recaptcha_site_key' => '',
        'recaptcha_secret_key' => '',
        'modal_discount_percent' => '',
        'footer_text' => 'Bespoke golf tours across Ireland, Scotland, England, Wales, Portugal and Spain for discerning golfers. Tell us about your group and get your quick quote.',
        'default_meta_title' => 'GoEuroGolf | European Golf Tours: Ireland, Scotland, England, Wales, Portugal & Spain',
        'default_meta_description' => 'Bespoke golf tours for discerning golfers: legendary links and championship courses in Ireland, Scotland, England, Wales, Portugal and Spain. Get a free quote.',
        'default_og_image' => '',
        'logo' => '',
        'favicon' => '',
    ],
];
