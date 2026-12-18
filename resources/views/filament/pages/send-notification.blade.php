{{--
  版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
  商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
--}}
<x-filament-panels::page>
    <form wire:submit="send">
        {{ $this->form }}

        <div class="flex justify-end mt-6">
            <x-filament::button type="submit" icon="heroicon-o-paper-airplane">
                {{ __('Send Announcement') }}
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
