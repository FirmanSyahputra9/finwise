<x-screen :title="__('ui.more')" :subtitle="__('ui.more_subtitle')">
    <div class="space-y-5"
        x-data="{
            launchCard: null,
            launchGame(event) {
                const link = event.currentTarget;
                if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || this.launchCard) return;
                event.preventDefault();
                const loaderStyle = window.finwiseAppearance?.read?.().gameLoaderStyle || '1';
                this.launchCard = {
                    name: link.dataset.gameName,
                    icon: link.dataset.gameIcon,
                    style: loaderStyle,
                    phase: 'intro',
                };
                const destination = new URL(link.href);
                destination.searchParams.set('game_launch', '1');
                destination.searchParams.set('game_icon', link.dataset.gameIcon);
                destination.searchParams.set('game_loader_style', loaderStyle);
                window.requestAnimationFrame(() => {
                    if (!this.launchCard) return;
                    window.setTimeout(() => {
                        if (!this.launchCard) return;
                        this.launchCard.phase = 'exit';
                        window.setTimeout(() => window.location.assign(destination.toString()), 250);
                    }, 2000);
                });
            }
        }">
        <section>
            <h2 class="mb-3 font-semibold">{{ __('ui.more_games') }}</h2>
            <div class="grid grid-cols-2 gap-3">
                <x-menu-link href="{{ route('sudoku') }}" data-game-name="{{ __('ui.sudoku') }}" data-game-icon="sudoku" x-on:click="launchGame($event)" class="min-w-0 gap-2"><x-icon name="sudoku" class="size-5 shrink-0 text-nav" /><span data-fit-amount data-game-title data-fit-min-size="10" class="block min-w-0 flex-1 whitespace-nowrap">{{ __('ui.sudoku') }}</span></x-menu-link>
                <x-menu-link href="{{ route('mario') }}" data-game-name="{{ __('ui.mario_game') }}" data-game-icon="mario" x-on:click="launchGame($event)" class="min-w-0 gap-2"><img src="{{ asset('games/super-mario/images/icon.png') }}" alt="" class="size-6 shrink-0 rounded-md object-contain"><span data-fit-amount data-game-title data-fit-min-size="10" class="block min-w-0 flex-1 whitespace-nowrap">{{ __('ui.mario_game') }}</span></x-menu-link>
                <x-menu-link href="{{ route('bloom') }}" data-game-name="{{ __('ui.bloom_game') }}" data-game-icon="bloom" x-on:click="launchGame($event)" class="min-w-0 gap-2"><x-icon name="bloom" class="size-5 shrink-0 text-nav" /><span data-fit-amount data-game-title data-fit-min-size="10" class="block min-w-0 flex-1 whitespace-nowrap">{{ __('ui.bloom_game') }}</span></x-menu-link>
                <x-menu-link href="{{ route('quiz') }}" data-game-name="{{ __('ui.quiz') }}" data-game-icon="quiz" x-on:click="launchGame($event)" class="relative min-w-0 gap-2"><x-icon name="quiz" class="size-6 shrink-0" /><span data-fit-amount data-game-title data-fit-min-size="10" class="block min-w-0 flex-1 whitespace-nowrap">{{ __('ui.quiz') }}</span>
                    @if ($unfinishedActiveRoomCount > 0)
                        <span data-room-unfinished-count="{{ $unfinishedActiveRoomCount }}" aria-hidden="true" class="absolute -right-1 -top-1 grid min-h-4 min-w-4 place-items-center rounded-full bg-red-600 px-1 text-[9px] font-bold text-white">{{ $unfinishedActiveRoomCount > 99 ? '99+' : $unfinishedActiveRoomCount }}</span>
                    @endif
                </x-menu-link>
            </div>
        </section>
        <section>
            <h2 class="mb-3 font-semibold">{{ __('ui.more_communication') }}</h2>
            <div class="grid grid-cols-2 gap-3">
                <x-menu-link href="{{ route('chat') }}" wire:navigate><x-icon name="chat" class="size-5 shrink-0 text-nav" />{{ __('ui.chat') }}</x-menu-link>
            </div>
        </section>
        <section>
            <h2 class="mb-3 font-semibold">{{ __('ui.app_releases_title') }}</h2>
            <div class="grid grid-cols-2 gap-3">
                <x-menu-link href="{{ route('updates') }}" wire:navigate><x-icon name="inbox" class="size-5 shrink-0 text-nav" />{{ __('ui.app_releases_title') }}</x-menu-link>
            </div>
        </section>
        <section>
            <h2 class="mb-3 font-semibold">{{ __('ui.more_management') }}</h2>
            <div class="grid grid-cols-2 gap-3">
                <x-menu-link href="{{ route('categories') }}" wire:navigate><x-icon name="category" class="size-5 shrink-0 text-nav" />{{ __('ui.categories') }}</x-menu-link>
                @if (auth()->id() === 1)
                    <x-menu-link href="{{ route('admin.users') }}" wire:navigate><x-icon name="users" class="size-5 shrink-0 text-nav" />{{ __('ui.admin_management_short') }}</x-menu-link>
                    <x-menu-link href="{{ route('admin.bloom') }}" wire:navigate>{{ __('ui.admin_bloom_title') }}</x-menu-link>
                    <x-menu-link href="{{ route('admin.database') }}" wire:navigate><x-icon name="database" class="size-5 shrink-0 text-nav" />{{ __('ui.admin_db_title') }}</x-menu-link>
                @endif
            </div>
        </section>
        <div x-cloak x-show="launchCard" x-transition.opacity.duration.150ms class="launch-game-overlay fixed inset-y-0 left-1/2 z-[100] w-full max-w-[430px] -translate-x-1/2 overflow-hidden" role="status" aria-live="polite">
            <div x-show="launchCard" x-bind:class="launchCard && launchCard.phase === 'exit' ? 'launch-game-icon-exit' : ''" class="launch-game-icon-flight">
                <div x-show="launchCard && launchCard.icon === 'sudoku'" class="game-launch-icon-tile grid size-full place-items-center rounded-[1.75rem] bg-mint text-dark shadow-xl shadow-black/20"><x-icon name="sudoku" class="size-12" /></div>
                <div x-show="launchCard && launchCard.icon === 'mario'" class="game-launch-icon-tile size-full overflow-hidden rounded-2xl bg-mint"><img src="{{ asset('games/super-mario/images/icon.png') }}" alt="" class="size-full object-cover"></div>
                <div x-show="launchCard && launchCard.icon === 'quiz'" class="game-launch-icon-tile grid size-full place-items-center rounded-[1.75rem] bg-mint text-dark shadow-xl shadow-black/20"><x-icon name="quiz" data-game-launch-symbol="quiz" class="size-12" /></div>
            </div>
            <p x-show="launchCard" x-bind:class="launchCard && launchCard.phase === 'exit' ? 'launch-game-title-exit' : ''" class="launch-game-title" x-text="launchCard ? launchCard.name : ''"></p>
        </div>
    </div>
</x-screen>
