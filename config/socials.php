<?php

// The phone number for WhatsApp and SMS, in international format without plus sign or leading zeros
$phone = env('SOC_PHONE');
// Other links
$linkedIn = env('SOC_LINKEDIN');
$insta = env('SOC_INSTA');
// The part after #eu/ of the username link from the Signal app (Settings > Profile > Username > QR code or link > Copy
// link). It cannot be built from the username, as Signal encrypts it, and it changes when the username does.
$signal = env('SOC_SIGNAL');

// The social profiles of the site, in one place: shared with every page (HandleInertiaRequests) and listed as sameAs
// in the organization's schema (HasPageMetadata::getJsonLd()). A link whose env value is not set is null, which leaves
// it out of the site.
return [
    'instagram' => $insta ? "https://www.instagram.com/{$insta}" : null,
    'linkedin' => $linkedIn ? "https://www.linkedin.com/in/{$linkedIn}" : null,
    'whatsapp' => $phone ? "https://wa.me/{$phone}" : null,
    'sms' => $phone ? "sms:+{$phone}" : null,
    'signal' => $signal ? "https://signal.me/#eu/{$signal}" : null,
];
