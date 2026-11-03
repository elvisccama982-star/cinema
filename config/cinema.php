<?php

return [
    // Servicios, ventas e ingresos sin token en /api: cerrado salvo que se active a propósito.
    'public_sales_api' => (bool) env('PUBLIC_SALES_API', false),

    'dashboard_url' => 'dashboard',
    'menu' => [],
];
