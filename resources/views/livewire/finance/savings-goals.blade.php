@php($rp = fn($n) => 'IDR ' . number_format($n, 0, ',', '.'))
<div x-data class="min-w-0 max-w-full overflow-x-clip">
    <x-layout.screen :title="__('ui.savings_goals')">
        <x-slot:top>
            <x-finance.summary :balance="$balance" :income="$income" :expense="$expense" margin="mt-7" />
        </x-slot:top>

        <div class="mb-5 flex items-center justify-between">
            <div>
                <h2 class="text-lg font-semibold text-ink">{{ __('ui.dreams') }}</h2>
                <p class="text-xs text-dark/60">{{ __('ui.savings_progress') }}</p>
            </div>
            <button type="button" wire:click="create"
                class="grid size-11 place-items-center rounded-full bg-main text-on-main"
                aria-label="{{ __('ui.create_goal') }}"><x-icon name="plus" class="size-6" /></button>
        </div>

        <div class="space-y-4">
            @forelse ($goals as $goal)
                @include('livewire.finance.partials.savings-goal-card')
            @empty
                <div class="rounded-[22px] bg-white/70 px-5 py-10 text-center">
                    <p class="text-4xl">◎</p>
                    <p class="mt-3 font-semibold text-ink">{{ __('ui.no_goals') }}</p>
                    <p class="mt-1 text-sm text-dark/60">{{ __('ui.dream_start') }}</p><button type="button"
                        wire:click="create" class="btn mt-5">{{ __('ui.first_goal') }}</button>
                </div>
            @endforelse
        </div>
    </x-layout.screen>

    @if ($formOpen)
        <x-ui.modal-backdrop wire:click.self="$set('formOpen', false)"
            x-on:keydown.escape.window="$wire.set('formOpen', false)">
            <form wire:submit="save" class="card-3d w-full max-w-[360px] rounded-[24px] bg-white p-6">
                <h2 class="text-center text-xl font-bold text-dark">
                    {{ $editingId ? __('ui.edit_goal') : __('ui.new_goal') }}</h2>
                <label class="label" for="goal-name">{{ __('ui.goal_name') }}</label><input id="goal-name"
                    type="text" wire:model="name" placeholder="{{ __('ui.goal_name') }}"
                    class="field user-text-color-control">
                @error('name')
                    <x-forms.error class="mt-1">{{ $message }}</x-forms.error>
                @enderror
                <label class="label" for="goal-amount">{{ __('ui.goal_amount') }}</label><x-forms.money-input
                    id="goal-amount" model="targetAmount" :value="$targetAmount" name="target_amount" placeholder="5,000,000"
                    class="field user-text-color-control" />
                @error('targetAmount')
                    <x-forms.error class="mt-1">{{ $message }}</x-forms.error>
                @enderror
                <label class="label" for="goal-date">{{ __('ui.deadline') }} <span
                        class="font-normal text-dark/50">{{ __('ui.optional') }}</span></label><input id="goal-date"
                    type="date" wire:model="targetDate" class="field user-text-color-control">
                @error('targetDate')
                    <x-forms.error class="mt-1">{{ $message }}</x-forms.error>
                @enderror
                <button type="submit" class="btn mt-6 inline-flex items-center justify-center gap-2 w-full"><span
                        wire:loading wire:target="save" class="app-spinner"></span>{{ __('ui.save_goal') }}</button>
                <button type="button" wire:click="$set('formOpen', false)"
                    class="user-text-color-control btn-soft mt-2 w-full">{{ __('ui.cancel') }}</button>
            </form>
        </x-ui.modal-backdrop>
    @endif
</div>
