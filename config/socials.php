<?php

// The phone number for WhatsApp and SMS, in international format without plus sign or leading zeros
$phone = '31614995867';

// The social profiles of the site, in one place: shared with every page (HandleInertiaRequests) and listed as sameAs
// in the organization's schema (HasPageMetadata::getJsonLd())
return [
    'instagram' => 'https://www.instagram.com/omdat_we_reizen',
    'linkedin' => 'https://www.linkedin.com/in/jelmer-de-jong-48a031419',
    'whatsapp' => "https://wa.me/{$phone}",
    'sms' => "sms:+{$phone}",
    // The username link from the Signal app (Settings > Profile > Username > QR code or link > Copy link), of the form
    // https://signal.me/#eu/... It cannot be built from the username, as Signal encrypts it, and it changes when the
    // username does. Null leaves Signal out of the options.
    'signal' => 'https://signal.me/#eu/lZK-V44JBx0I6Xl5D-fYOCNHJLKob7Z772qpcoi_JWwHb4vwgpZAyoVprMC_FKEa',
];
