<?php

namespace Nawasara\Wifi\Livewire\Session;

use Livewire\Component;

/**
 * Halaman Sesi Login: siapa yang masuk WiFi publik lewat akun Google warga.
 *
 * Kerangka saja; ringkasan dan tabel adalah komponen sendiri (AGENTS §1b).
 */
class Index extends Component
{
    public function render()
    {
        return view('nawasara-wifi::livewire.pages.session.index')
            ->layout('nawasara-ui::components.layouts.app');
    }
}
