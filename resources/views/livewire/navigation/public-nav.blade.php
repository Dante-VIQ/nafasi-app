{{-- resources/views/livewire/navigation/public-nav.blade.php --}}
<nav x-data="{ sidebarOpen: false }" @keydown.window.escape="sidebarOpen = false" class="relative">
    {{-- Mobile Backdrop --}}
    <div x-show="sidebarOpen" x-transition:enter="transition-opacity ease-linear duration-300"
        x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
        x-transition:leave="transition-opacity ease-linear duration-300" x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0" @click="sidebarOpen = false" x-cloak
        class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm z-40 lg:hidden"></div>

    {{-- Mobile Toggle Button --}}
    <div class="lg:hidden fixed top-3 left-4 z-30">
        <button @click="sidebarOpen = true" type="button"
            class="p-2 rounded-lg bg-white border border-gray-200 text-gray-600 hover:text-gray-900 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-blue-500 shadow-sm"
            aria-label="Open sidebar">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
        </button>
    </div>

    {{-- Sidebar Container --}}
    <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
        class="fixed top-0 left-0 z-50 h-screen w-72 bg-white border-r border-gray-200 transition-transform duration-300 ease-in-out lg:translate-x-0 lg:static lg:z-auto lg:h-screen lg:w-64 lg:shrink-0 flex flex-col shadow-sm">
        {{-- Header / Logo --}}
        <div class="flex items-center justify-between px-5 h-16 border-b border-gray-100 shrink-0">
            <a href="{{ route('home') }}" class="flex items-center space-x-3 group">
                <x-application-logo class="h-8 w-auto transition-transform group-hover:scale-105" />
                <span class="text-xl font-bold tracking-tight text-gray-900">Nafasi</span>
            </a>

            <button @click="sidebarOpen = false"
                class="lg:hidden text-gray-400 hover:text-gray-600 p-1 rounded-md hover:bg-gray-100"
                aria-label="Close sidebar">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        {{-- Scrollable Nav Container --}}
        <div class="flex-1 overflow-y-auto px-3 py-4 space-y-6 scrollbar-thin scrollbar-thumb-gray-200">
            {{-- Public --}}
            <div>
                <h3 class="px-3 text-xs font-semibold text-gray-400 uppercase tracking-wider">Public</h3>
                <div class="mt-2 space-y-1">
                    @php
                        $publicLinks = [
                            ['route' => 'home', 'label' => 'Find Help', 'icon' => '🏠'],
                            ['route' => 'about', 'label' => 'About', 'icon' => 'ℹ️'],
                            ['route' => 'search', 'label' => 'Search', 'icon' => '🔍'],
                        ];
                    @endphp
                    @foreach($publicLinks as $link)
                        @php $active = request()->routeIs($link['route']); @endphp
                        <a href="{{ route($link['route']) }}"
                            class="flex items-center gap-3 px-3 py-2 text-sm font-medium rounded-lg transition-colors {{ $active ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-gray-700 hover:bg-gray-100 hover:text-gray-900' }}"
                            @if($active) aria-current="page" @endif>
                            <span class="text-base">{{ $link['icon'] }}</span>
                            <span>{{ $link['label'] }}</span>
                        </a>
                    @endforeach
                </div>
            </div>

            @auth
                @php
                    $user = auth()->user();
                @endphp

                {{-- Helper Macro Function Alternative via PHP Loop --}}
                @php
                    $renderLinks = function ($items) {
                        foreach ($items as $item) {
                            $active = request()->is(ltrim($item['url'], '/'));
                            $class = $active
                                ? 'flex items-center gap-3 px-3 py-2 text-sm font-semibold rounded-lg bg-blue-50 text-blue-700 transition-colors'
                                : 'flex items-center gap-3 px-3 py-2 text-sm font-medium rounded-lg text-gray-700 hover:bg-gray-100 hover:text-gray-900 transition-colors';

                            $aria = $active ? 'aria-current="page"' : '';
                            echo "<a href=\"{$item['url']}\" class=\"{$class}\" {$aria}>
                                        <span class=\"text-base\">{$item['icon']}</span>
                                        <span>{$item['label']}</span>
                                        </a>";
                        }
                    };
                @endphp

                {{-- Facility Staff --}}
                @if($user->isFacilityStaff())
                    <div>
                        <h3 class="px-3 text-xs font-semibold text-gray-400 uppercase tracking-wider">Facility</h3>
                        <div class="mt-2 space-y-1">
                            @php
                                $renderLinks([
                                    ['url' => '/facility/dashboard', 'label' => 'Dashboard', 'icon' => '🏥'],
                                    ['url' => '/facility/live', 'label' => 'Live View', 'icon' => '🔴'],
                                    ['url' => '/facility/bookings', 'label' => 'Bookings', 'icon' => '📅'],
                                    ['url' => '/facility/patients', 'label' => 'Patients', 'icon' => '👥'],
                                    ['url' => '/facility/referrals', 'label' => 'Referrals', 'icon' => '🔄'],
                                    ['url' => '/facility/analytics', 'label' => 'Analytics', 'icon' => '📊'],
                                    ['url' => '/facility/ratings', 'label' => 'Ratings', 'icon' => '⭐'],
                                    ['url' => '/facility/inventory', 'label' => 'Inventory', 'icon' => '📦'],
                                ]);
                            @endphp
                        </div>
                    </div>
                @endif

                {{-- Coordinator --}}
                @if($user->isCoordinator())
                    <div>
                        <h3 class="px-3 text-xs font-semibold text-gray-400 uppercase tracking-wider">Coordinator</h3>
                        <div class="mt-2 space-y-1">
                            @php
                                $renderLinks([
                                    ['url' => '/coordinator/dashboard', 'label' => 'Dashboard', 'icon' => '📋'],
                                    ['url' => '/coordinator/verify-outcomes', 'label' => 'Verify AI', 'icon' => '✅'],
                                    ['url' => '/coordinator/escalations', 'label' => 'Escalations', 'icon' => '⚡'],
                                    ['url' => '/coordinator/dispatch-center', 'label' => 'Dispatch Center', 'icon' => '🚨'],
                                    ['url' => '/coordinator/sessions', 'label' => 'Live Sessions', 'icon' => '⏳'],
                                ]);
                            @endphp
                        </div>
                    </div>
                @endif

                {{-- Verification Partner --}}
                @if($user->isVerificationPartner() || $user->isPlatformAdmin())
                    <div>
                        <h3 class="px-3 text-xs font-semibold text-gray-400 uppercase tracking-wider">Verification</h3>
                        <div class="mt-2 space-y-1">
                            @php
                                $renderLinks([
                                    ['url' => '/verification/queue', 'label' => 'Review Queue', 'icon' => '🔍'],
                                ]);
                            @endphp
                        </div>
                    </div>
                @endif

                {{-- Tenant Admin --}}
                @if($user->isTenantAdmin())
                    <div>
                        <h3 class="px-3 text-xs font-semibold text-gray-400 uppercase tracking-wider">Tenant Admin</h3>
                        <div class="mt-2 space-y-1">
                            @php
                                $renderLinks([
                                    ['url' => '/tenant/dashboard', 'label' => 'Dashboard', 'icon' => '🏛️'],
                                    ['url' => '/tenant/live', 'label' => 'Live Activity', 'icon' => '🔴'],
                                    ['url' => '/tenant/facilities', 'label' => 'Facilities', 'icon' => '🏥'],
                                    ['url' => '/tenant/users', 'label' => 'Users', 'icon' => '👤'],
                                ]);
                            @endphp
                        </div>
                    </div>
                @endif

                {{-- Platform Admin --}}
                @if($user->isPlatformAdmin())
                    <div>
                        <h3 class="px-3 text-xs font-semibold text-gray-400 uppercase tracking-wider">Platform Admin</h3>
                        <div class="mt-2 space-y-1">
                            @php
                                $renderLinks([
                                    ['url' => '/platform/dashboard', 'label' => 'Platform', 'icon' => '🖥️'],
                                    ['url' => '/admin/ai-dashboard', 'label' => 'AI Dashboard', 'icon' => '🧠'],
                                    ['url' => '/admin/model-evaluation', 'label' => 'Model Evaluation', 'icon' => '📊'],
                                    ['url' => '/admin/regional-insights', 'label' => 'Regional Insights', 'icon' => '🌍'],
                                    ['url' => '/admin/referral-analytics', 'label' => 'Referral Analytics', 'icon' => '🔄'],
                                    ['url' => '/admin/early-warnings', 'label' => 'Early Warnings', 'icon' => '⚠️'],
                                    ['url' => '/admin/capacity-dashboard', 'label' => 'Capacity', 'icon' => '⚖️'],
                                    ['url' => '/admin/surge-alerts', 'label' => 'Surge Alerts', 'icon' => '⚠️'],
                                    ['url' => '/admin/helpline-notifications', 'label' => 'Helpline Alerts', 'icon' => '📞'],
                                    ['url' => '/admin/incident-command', 'label' => 'Incident Command', 'icon' => '🚨'],
                                    ['url' => '/admin/audit-logs', 'label' => 'Audit Logs', 'icon' => '📋'],
                                    ['url' => '/admin/training-data', 'label' => 'Training Data', 'icon' => '🔍'],
                                    ['url' => '/admin/billing', 'label' => 'Billing', 'icon' => '💰'],
                                    ['url' => '/admin/county-leaderboard', 'label' => 'County Rankings', 'icon' => '🏆'],
                                    ['url' => '/admin/data-export', 'label' => 'Data Export', 'icon' => '📦'],
                                    ['url' => '/admin/system-health', 'label' => 'System Health', 'icon' => '🔧'],
                                    ['url' => '/admin/incident-timeline', 'label' => 'Incident Timeline', 'icon' => '🕵️'],
                                    ['url' => '/admin/webhooks', 'label' => 'Webhooks', 'icon' => '🔗'],
                                    ['url' => '/admin/facility-rankings', 'label' => 'Facility Rankings', 'icon' => '🏆']
                                ]);
                            @endphp
                        </div>
                    </div>

                    <div>
                        <h3 class="px-3 text-xs font-semibold text-gray-400 uppercase tracking-wider">System</h3>
                        <div class="mt-2 space-y-1">
                            @php
                                $renderLinks([
                                    ['url' => '/platform/api-keys', 'label' => 'API Keys', 'icon' => '🔑'],
                                    ['url' => '/admin/backups', 'label' => 'Backups', 'icon' => '💾'],
                                ]);
                            @endphp
                        </div>
                    </div>
                @endif
            @endauth
        </div>

        {{-- Footer --}}
        <div class="border-t border-gray-100 p-3 shrink-0 bg-gray-50/50">
            @auth
                <div class="space-y-1">
                    <a href="{{ route('profile') }}"
                        class="flex items-center gap-3 px-3 py-2 text-sm font-medium text-gray-700 rounded-lg hover:bg-gray-100 transition-colors">
                        <span class="text-base">👤</span> Profile
                    </a>
                    <a href="{{ route('profile.security') }}"
                        class="flex items-center gap-3 px-3 py-2 text-sm font-medium text-gray-700 rounded-lg hover:bg-gray-100 transition-colors">
                        <span class="text-base">🔒</span> Security
                    </a>
                    <button wire:click="logout"
                        class="w-full flex items-center gap-3 px-3 py-2 text-sm font-medium text-red-600 rounded-lg hover:bg-red-50 transition-colors text-left">
                        <span class="text-base">🚪</span> Sign Out
                    </button>
                </div>
            @else
                <div class="space-y-2">
                    <a href="{{ route('login') }}"
                        class="block text-center text-sm font-medium text-gray-700 border border-gray-300 rounded-lg py-2 hover:bg-gray-50 transition-colors shadow-sm">
                        Sign In
                    </a>
                    <a href="{{ url('/tenant/facilities/register') }}"
                        class="block text-center text-sm font-medium text-white bg-blue-600 rounded-lg py-2 hover:bg-blue-700 transition-colors shadow-sm">
                        Get Started
                    </a>
                </div>
            @endauth
        </div>
    </aside>
</nav>