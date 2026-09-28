<?php
/**
 * Site-wide settings. Adjust freely.
 */
define('SITE_NAME', 'Kaiser Asage');           // <-- confirm/replace with the real company name
define('SITE_URL', 'http://localhost/KaiserAsage-main');          // <-- change to match your XAMPP folder name
define('SITE_EMAIL', 'info@kaiser.com');
define('SITE_PHONE', '+6.019.351.0880');
define('SITE_FAX', '+6.03.5633.8880');
define('SITE_ADDRESS', 'No. 16B Jalan USJ 10/1B, Taipan Business Centre, Subang Jaya, 47620, Selangor, Malaysia');
define('MAP_EMBED_URL', 'https://www.google.com/maps?q=' . urlencode(SITE_ADDRESS) . '&output=embed');

// Pricing rules used on sale.php
define('DELIVERY_FEE', 15.00);
define('SST_RATE', 0.06); // 6% Sales & Service Tax (Malaysia) — adjust if needed

// Job application CV upload limit
define('CV_MAX_BYTES', 2 * 1024 * 1024); // 2MB
define('CV_ALLOWED_EXT', ['pdf', 'doc', 'docx']);
    