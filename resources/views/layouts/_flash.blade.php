@if (session()->has('error') || session()->has('status'))
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6">
        @foreach (['error' => 'error', 'status' => 'success'] as $key => $type)
            @if (session()->has($key))
                <x-alert :type="$type" :data-flash="$key">{{ session($key) }}</x-alert>
            @endif
        @endforeach
    </div>
@endif
