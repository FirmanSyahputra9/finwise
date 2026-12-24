@php($rp = fn($n) => 'IDR ' . number_format($n, 0, ',', '.'))
<x-layout.screen variant="wallet">
    <script type="application/json" id="offline-finance-data">{!! $offlineDataJson !!}</script>
    <x-slot:header>
        <div class="wallet-header-row flex min-h-7 items-center justify-between gap-2">
            <div class="flex min-w-0 items-center gap-3">
                <a href="{{ route('profile') }}" wire:navigate aria-label="{{ __('ui.profile') }}"
                    class="grid size-7 shrink-0 place-items-center overflow-hidden rounded-full bg-white/20 text-xs font-semibold text-white ring-2 ring-white/50">
                    @if (auth()->user()->profile_photo_path)
                        <img src="{{ route('profile.photo.show', ['path' => auth()->user()->profile_photo_path]) }}"
                            alt="" class="h-full w-full object-cover">
                    @else
                        {{ auth()->user()->initials() }}
                    @endif
                </a>
                <div class="min-w-0 text-left text-white">
                    <p data-balance-value data-fit-amount
                        class="truncate user-text-color-control text-base font-bold leading-tight tracking-tight">
                        {{ $rp($totalBalance) }}</p>
                </div>
            </div>
            <div class="flex shrink-0 items-center gap-2">
                <x-finance.balance-visibility-toggle />
                <livewire:notifications-menu :key="'dashboard-notifications'" />
            </div>
        </div>
    </x-slot:header>
    <x-slot:top>
        @include('livewire.finance.partials.dashboard-hero')

    </x-slot:top>

    <div class="space-y-6">

        <section>
            <h2 class="mb-3 font-semibold">{{ __('ui.quick_access') }}</h2>
            <div class="grid grid-cols-2 gap-3">
                <x-menu.link href="{{ route('chat') }}" wire:navigate><x-icon name="chat"
                        class="size-5 text-nav" />{{ __('ui.chat') }}</x-menu.link>
                <x-menu.link href="{{ route('categories') }}" wire:navigate><x-icon name="category"
                        class="size-5 text-nav" />{{ __('ui.categories') }}</x-menu.link>
                <x-menu.link href="{{ route('profile', ['section' => 'appearance']) }}" wire:navigate><x-icon
                        name="setting"
                        class="size-5 shrink-0 text-nav" />{{ __('ui.appearance_settings') }}</x-menu.link>
                <x-menu.link href="{{ route('more') }}" wire:navigate><x-icon name="more"
                        class="size-5 text-nav" />{{ __('ui.more') }}</x-menu.link>
            </div>
        </section>

        @include('livewire.finance.partials.maganghub-attendance')
        <livewire:account-manager />

        <section>
            <h2 class="mb-2 font-semibold">{{ __('ui.monthly_budget') }}</h2>
            @if ($monthlyBudget)
                <div class="card-3d dashboard-budget-card mb-4 rounded-2xl p-4">
                    <div class="flex justify-between gap-2 text-sm"><span>{{ __('ui.budget_total') }}</span><strong
                            data-balance-value data-fit-amount
                            class="max-w-[60%] text-right">{{ $rp($monthlyBudget) }}</strong></div>
                    <p data-fit-amount class="mt-1 text-xs">{{ __('ui.spent') }} <span data-balance-value>{{ $rp($expense) }}</span></p>
                    <p data-fit-amount class="mt-1 text-xs">{{ __('ui.remaining_budget') }}
                        <span data-balance-value>{{ $rp($monthlyBudget - $expense) }}</span>
                    </p>
                </div>
            @endif
            @forelse ($budgets as $budget)
                @php($spent = $budget->spent())
                @php($pct = $budget->amount > 0 ? min(100, round(($spent / $budget->amount) * 100)) : 0)
                <div class="mb-3">
                    <div class="flex justify-between text-sm">
                        <span>{{ $budget->category->name }}</span>
                        <span data-fit-amount class="max-w-[58%] text-right"><span
                                data-balance-value>{{ $rp($spent) }}</span> /
                            <span data-balance-value>{{ $rp($budget->amount) }}</span></span>
                    </div>
                    <div class="h-2 rounded bg-gray-200">
                        <div class="h-2 rounded {{ $pct >= 100 ? 'bg-red-500' : 'bg-emerald-500' }}"
                            style="width: {{ $pct }}%"></div>
                    </div>
                </div>
            @empty
                <p class="text-sm text-nav/60">{{ __('ui.no_budget') }}</p>
            @endforelse
        </section>

        <section>
            <div class="mb-2 flex justify-between">
                <h2 class="font-semibold">{{ __('ui.latest_transactions') }}</h2>
                <a href="{{ route('transactions') }}" wire:navigate
                    class="text-sm text-emerald-600">{{ __('ui.see_all') }}</a>
            </div>
            <ul class="card-3d divide-y divide-dark/10 rounded-2xl bg-white/70">
                @forelse ($recent as $t)
                    <li class="flex justify-between p-3 text-sm">
                        <div>
                            <p class="user-text-color-control font-medium">
                                {{ $t->category?->name ?? $t->type->label() }}</p>
                            <p class="text-gray-500"><x-ui.date-label :date="$t->date" /> · {{ $t->account->name }}</p>
                        </div>
                        <p data-fit-amount
                            class="max-w-[48%] text-right {{ $t->type->value === 'income' ? 'text-emerald-600' : 'text-red-500' }}">
                            <span
                                data-balance-value>{{ $t->type->value === 'income' ? '+' : '-' }}{{ $rp($t->amount) }}</span>
                        </p>
                    </li>
                @empty
                    <li class="p-3 text-sm text-dark/60">{{ __('ui.no_transactions') }}</li>
                @endforelse
            </ul>
            <a href="{{ route('transactions') }}" wire:navigate aria-label="{{ __('ui.add_transaction') }}"
                class="btn mt-4 flex items-center justify-center gap-2"><x-icon name="plus"
                    class="size-4" />{{ __('ui.transactions') }}</a>
        </section>
    </div>
</x-layout.screen>
