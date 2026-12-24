@php($rp = fn($n) => 'IDR ' . number_format($n, 0, ',', '.'))
<div
    x-on:edit-transaction.window="document.getElementById('transaction-form')?.scrollIntoView({ behavior: 'smooth', block: 'start' })">
    <x-layout.screen :title="__('ui.transactions')">
        <div class="space-y-6">
            <script type="application/json" id="offline-finance-data">{!! $offlineDataJson !!}</script>
            @include('livewire.transactions.partials.transaction-form')

            <div id="offline-pending-list" aria-live="polite" hidden class="space-y-2"></div>

            @include('livewire.transactions.partials.transaction-history')
        </div>
    </x-layout.screen>
</div>
