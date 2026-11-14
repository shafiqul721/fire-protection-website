<?php
/**
 * Site-wide settings. Adjust freely.
 */
define('SITE_NAME', 'Kaiser Asage');           // <-- confirm/replace with the real company name
define('SITE_URL', 'http://localhost/KaiserAsage');          // <-- change to match your XAMPP folder name
define('SITE_EMAIL', 'info@kaiser.my');
define('SITE_PHONE', '+60 19-351 0880');
define('SITE_FAX', '+60 3-5633 8880');
define('SITE_ADDRESS', 'No. 16B Jalan USJ 10/1B, Taipan Business Centre, Subang Jaya, 47620, Selangor, Malaysia');
define('MAP_EMBED_URL', 'https://www.google.com/maps?q=' . urlencode(SITE_ADDRESS) . '&output=embed');

// Pricing rules used on sale.php
define('DELIVERY_FEE', 15.00);
define('SST_RATE', 0.06); // 6% Sales & Service Tax (Malaysia) — adjust if needed

// Job application CV upload limit
define('CV_MAX_BYTES', 2 * 1024 * 1024); // 2MB
define('CV_ALLOWED_EXT', ['pdf', 'doc', 'docx']);

/**
 * Validate a person's name. Returns an error message, or '' if the name is OK.
 * Allowed: letters (any language), spaces, and . ' - (e.g. "Md. Shafiqul", "O'Brien", "Mary-Jane").
 * Not allowed: digits and other special characters.
 */
function name_error(string $name, string $label = 'name'): string {
    $name = trim($name);
    if ($name === '') return "Please enter your $label.";
    if (mb_strlen($name) < 2) return ucfirst($label) . ' looks too short.';
    if (mb_strlen($name) > 60) return ucfirst($label) . ' is too long (max 60 characters).';
    if (preg_match('/\d/u', $name)) return ucfirst($label) . ' cannot contain numbers.';
    if (!preg_match("/^\p{L}[\p{L}\p{M} .'\x{2019}\-]*$/u", $name) || preg_match("/[.'\x{2019}\-]{2,}|\s{2,}/u", $name)) {
        return ucfirst($label) . ' can only contain letters, spaces and . \' - (no special characters).';
    }
    return '';
}