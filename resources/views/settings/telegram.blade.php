@extends('layouts.app')
@section('title','Setting Telegram Bot')
@section('content')

@if(session('ok'))
    <div class="mb-3 text-green-300">{{ session('ok') }}</div>
@endif

<div class="space-y-6">
    <!-- Primary Bot Settings -->
    <div class="card">
        <div class="card-header flex items-center justify-between p-4 border-b border-[var(--line)]">
            <h2 class="text-lg font-semibold">Primary Bot Settings</h2>
        </div>
        <form method="POST" class="p-4 space-y-4">
            @csrf
            <div>
                <label class="block text-sm font-medium mb-1">Primary Bot Token</label>
                <input name="token" class="form-input w-full" value="{{ old('token', $token) }}" 
                       placeholder="Enter your primary bot token">
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Default Chat IDs</label>
                <input name="chat_ids" class="form-input w-full" value="{{ old('chat_ids', $chat) }}"
                       placeholder="Enter chat IDs separated by commas">
                <p class="mt-1 text-sm text-[var(--muted)]">These chat IDs will receive all notifications</p>
            </div>
            <button type="submit" class="m-btn m-btn-primary">Save Primary Bot</button>
        </form>
    </div>

    <!-- Additional Bots -->
    <div class="card" x-data="additionalBots">
        <div class="card-header flex items-center justify-between p-4 border-b border-[var(--line)]">
            <h2 class="text-lg font-semibold">Additional Bots</h2>
            <button @click="bots.push({token:'', name:'', chat_ids:''})" 
                    class="m-btn m-btn-outline">
                Add Bot
            </button>
        </div>
        
        <form method="POST" action="{{ route('settings.telegram.additional') }}" class="p-4 space-y-4">
            @csrf
            <template x-for="(bot, index) in bots" :key="index">
                <div class="card bg-[var(--panel-hover)] p-4 space-y-3">
                    <div class="flex justify-between items-center">
                        <h3 class="font-medium">Bot #<span x-text="index + 1"></span></h3>
                        <button type="button" @click="bots.splice(index, 1)" 
                                class="text-red-400 hover:text-red-300">Remove</button>
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium mb-1">Bot Name</label>
                            <input type="text" x-model="bot.name" :name="'bots['+index+'][name]'" 
                                   class="form-input w-full" placeholder="Enter bot name">
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1">Bot Token</label>
                            <input type="text" x-model="bot.token" :name="'bots['+index+'][token]'" 
                                   class="form-input w-full" placeholder="Enter bot token">
                        </div>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium mb-1">Specific Chat IDs</label>
                        <input type="text" x-model="bot.chat_ids" :name="'bots['+index+'][chat_ids]'" 
                               class="form-input w-full" placeholder="Enter chat IDs (comma separated)">
                        <p class="mt-1 text-sm text-[var(--muted)]">Leave empty to use default chat IDs</p>
                    </div>
                </div>
            </template>

            <div x-show="bots.length > 0" class="flex justify-end">
                <button type="submit" class="m-btn m-btn-primary">Save Additional Bots</button>
            </div>
        </form>
    </div>

    <!-- Testing Section -->
    <div class="card">
        <div class="card-header p-4 border-b border-[var(--line)]">
            <h2 class="text-lg font-semibold">Test Notifications</h2>
        </div>
        <form method="POST" action="{{ route('settings.telegram.test') }}" class="p-4">
            @csrf
            <div class="flex gap-4">
                <input type="text" name="test_message" class="form-input flex-1" 
                       placeholder="Enter a test message">
                <button type="submit" class="m-btn m-btn-primary">Send Test</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('additionalBots', () => ({
            bots: JSON.parse('{!! addslashes(json_encode($additionalBots ?? [])) !!}')
        }));
    });
</script>
@endpush

@endsection
