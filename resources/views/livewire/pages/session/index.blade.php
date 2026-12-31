<div>
    <x-slot name="breadcrumb">
        <livewire:nawasara-ui.shared-components.breadcrumb
            :items="[['label' => 'WiFi Publik', 'url' => '#'], ['label' => 'Sesi Login']]" />
    </x-slot>

    <x-nawasara-ui::page.container>
        <livewire:nawasara-wifi.session.section.stats />
        <livewire:nawasara-wifi.session.section.table />
    </x-nawasara-ui::page.container>
</div>
