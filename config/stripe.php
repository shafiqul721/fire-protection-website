<?php
/**
 * Stripe API keys. Configure them in config/local.php or environment variables.
 * Never commit real API keys to source control.
 */
$localConfig = __DIR__ . '/local.php';
if (is_file($localConfig)) {
    require_once $localConfig;
}

define('STRIPE_PUBLISHABLE_KEY', defined('LOCAL_STRIPE_PUBLISHABLE_KEY') ? LOCAL_STRIPE_PUBLISHABLE_KEY : (getenv('STRIPE_PUBLISHABLE_KEY') ?: ''));
define('STRIPE_SECRET_KEY', defined('LOCAL_STRIPE_SECRET_KEY') ? LOCAL_STRIPE_SECRET_KEY : (getenv('STRIPE_SECRET_KEY') ?: ''));
