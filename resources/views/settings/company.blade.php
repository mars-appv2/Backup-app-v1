<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">
            Company Settings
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

                    <!-- Company Profile Form -->
                    <form action="{{ route('settings.company.save') }}" method="POST" class="mb-8">
                        @csrf
                        <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                            <div>
                                <label for="company_name" class="block text-sm font-medium text-gray-700">
                                    Company Name*
                                </label>
                                <input type="text" name="company_name" id="company_name" 
                                    value="{{ $settings['company_name'] }}"
                                    class="block w-full mt-1 border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm"
                                    required>
                            </div>

                            <div>
                                <label for="phone" class="block text-sm font-medium text-gray-700">
                                    Phone Number
                                </label>
                                <input type="text" name="phone" id="phone" 
                                    value="{{ $settings['phone'] }}"
                                    class="block w-full mt-1 border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
                            </div>

                            <div>
                                <label for="email" class="block text-sm font-medium text-gray-700">
                                    Email
                                </label>
                                <input type="email" name="email" id="email" 
                                    value="{{ $settings['email'] }}"
                                    class="block w-full mt-1 border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
                            </div>

                            <div>
                                <label for="website" class="block text-sm font-medium text-gray-700">
                                    Website
                                </label>
                                <input type="url" name="website" id="website" 
                                    value="{{ $settings['website'] }}"
                                    class="block w-full mt-1 border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
                            </div>

                            <div class="col-span-2">
                                <label for="address" class="block text-sm font-medium text-gray-700">
                                    Address
                                </label>
                                <textarea name="address" id="address" rows="3" 
                                    class="block w-full mt-1 border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">{{ $settings['address'] }}</textarea>
                            </div>
                        </div>

                        <div class="mt-4">
                            <button type="submit" class="inline-flex justify-center px-4 py-2 text-sm font-medium text-white bg-indigo-600 border border-transparent rounded-md shadow-sm hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                                Save Changes
                            </button>
                        </div>
                    </form>

                    <!-- Company Logo Form -->
                    <div class="pt-8 mt-8 border-t border-gray-200">
                        <h3 class="text-lg font-medium leading-6 text-gray-900">Company Logo</h3>
                        
                        @if($settings['logo_url'])
                        <div class="mt-4">
                            <img src="{{ Storage::url($settings['logo_url']) }}" 
                                alt="Company Logo" 
                                class="h-20">
                        </div>
                        @endif

                        <form action="{{ route('settings.company.logo') }}" method="POST" enctype="multipart/form-data" class="mt-4">
                            @csrf
                            <div>
                                <label for="logo" class="block text-sm font-medium text-gray-700">
                                    Upload New Logo
                                </label>
                                <div class="flex mt-1">
                                    <input type="file" name="logo" id="logo" 
                                        accept="image/png,image/jpeg,image/jpg"
                                        class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-medium file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                                    <button type="submit" class="inline-flex justify-center px-4 py-2 ml-3 text-sm font-medium text-white bg-indigo-600 border border-transparent rounded-md shadow-sm hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                                        Upload
                                    </button>
                                </div>
                                <p class="mt-2 text-sm text-gray-500">
                                    PNG, JPG or JPEG (MAX. 2MB)
                                </p>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>