<x-screen :title="__('ui.more')" :subtitle="__('ui.more_subtitle')">
    <div class="space-y-5"
        x-data="{
            launchCard: null,
            launchGame(event) {
                const link = event.currentTarget;
                if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || this.launchCard) return;
                event.preventDefault();
                this.launchCard = { name: link.dataset.gameName, icon: link.dataset.gameIcon };
                const destination = new URL(link.href);
                destination.searchParams.set('game_launch', '1');
                window.setTimeout(() => window.location.assign(destination), 700);
            }
        }">
        <section>
            <h2 class="mb-3 font-semibold">{{ __('ui.more_games') }}</h2>
            <div class="grid grid-cols-2 gap-3">
                <a href="{{ route('sudoku') }}" data-game-name="{{ __('ui.sudoku') }}" data-game-icon="sudoku" x-on:click="launchGame($event)" class="card-3d flex items-center gap-3 rounded-2xl bg-white p-4 text-sm font-medium text-dark"><x-icon name="sudoku" class="size-5 shrink-0 text-nav" />{{ __('ui.sudoku') }}</a>
                <a href="{{ route('mario') }}" data-game-name="{{ __('ui.mario_game') }}" data-game-icon="mario" x-on:click="launchGame($event)" class="card-3d flex min-w-0 items-center gap-2 rounded-2xl bg-white p-4 text-sm font-medium text-dark"><img src="{{ asset('games/super-mario/images/icon.png') }}" alt="" class="size-6 shrink-0 rounded-md object-contain"><span class="min-w-0 truncate whitespace-nowrap">{{ __('ui.mario_game') }}</span></a>
                <a href="{{ route('quiz') }}" data-game-name="{{ __('ui.quiz') }}" data-game-icon="quiz" x-on:click="launchGame($event)" class="card-3d flex items-center gap-3 rounded-2xl bg-white p-4 text-sm font-medium text-dark"><x-icon name="quiz" class="size-6 shrink-0" />{{ __('ui.quiz') }}</a>
            </div>
        </section>
        <section>
            <h2 class="mb-3 font-semibold">{{ __('ui.more_communication') }}</h2>
            <div class="grid grid-cols-2 gap-3">
                <a href="{{ route('chat') }}" wire:navigate class="card-3d flex items-center gap-3 rounded-2xl bg-white p-4 text-sm font-medium text-dark"><x-icon name="chat" class="size-5 shrink-0 text-nav" />{{ __('ui.chat') }}</a>
            </div>
        </section>
        <section>
            <h2 class="mb-3 font-semibold">{{ __('ui.app_releases_title') }}</h2>
            <div class="grid grid-cols-2 gap-3">
                <a href="{{ route('updates') }}" wire:navigate class="card-3d flex items-center gap-3 rounded-2xl bg-white p-4 text-sm font-medium text-dark"><x-icon name="inbox" class="size-5 shrink-0 text-nav" />{{ __('ui.app_releases_title') }}</a>
            </div>
        </section>
        <section>
            <h2 class="mb-3 font-semibold">{{ __('ui.more_management') }}</h2>
            <div class="grid grid-cols-2 gap-3">
                <a href="{{ route('categories') }}" wire:navigate class="card-3d flex items-center gap-3 rounded-2xl bg-white p-4 text-sm font-medium text-dark"><x-icon name="category" class="size-5 shrink-0 text-nav" />{{ __('ui.categories') }}</a>
                @if (auth()->id() === 1)
                    <a href="{{ route('admin.users') }}" wire:navigate class="card-3d flex items-center gap-3 rounded-2xl bg-white p-4 text-sm font-medium text-dark"><x-icon name="users" class="size-5 shrink-0 text-nav" />{{ __('ui.admin_management_short') }}</a>
                    <a href="{{ route('admin.database') }}" wire:navigate class="card-3d flex items-center gap-3 rounded-2xl bg-white p-4 text-sm font-medium text-dark"><x-icon name="database" class="size-5 shrink-0 text-nav" />{{ __('ui.admin_db_title') }}</a>
                @endif
            </div>
        </section>
        <div x-cloak x-show="launchCard" x-transition.opacity.duration.150ms class="fixed inset-y-0 left-1/2 z-[100] flex w-full max-w-[430px] -translate-x-1/2 items-center justify-center bg-[#071c22] p-6 text-white" role="status" aria-live="polite">
            <div class="flex flex-col items-center text-center" x-transition.scale.duration.200ms>
                <div x-show="launchCard && launchCard.icon === 'sudoku'" class="grid size-24 place-items-center rounded-[1.75rem] bg-mint text-dark shadow-xl shadow-black/20"><x-icon name="sudoku" class="size-12" /></div>
                <div x-show="launchCard && launchCard.icon === 'mario'" class="size-24 overflow-hidden rounded-[1.75rem] bg-mint shadow-xl shadow-black/20"><img src="{{ asset('games/super-mario/images/icon.png') }}" alt="" class="size-full object-cover"></div>
                <div x-show="launchCard && launchCard.icon === 'quiz'" class="grid size-24 place-items-center rounded-[1.75rem] bg-mint text-dark shadow-xl shadow-black/20"><x-icon name="quiz" class="size-12" /></div>
                <p class="mt-5 text-xl font-semibold tracking-wide" x-text="launchCard ? launchCard.name : ''"></p>
            </div>
        </div>
    </div>
</x-screen>
