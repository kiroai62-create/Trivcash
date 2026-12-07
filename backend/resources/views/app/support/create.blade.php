<x-layouts.app title="New support ticket">
    <x-ui.page-header title="New support ticket" />
    <form method="POST" action="{{ route('app.support.store') }}" class="card card-pad max-w-2xl space-y-5">
        @csrf
        <x-ui.field name="category" label="Category" type="select" required>@foreach($categories as $c)<option value="{{ $c }}" @selected(old('category') === $c)>{{ ucfirst($c) }}</option>@endforeach</x-ui.field>
        <div data-show-when="category" data-show-value="payment,billing"><x-ui.alert type="info">Payment and billing tickets are prioritised. {{ config('trivcash.support.payment_response_time_text') }}</x-ui.alert></div>
        <x-ui.field name="subject" label="Subject" required maxlength="160" />
        <x-ui.field name="body" label="Describe the issue" type="textarea" rows="6" required maxlength="5000" hint="Include the card or programme name and what you expected. Never include card numbers, CVV, OTP or passwords." />
        <div class="flex gap-2"><button class="btn btn-primary">Submit ticket</button><a href="{{ route('app.support.index') }}" class="btn btn-ghost">Cancel</a></div>
    </form>
</x-layouts.app>
