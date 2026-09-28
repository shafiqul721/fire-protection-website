<?php
/**
 * Stripe API keys (TEST mode). Get yours free at https://dashboard.stripe.com/test/apikeys
 * Never commit real live secret keys to source control.
 */
define('STRIPE_PUBLISHABLE_KEY', getenv('STRIPE_PUBLISHABLE_KEY') ?: '');
define('STRIPE_SECRET_KEY', getenv('STRIPE_SECRET_KEY') ?: '');
