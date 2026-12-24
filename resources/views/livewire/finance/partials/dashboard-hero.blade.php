        <div class="relative min-h-[320px] px-5 pb-12 pt-24">
            <x-mascot.cat id="dashboard-cat" :interactive="true"
                :sound="asset('app/sound/mascot/cat001.mp3')"
                class="absolute -top-1 right-5 z-10 h-36 w-auto cursor-pointer touch-manipulation sm:right-10 sm:h-40" />
            <div class="wallet-balance-card card-3d rounded-[26px] bg-white p-5 text-dark shadow-xl">
                <p class="text-sm text-nav/65">{{ __('ui.total_balance') }}</p>
                <p data-balance-value data-fit-amount class="mt-1 text-3xl font-bold tracking-tight text-nav">
                    {{ $rp($totalBalance) }}</p>
                <div class="mt-4 grid grid-cols-2 gap-4 border-t border-dark/10 pt-3 text-sm">
                    <div class="min-w-0">
                        <p class="text-nav/60">{{ __('ui.income') }}</p>
                        <p data-balance-value data-fit-amount class="font-semibold text-emerald-700">
                            {{ $rp($income) }}</p>
                    </div>
                    <div class="min-w-0">
                        <p class="text-nav/60">{{ __('ui.expense') }}</p>
                        <p data-balance-value data-fit-amount class="font-semibold text-rose-600">{{ $rp($expense) }}
                        </p>
                    </div>
                </div>
            </div>
        </div>
