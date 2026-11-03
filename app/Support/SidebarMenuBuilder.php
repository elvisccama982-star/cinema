<?php

namespace App\Support;

class SidebarMenuBuilder
{
    public static function build(array $metrics = []): array
    {
        $lowStockCount = (int) ($metrics['low_stock_count'] ?? 0);
        $birthdayTodayCount = (int) ($metrics['birthday_today_count'] ?? 0);
        $blockedUsersCount = (int) ($metrics['blocked_users_count'] ?? 0);
        $promotionExpiringCount = (int) ($metrics['promotion_expiring_count'] ?? 0);
        $alertCount = (int) ($metrics['alert_count'] ?? 0);
        $cajaAbierta = (bool) ($metrics['caja_abierta'] ?? false);

        $menu = [
            [
                'type' => 'fullscreen-widget',
                'topnav_right' => true,
            ],
            [
                'text' => 'Inicio',
                'url' => 'dashboard',
                'icon' => 'fas fa-house-user',
                'icon_color' => 'indigo',
                'classes' => 'font-weight-bold',
                'color' => 'accent',
            ],

            ['header' => 'Operación'],
            self::submenu('Caja y cobros', 'fas fa-cash-register', [
                self::item($cajaAbierta ? 'Cierre de caja' : 'Apertura de caja', $cajaAbierta ? 'caja/cierre' : 'caja/apertura', $cajaAbierta ? 'cash.close' : 'cash.open', $cajaAbierta ? 'fas fa-lock' : 'fas fa-lock-open', $cajaAbierta ? 'success' : 'secondary', $cajaAbierta ? 'ACTIVA' : null, $cajaAbierta ? 'success' : 'secondary'),
                self::item('Cobros', 'cobros', 'cash.view', 'fas fa-hand-holding-usd', 'green'),
                self::item('Reporte diario', 'caja/reporte-diario', 'cash.view', 'fas fa-file-invoice-dollar', 'teal'),
            ], $cajaAbierta ? 'Abierta' : 'Cerrada', $cajaAbierta ? 'success' : 'secondary', 'green'),
            self::submenu('Servicios y ventas', 'fas fa-bolt', [
                self::item('Salas en vivo', 'salas-en-vivo', 'services.view', 'fas fa-broadcast-tower', 'teal'),
                self::item('Servicios', 'alquileres', 'services.view', 'fas fa-handshake', 'teal'),
                self::item('Punto de venta', 'ventas/crear', 'sales.create', 'fas fa-cart-plus', 'success'),
                self::item('Ventas registradas', 'ventas', 'sales.view', 'fas fa-receipt', 'indigo'),
            ], null, null, 'blue'),

            ['header' => 'Catálogo e inventario'],
            self::submenu('Películas y salas', 'fas fa-film', [
                self::item('Películas', 'peliculas', 'movies.view', 'fas fa-film', 'purple'),
                self::item('Categorías', 'categorias', 'categories.view', 'fas fa-layer-group', 'purple'),
                self::item('Salas', 'salas', 'rooms.view', 'fas fa-door-open', 'purple'),
            ], null, null, 'purple'),
            self::submenu('Productos', 'fas fa-boxes-stacked', [
                self::item('Categorías de productos', 'categoria_productos', 'products.view', 'fas fa-cubes', 'orange'),
                self::item('Productos', 'productos', 'products.view', 'fas fa-box-open', 'orange', $lowStockCount > 0 ? (string) $lowStockCount : null, $lowStockCount > 0 ? 'warning' : null),
                self::item('Kardex de inventario', 'inventario/kardex', 'products.view', 'fas fa-history', 'orange'),
            ], $lowStockCount > 0 ? (string) $lowStockCount : null, $lowStockCount > 0 ? 'warning' : null, 'orange'),

            ['header' => 'Clientes y promociones'],
            self::submenu('Clientes', 'fas fa-address-book', [
                self::item('Lista de clientes', 'clientes', 'clients.view', 'fas fa-address-book', 'blue', $birthdayTodayCount > 0 ? (string) $birthdayTodayCount : null, $birthdayTodayCount > 0 ? 'info' : null),
                self::item('Reporte de clientes', 'clientes/reportes', 'clients.report', 'fas fa-user-friends', 'blue'),
            ], $birthdayTodayCount > 0 ? (string) $birthdayTodayCount : null, $birthdayTodayCount > 0 ? 'info' : null, 'teal'),
            self::submenu('Promociones y cupones', 'fas fa-ticket-alt', [
                self::item('Gestionar códigos', 'promociones', 'promotions.view', 'fas fa-ticket-alt', 'pink', $promotionExpiringCount > 0 ? (string) $promotionExpiringCount : null, $promotionExpiringCount > 0 ? 'danger' : null),
                self::item('Nuevo código', 'promociones/create', 'promotions.create', 'fas fa-plus-circle', 'pink'),
            ], $promotionExpiringCount > 0 ? (string) $promotionExpiringCount : null, $promotionExpiringCount > 0 ? 'danger' : null, 'pink'),

            ['header' => 'Reportes y supervisión'],
            self::submenu('Reportes', 'fas fa-chart-line', [
                self::item('Reportes generales', 'reporte', 'reports.view', 'fas fa-chart-line', 'green'),
                self::item('Por responsable', 'reportes/responsables', 'reports.view', 'fas fa-chart-bar', 'green'),
            ], null, null, 'indigo'),
            self::submenu('Supervisor', 'fas fa-binoculars', [
                self::item('Panel supervisor', 'supervision/panel', 'supervision.view', 'fas fa-binoculars', 'cyan'),
                self::item('Alertas operativas', 'supervision/alertas', 'supervision.view', 'fas fa-bell', 'cyan', $alertCount > 0 ? (string) $alertCount : null, $alertCount > 0 ? 'danger' : null),
                [
                    'text' => 'Buscador global',
                    'url' => 'busqueda-global',
                    'icon' => 'fas fa-search',
                    'icon_color' => 'cyan',
                    'classes' => 'font-weight-bold',
                ],
            ], $alertCount > 0 ? (string) $alertCount : null, $alertCount > 0 ? 'danger' : null, 'teal'),

            ['header' => 'Usuarios y seguridad'],
            self::submenu('Usuarios', 'fas fa-users-cog', [
                self::item('Gestión de usuarios', 'usuarios', 'users.view', 'fas fa-users-cog', 'red', $blockedUsersCount > 0 ? (string) $blockedUsersCount : null, $blockedUsersCount > 0 ? 'danger' : null),
                self::item('Registrar usuario', 'usuarios/create', 'users.create', 'fas fa-user-plus', 'red'),
                self::item('Permisos por usuario', 'usuarios/permisos', 'users.edit', 'fas fa-id-card-alt', 'red'),
            ], $blockedUsersCount > 0 ? (string) $blockedUsersCount : null, $blockedUsersCount > 0 ? 'danger' : null, 'indigo'),
            self::submenu('Seguridad y control', 'fas fa-shield-halved', [
                self::item('Historial de accesos', 'seguridad/accesos', 'users.view', 'fas fa-user-clock', 'red'),
                self::item('Roles y permisos', 'roles', 'roles.view', 'fas fa-user-shield', 'red'),
                self::item('Auditoría', 'auditoria', 'audit.view', 'fas fa-history', 'red'),
                self::item('Respaldos', 'respaldos', 'admin_code.view', 'fas fa-database', 'red'),
                [
                    'text' => 'Código admin',
                    'url' => 'admin-codes',
                    'can' => 'admin_code.view',
                    'icon' => 'fas fa-shield-alt',
                    'icon_color' => 'red',
                    'classes' => 'font-weight-bold',
                ],
            ], null, null, 'red'),

            ['header' => 'Ajustes'],
            self::submenu('Configuración', 'fas fa-cog', [
                self::item('Empresa y PDFs', 'configuracion/empresa', 'users.edit', 'fas fa-building', 'secondary'),
                self::item('API RENIEC', 'configuracion/reniec', 'users.edit', 'fas fa-id-card', 'secondary'),
                self::item('Sucursales', 'sucursales', 'users.view', 'fas fa-code-branch', 'secondary'),
            ], null, null, 'gray'),
        ];

        return self::normalizeMenuIcons($menu);
    }

