<?php

return [
    // Merchant of Record: 'platform' (admins) or 'vendor' (allow vendors to refund)
    'mor' => env('PAYMENTS_MOR', 'platform'),
];
