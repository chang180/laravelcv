<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;

new #[Layout('components.layouts.app', ['title' => '外觀'])] class extends Component {
    //
}; ?>

<x-settings.layout heading="外觀" subheading="只影響你在這個瀏覽器看到的畫面。">
    <flux:radio.group x-data x-model="$flux.appearance" aria-label="外觀">
        <flux:radio value="light" label="淺色" />
        <flux:radio value="dark" label="深色" />
        <flux:radio value="system" label="跟隨系統" />
    </flux:radio.group>
</x-settings.layout>
