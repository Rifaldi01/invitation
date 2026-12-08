@props([
    'sidebar' => false,
])

@if($sidebar)
    <flux:sidebar.brand name="Satyainvite" {{ $attributes }}>
        <x-slot name="logo" class="flex aspect-square size-9 items-center justify-center rounded-full border border-[#C5A46D] bg-[#183B32] text-[#C5A46D]">
            <x-app-logo-icon class="size-5" />
        </x-slot>
    </flux:sidebar.brand>
@else
    <flux:brand name="Satyainvite" {{ $attributes }}>
        <x-slot name="logo" class="flex aspect-square size-9 items-center justify-center rounded-full border border-[#C5A46D] bg-[#183B32] text-[#C5A46D]">
            <x-app-logo-icon class="size-5" />
        </x-slot>
    </flux:brand>
@endif
