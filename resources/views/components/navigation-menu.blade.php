<nav class="mt-5 flex-1 px-2 bg-white space-y-1">
    @foreach(config('menu') as $menuGroup)
        @php
            $hasPermission = false;
            foreach($menuGroup['items'] as $item) {
                if(auth()->user()->can($item['permission'])) {
                    $hasPermission = true;
                    break;
                }
            }
        @endphp

        @if($hasPermission)
            <div class="space-y-1">
                <!-- Group Label -->
                <h3 class="px-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">
                    {{ $menuGroup['group'] }}
                </h3>

                <!-- Group Items -->
                @foreach($menuGroup['items'] as $item)
                    @can($item['permission'])
                        <a href="{{ route($item['route']) }}" 
                            class="group flex items-center px-2 py-2 text-sm font-medium rounded-md {{ request()->routeIs($item['route']) ? 'bg-gray-100 text-gray-900' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">
                            @svg('heroicon-o-' . str_replace('heroicon-o-', '', $item['icon']), 'mr-3 flex-shrink-0 h-6 w-6 text-gray-400 group-hover:text-gray-500')
                            {{ $item['name'] }}
                        </a>
                    @endcan
                @endforeach
            </div>
        @endif
    @endforeach
</nav>