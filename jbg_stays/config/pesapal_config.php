<?php
// PesaPal Configuration
// Replace placeholders with your PesaPal credentials (consumer key/secret) stored in environment variables

define('PESAPAL_CONSUMER_KEY', getenv('PESAPAL_CONSUMER_KEY') ?: ':ngW+UEcnDhltUc5fxPfrCD987xMh3Lx8');
define('PESAPAL_CONSUMER_SECRET', getenv('PESAPAL_CONSUMER_SECRET') ?: 'q27RChYs5UkypdcNYKzuUw460Dg=');
define('PESAPAL_ENVIRONMENT', getenv('PESAPAL_ENVIRONMENT') ?: 'sandbox'); // Set to 'sandbox' for testing or development

// Base URLs for APIs (production vs sandbox)
if (PESAPAL_ENVIRONMENT === 'production') {
    define('PESAPAL_BASE_URL', 'https://www.pesapal.com/API');
    define('PESAPAL_CHECKOUT_URL', 'https://www.pesapal.com/API/PostPesapalDirectOrderV4');
} else {
    define('PESAPAL_BASE_URL', 'https://demo.pesapal.com/API');
    define('PESAPAL_CHECKOUT_URL', 'https://demo.pesapal.com/API/PostPesapalDirectOrderV4');
}

// Note: Actual integration requires OAuth signature generation when making requests to PESAPAL_CHECKOUT_URL.
//       For now the application will simulate generation of a checkout URL and redirect the user.

?>