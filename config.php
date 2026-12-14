<?php
/**
 * Linda Paints — Site Configuration (InMotion Hosting)
 * Edit these settings after uploading to cPanel File Manager.
 */

return [
    // Change this to your own strong password for Linda & Cameron's Studio Manager
    'admin_password' => 'LindaPaints2026!',

    // Where new order notifications should be emailed (uses InMotion mail server)
    'notify_email'   => 'cameron@lindapaints.com',
    'from_email'     => 'orders@lindapaints.com',

    // Store settings
    'store_name'     => 'Linda Paints',
    'store_phone'    => '(203) 514-2013',
    'store_location' => 'Meriden, CT',
    'shipping_rate'  => 25,

    // Zelle payment settings ($0 fee — phone number or email enrolled in Zelle)
    'zelle_recipient'    => '203-514-2013',
    'zelle_name'         => 'Linda DeMerchant',

    // Optional: Add a Venmo handle (without @) if you also want to show Venmo at checkout
    'venmo_handle'       => '',
    'venmo_display_name' => 'Linda Paints',

    // Optional: Paste a Stripe Payment Link later if you also want credit card checkout
    'stripe_payment_link' => '',

    // Security & upload limits
    'max_upload_mb'  => 12,
];
