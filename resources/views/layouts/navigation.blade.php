@php
    $notifications = collect($appNotifications ?? []);
    $notificationCount = (int) ($appNotificationsCount ?? 0);

    $toneClasses = [
        'primary' => 'bg-indigo-500 text-white',
        'info' => 'bg-sky-500 text-white',
        'warning' => 'bg-amber-500 text-white',
        'danger' => 'bg-rose-500 text-white',
        'secondary' => 'bg-slate-500 text-white',
    ];
@endphp

<nav x-data="{ open: false }" class="bg-white border-b border-gray-100">
    <!-- Primary Navigation Menu -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex">
                <!-- Logo -->
                <div class="shrink-0 flex items-center">
                    <a href="{{ route('dashboard') }}">
                        <x-application-logo class="block h-9 w-auto fill-current text-gray-800" />
                    </a>
                </div>

                <!-- Navigation Links -->
                <div class="hidden space-x-8 sm:-my-px sm:ms-10 sm:flex">
                    <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                        {{ __('Dashboard') }}
                    </x-nav-link>
                </div>
            </div>

            <div class="hidden sm:flex sm:items-center sm:gap-2 sm:ms-6">
                <x-dropdown align="right" width="96">
                    <x-slot name="trigger">
                        <button type="button" class="relative inline-flex items-center justify-center rounded-full border border-transparent bg-white px-3 py-2 text-gray-500 transition duration-150 ease-in-out hover:bg-gray-100 hover:text-gray-700 focus:outline-none">
                            <i class="far fa-bell"></i>
                            @if ($notificationCount > 0)
                                <span class="absolute -right-0.5 -top-0.5 inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-red-500 px-1 text-[11px] font-semibold leading-none text-white">
                                    {{ min($notificationCount, 99) }}
                                </span>
                            @endif
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <div class="w-96 max-w-[calc(100vw-2rem)]">
                            <div class="border-b border-gray-100 px-4 py-3">
                                <p class="text-sm font-semibold text-gray-700">{{ $notificationCount }} alerta(s) activas</p>
                                <p class="text-xs text-gray-500">Resumen rápido de eventos importantes</p>
                            </div>

                            <div class="max-h-80 overflow-y-auto py-2">
                                @forelse ($notifications as $notification)
                                    <a href="{{ $notification['url'] ?? '#' }}" class="flex items-start gap-3 px-4 py-3 text-sm text-gray-700 transition hover:bg-gray-50">
                                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl {{ $toneClasses[$notification['tone'] ?? 'primary'] ?? $toneClasses['primary'] }}">
                                            <i class="{{ $notification['icon'] ?? 'fas fa-bell' }}"></i>
                                        </span>
                                        <span class="min-w-0 flex-1">
                                            <span class="block font-semibold text-gray-900">{{ $notification['title'] ?? 'Notificacion' }}</span>
                                            <span class="block text-xs text-gray-500">{{ $notification['message'] ?? '' }}</span>
                                        </span>
                                        @if (!empty($notification['count']))
                                            <span class="rounded-full bg-gray-100 px-2 py-1 text-xs font-semibold text-gray-600">{{ $notification['count'] }}</span>
                                        @endif
                                    </a>
                                @empty
                                    <div class="px-4 py-5 text-sm text-gray-500">Sin alertas nuevas por ahora.</div>
                                @endforelse
                            </div>
                        </div>
                    </x-slot>
                </x-dropdown>

                <!-- Settings Dropdown -->
                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-gray-500 bg-white hover:text-gray-700 focus:outline-none transition ease-in-out duration-150">
                            <div>{{ Auth::user()->name }}</div>

                            <div class="ms-1">
                                <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </div>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <x-dropdown-link :href="route('profile.edit')">
                            {{ __('Profile') }}
                        </x-dropdown-link>

                        <!-- Authentication -->
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf

                            <x-dropdown-link :href="route('logout')"
                                    onclick="event.preventDefault();
                                                this.closest('form').submit();">
                                {{ __('Log Out') }}
                            </x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            <!-- Mobile actions -->
            <div class="-me-2 flex items-center gap-1 sm:hidden">
                <x-dropdown align="right" width="96">
                    <x-slot name="trigger">
                        <button type="button" class="relative inline-flex items-center justify-center rounded-full border border-transparent bg-white px-3 py-2 text-gray-500 transition duration-150 ease-in-out hover:bg-gray-100 hover:text-gray-700 focus:outline-none">
                            <i class="far fa-bell"></i>
                            @if ($notificationCount > 0)
                                <span class="absolute -right-0.5 -top-0.5 inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-red-500 px-1 text-[11px] font-semibold leading-none text-white">
                                    {{ min($notificationCount, 99) }}
                                </span>
                            @endif
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <div class="w-[calc(100vw-2rem)] max-w-sm">
                            <div class="border-b border-gray-100 px-4 py-3">
                                <p class="text-sm font-semibold text-gray-700">{{ $notificationCount }} alerta(s) activas</p>
                            </div>

                            <div class="max-h-80 overflow-y-auto py-2">
                                @forelse ($notifications as $notification)
                                    <a href="{{ $notification['url'] ?? '#' }}" class="flex items-start gap-3 px-4 py-3 text-sm text-gray-700 transition hover:bg-gray-50">
                                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl {{ $toneClasses[$notification['tone'] ?? 'primary'] ?? $toneClasses['primary'] }}">
                                            <i class="{{ $notification['icon'] ?? 'fas fa-bell' }}"></i>
                                        </span>
                                        <span class="min-w-0 flex-1">
                                            <span class="block font-semibold text-gray-900">{{ $notification['title'] ?? 'Notificacion' }}</span>
                                            <span class="block text-xs text-gray-500">{{ $notification['message'] ?? '' }}</span>
                                        </span>
                                    </a>
                                @empty
                                    <div class="px-4 py-5 text-sm text-gray-500">Sin alertas nuevas por ahora.</div>
                                @endforelse
                            </div>
                        </div>
                    </x-slot>
                </x-dropdown>

                <button @click="open = ! open" class="inline-flex items-center justify-center rounded-md p-2 text-gray-400 transition duration-150 ease-in-out hover:bg-gray-100 hover:text-gray-500 focus:bg-gray-100 focus:text-gray-500 focus:outline-none">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Responsive Navigation Menu -->
    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden">
        <div class="pt-2 pb-3 space-y-1">
            <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                {{ __('Dashboard') }}
            </x-responsive-nav-link>
        </div>

        <!-- Responsive Settings Options -->
        <div class="pt-4 pb-1 border-t border-gray-200">
            <div class="px-4">
                <div class="font-medium text-base text-gray-800">{{ Auth::user()->name }}</div>
                <div class="font-medium text-sm text-gray-500">{{ Auth::user()->email }}</div>
            </div>

            <div class="mt-3 space-y-1">
                <x-responsive-nav-link :href="route('profile.edit')">
                    {{ __('Profile') }}
                </x-responsive-nav-link>

                <!-- Authentication -->
                <form method="POST" action="{{ route('logout') }}">
                    @csrf

                    <x-responsive-nav-link :href="route('logout')"
                            onclick="event.preventDefault();
                                        this.closest('form').submit();">
                        {{ __('Log Out') }}
                    </x-responsive-nav-link>
                </form>
            </div>
        </div>
    </div>
</nav>
