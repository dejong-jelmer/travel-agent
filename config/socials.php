<?php

// The phone number for WhatsApp and SMS, in international format without plus sign or leading zeros
$phone = env('SOC_PHONE', 00);
// Other links
$linkedIn = env('SOC_LINKEDIN', '');
$insta = env('SOC_INSTA', '');
$signal = env('SOC_SIGNAL', '');

// The social profiles of the site, in one place: shared with every page (HandleInertiaRequests) and listed as sameAs
// in the organization's schema (HasPageMetadata::getJsonLd())
return [
    'instagram' => "https://www.instagram.com/{$insta}",
    'linkedin' => "https://www.linkedin.com/in/{$linkedIn}",
    'whatsapp' => "https://wa.me/{$phone}",
    'sms' => "sms:+{$phone}",
    'signal' => "https://signal.me/#eu/{$signal}",
];
