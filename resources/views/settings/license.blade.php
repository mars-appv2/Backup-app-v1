<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">
            License Management
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
            <div class="overflow-hidden bg-white shadow-xl sm:rounded-lg">
                <div class="p-6">
                    
                    @if(session('ok'))
                    <div class="p-4 mb-4 text-green-700 bg-green-100 rounded">
                        {{ session('ok') }}
                    </div>
                    @endif

                    @if(session('error'))
                    <div class="p-4 mb-4 text-red-700 bg-red-100 rounded">
                        {{ session('error') }}
                    </div>
                    @endif

                    <!-- License Status -->
                    <div class="p-4 mb-6 bg-gray-50 rounded-lg">
                        <h3 class="text-lg font-medium text-gray-900">License Status</h3>
                        <div class="mt-4 space-y-2">
                            <div class="flex justify-between">
                                <span class="text-gray-600">Serial Number:</span>
                                <span class="font-mono">{{ $license['serial_number'] ?? 'Not Activated' }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-600">Company Name:</span>
                                <span>{{ $license['company_name'] ?? 'N/A' }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-600">Valid Until:</span>
                                <span>{{ $license['valid_until'] ? date('d M Y', strtotime($license['valid_until'])) : 'N/A' }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-600">Status:</span>
                                <span class="{{ $license['is_active'] ? 'text-green-600' : 'text-red-600' }}">
                                    {{ $license['is_active'] ? 'Active' : 'Inactive' }}
                                </span>
                            </div>
                            @if($license['features'])
                            <div class="flex justify-between">
                                <span class="text-gray-600">Features:</span>
                                <span>
                                    @foreach($license['features'] as $feature)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800 mr-1">
                                            {{ ucfirst($feature) }}
                                        </span>
                                    @endforeach
                                </span>
                            </div>
                            @endif
                        </div>
                    </div>

                    <!-- Activate License Form -->
                    <form action="{{ route('settings.license.activate') }}" method="POST">
                        @csrf
                        <div class="grid grid-cols-1 gap-6">
                            <div>
                                <label for="serial_number" class="block text-sm font-medium text-gray-700">
                                    Serial Number*
                                </label>
                                <input type="text" name="serial_number" id="serial_number" 
                                    class="block w-full mt-1 border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm"
                                    required>
                            </div>

                            <div>
                                <label for="company_name" class="block text-sm font-medium text-gray-700">
                                    Company Name*
                                </label>
                                <input type="text" name="company_name" id="company_name" 
                                    class="block w-full mt-1 border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm"
                                    required>
                            </div>
                        </div>

                        <div class="mt-4">
                            <button type="submit" class="inline-flex justify-center px-4 py-2 text-sm font-medium text-white bg-indigo-600 border border-transparent rounded-md shadow-sm hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                                Activate License
                            </button>
                        </div>
                    </form>

                    <!-- Information Box -->
                    <div class="p-4 mt-8 bg-blue-50 rounded-lg">
                        <div class="flex">
                            <div class="flex-shrink-0">
                                <svg class="w-5 h-5 text-blue-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                                </svg>
                            </div>
                            <div class="ml-3">
                                <h3 class="text-sm font-medium text-blue-800">
                                    Need a license?
                                </h3>
                                <div class="mt-2 text-sm text-blue-700">
                                    <p>Contact our sales team for licensing options:</p>
                                    <ul class="pl-5 mt-2 list-disc">
                                        <li>Email: sales@yourcompany.com</li>
                                        <li>Phone: +1234567890</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        // Check license status every 24 hours
        function checkLicense() {
            fetch('{{ route("settings.license.check") }}')
                .then(response => response.json())
                .then(data => {
                    if (data.status !== 'valid') {
                        alert('License Status: ' + data.message);
                    }
                });
        }

        // Run on page load and set interval
        checkLicense();
        setInterval(checkLicense, 24 * 60 * 60 * 1000);
    </script>
    @endpush
</x-app-layout>