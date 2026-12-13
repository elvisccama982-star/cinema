@php
    $notifications = collect($appNotifications ?? []);
    $notificationCount = (int) ($appNotificationsCount ?? 0);
    $hayUrgente = (bool) ($appNotificationsUrgente ?? false);
@endphp
<summary class="hp-topbar__icon-button" aria-label="{{ $notificationCount > 0 ? 'Notificaciones: ' . $notificationCount . ' por revisar' : 'Notificaciones: sin avisos' }}" title="Notificaciones">
    <i class="bi {{ $notificationCount > 0 ? 'bi-bell-fill' : 'bi-bell' }}" aria-hidden="true"></i>
    @if ($notificationCount > 0)
        <span class="hp-notification-count {{ $hayUrgente ? '' : 'is-aviso' }}">{{ $notificationCount > 99 ? '99+' : $notificationCount }}</span>
    @endif
</summary>
<div class="hp-popover__panel hp-notifications__panel">
    <div class="hp-popover__heading">
        <div>
            <strong>Notificaciones</strong>
            <small>{{ $notificationCount === 0 ? 'Todo en orden' : ($notificationCount === 1 ? '1 punto por revisar' : $notificationCount . ' puntos por revisar') }}</small>
        </div>
    </div>
    <div class="hp-notifications__list">
        @forelse ($notifications as $notification)
            <a href="{{ $notification['url'] ?? '#' }}" class="hp-notification-item">
                <span class="hp-notification-item__icon is-{{ $notification['tone'] ?? 'info' }}"><i class="{{ $notification['icon'] ?? 'bi bi-bell' }}" aria-hidden="true"></i></span>
                <span><strong>{{ $notification['title'] ?? 'Notificación' }}</strong><small>{{ $notification['message'] ?? '' }}</small></span>
                @if (! empty($notification['count']))
                    <b>{{ $notification['count'] }}</b>
                @endif
            </a>
        @empty
            <div class="hp-notifications__vacio">
                <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                <strong>Todo en orden</strong>
                <small>No hay nada por revisar ahora.</small>
            </div>
        @endforelse
    </div>
    @can('supervision.view')
        <a href="{{ route('supervision.alertas') }}" class="hp-notifications__todas">Ver alertas operativas</a>
    @endcan
</div>
