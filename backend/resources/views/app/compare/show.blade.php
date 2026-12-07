<x-layouts.app title="Comparison result">
    <x-ui.page-header title="Comparison result" :subtitle="'Saved '.$comparison->created_at->timezone('Asia/Kolkata')->format('j M Y, H:i').' IST. Rules may have changed since.'">
        <x-slot:actions><a href="{{ route('app.compare.index') }}" class="btn btn-secondary"><x-icon name="refresh" class="size-4" />New comparison</a></x-slot:actions>
    </x-ui.page-header>
    @include('partials.comparison-result', ['result' => $result])
</x-layouts.app>