    private static function normalizeMenuIcons(array $items): array
    {
        foreach ($items as &$item) {
            if (isset($item['icon'])) {
                $item['icon'] = self::bootstrapIcon($item['icon']);
            }

            if (isset($item['submenu']) && is_array($item['submenu'])) {
                $item['submenu'] = self::normalizeMenuIcons($item['submenu']);
            }
        }

        return $items;
    }

    private static function bootstrapIcon(string $icon): string
    {
        $map = [
            'fa-house-user' => 'bi-house-door-fill',
            'fa-cash-register' => 'bi-cash-stack',
            'fa-lock' => 'bi-lock-fill',
            'fa-lock-open' => 'bi-unlock-fill',
            'fa-file-invoice-dollar' => 'bi-receipt',
            'fa-bolt' => 'bi-lightning-charge-fill',
            'fa-handshake' => 'bi-play-circle-fill',
            'fa-plus-circle' => 'bi-plus-circle-fill',
            'fa-cart-plus' => 'bi-cart-plus-fill',
            'fa-receipt' => 'bi-receipt-cutoff',
            'fa-film' => 'bi-film',
            'fa-layer-group' => 'bi-layers-fill',
            'fa-door-open' => 'bi-door-open-fill',
            'fa-boxes-stacked' => 'bi-boxes',
            'fa-cubes' => 'bi-boxes',
            'fa-box-open' => 'bi-box-seam-fill',
            'fa-history' => 'bi-clock-history',
            'fa-address-book' => 'bi-person-lines-fill',
            'fa-user-friends' => 'bi-people-fill',
            'fa-ticket-alt' => 'bi-ticket-perforated-fill',
            'fa-chart-line' => 'bi-graph-up-arrow',
            'fa-chart-bar' => 'bi-bar-chart-fill',
            'fa-binoculars' => 'bi-binoculars-fill',
            'fa-bell' => 'bi-bell-fill',
            'fa-search' => 'bi-search',
            'fa-users-cog' => 'bi-people-fill',
            'fa-user-plus' => 'bi-person-plus-fill',
            'fa-id-card-alt' => 'bi-person-vcard-fill',
            'fa-user-clock' => 'bi-person-badge-fill',
            'fa-user-shield' => 'bi-person-lock',
            'fa-database' => 'bi-database-fill',
            'fa-shield-alt' => 'bi-shield-lock-fill',
            'fa-shield-halved' => 'bi-shield-check',
            'fa-building' => 'bi-building-fill',
            'fa-id-card' => 'bi-person-vcard-fill',
            'fa-code-branch' => 'bi-diagram-3-fill',
            'fa-cog' => 'bi-gear-fill',
            'fa-user-circle' => 'bi-person-circle',
        ];

        foreach ($map as $fontAwesome => $bootstrap) {
            if (str_contains($icon, $fontAwesome)) {
                return 'bi ' . $bootstrap;
            }
        }

        return 'bi bi-circle-fill';
    }

    private static function submenu(
        string $text,
        string $icon,
        array $submenu,
        ?string $label = null,
        ?string $labelColor = null,
        string $color = 'accent'
    ): array {
        $item = [
            'text' => $text,
            'icon' => $icon,
            'submenu' => $submenu,
            'color' => $color,
        ];

        return self::applyLabel($item, $label, $labelColor);
    }

    private static function item(
        string $text,
        string $url,
        ?string $can,
        string $icon,
        ?string $iconColor = null,
        ?string $label = null,
        ?string $labelColor = null
    ): array {
        $item = [
            'text' => $text,
            'url' => $url,
            'icon' => $icon,
            'classes' => 'font-weight-bold',
        ];

        if ($can) {
            $item['can'] = $can;
        }

        if ($iconColor) {
            $item['icon_color'] = $iconColor;
        }

        return self::applyLabel($item, $label, $labelColor);
    }

    private static function applyLabel(array $item, ?string $label, ?string $labelColor): array
    {
        if (filled($label)) {
            $item['label'] = $label;
            $item['label_color'] = $labelColor ?: 'primary';
        }

        return $item;
    }
}
