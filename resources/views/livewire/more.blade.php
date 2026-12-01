<x-screen :title="__('ui.more')" :subtitle="__('ui.more_subtitle')">
    <div class="space-y-5">
        <section>
            <h2 class="mb-3 font-semibold">{{ __('ui.more_games') }}</h2>
            <div class="grid grid-cols-2 gap-3">
                <a href="{{ route('sudoku') }}" class="card-3d flex items-center gap-3 rounded-2xl bg-white p-4 text-sm font-medium text-dark"><x-icon name="sudoku" class="size-5 shrink-0 text-nav" />{{ __('ui.sudoku') }}</a>
            </div>
        </section>
        <section>
            <h2 class="mb-3 font-semibold">{{ __('ui.more_communication') }}</h2>
            <div class="grid grid-cols-2 gap-3">
                <a href="{{ route('chat') }}" wire:navigate class="card-3d flex items-center gap-3 rounded-2xl bg-white p-4 text-sm font-medium text-dark"><x-icon name="chat" class="size-5 shrink-0 text-nav" />{{ __('ui.chat') }}</a>
            </div>
        </section>
        <section>
            <h2 class="mb-3 font-semibold">{{ __('ui.more_management') }}</h2>
            <div class="grid grid-cols-2 gap-3">
                <a href="{{ route('categories') }}" wire:navigate class="card-3d flex items-center gap-3 rounded-2xl bg-white p-4 text-sm font-medium text-dark"><x-icon name="category" class="size-5 shrink-0 text-nav" />{{ __('ui.categories') }}</a>
                @if (auth()->id() === 1)
                    <a href="{{ route('admin.users') }}" wire:navigate class="card-3d flex items-center gap-3 rounded-2xl bg-white p-4 text-sm font-medium text-dark"><x-icon name="users" class="size-5 shrink-0 text-nav" />{{ __('ui.admin_management_short') }}</a>
                @endif
            </div>
        </section>
    </div>
</x-screen>
