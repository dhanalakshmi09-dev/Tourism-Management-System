<?php
// Payment configuration - replace with your actual keys (keep these secure)
return [
    'razorpay' => [
        'key_id' => 'rzp_test_xxxxxxxxxxxxxx',
        'key_secret' => 'xxxxxxxxxxxxxxxxxxxx',
        // currency will be INR for Razorpay (UPI/GPay supported via Razorpay Checkout)
    ],
    'paypal' => [
        'client_id' => 'YOUR_PAYPAL_CLIENT_ID',
        'client_secret' => 'YOUR_PAYPAL_CLIENT_SECRET',
        'mode' => 'sandbox' // 'sandbox' or 'live'
    ],
];
