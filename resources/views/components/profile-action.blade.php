@props(['icon'])

<button type="button" {{ $attributes->class(['profile-action']) }}>
    <span class="profile-action-icon"><x-icon :name="$icon" class="size-6" /></span>
    <span class="profile-action-label user-text-color-control">{{ $slot }}</span>
</button>
