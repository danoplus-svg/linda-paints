<?php
/**
 * Linda Paints — Site Configuration (InMotion Hosting)
 * Edit these settings after uploading to cPanel File Manager.
 */

return [
    // Change this to your own strong password for Linda & Cameron's Studio Manager
    'admin_password' => 'Linda12345!',

    // Where new order notifications should be emailed (uses InMotion mail server)
    'notify_email'   => 'info@lindapaints.com',
    'from_email'     => 'info@lindapaints.com',

    // Store settings
    'store_name'     => 'Linda Paints',
    'store_phone'    => '(860) 356-9529',
    'store_location' => 'Meriden, CT',
    'shipping_rate'  => 65,
    'tax_rate'       => 6.35, // CT sales tax % (set to 0 to disable)

    // Optional: Add a Venmo handle (without @) if you want to show Venmo at checkout
    'venmo_handle'       => '',
    'venmo_display_name' => 'Linda Paints',

    // Optional: Paste a Stripe Payment Link later if you also want credit card checkout
    'stripe_payment_link' => '',

    // Security & upload limits
    'max_upload_mb'  => 12,
];
