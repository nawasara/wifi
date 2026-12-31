<?php

namespace Nawasara\Wifi\Livewire\Session\Section;

use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Nawasara\Wifi\Models\WifiSsoSession;

/**
 * Daftar login WiFi lewat SSO warga, terbaru di atas.
 *
 * Hanya baca. Tidak ada aksi ubah atau hapus: baris ini catatan pemakaian
 * yang dibuat sistem, bukan data yang diisi staf, jadi tidak ada salah
 * ketik yang perlu dibetulkan. Pembersihan data lama menyusul sebagai
 * prune terjadwal (README, Roadmap).
 *
 * Isinya data pribadi (email, perangkat), maka digerbang izin tersendiri
 * `wifi.session.view`, terpisah dari `wifi.point.view`.
 */
class Table extends Component
{
    use WithPagination;

    public const STATUS_OPTIONS = [
        WifiSsoSession::STATUS_PENDING => 'Menunggu router',
        WifiSsoSession::STATUS_DELIVERED => 'Diteruskan ke router',
        WifiSsoSession::STATUS_ACTIVE => 'Aktif',
    ];

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'router', except: '')]
    public string $routerFilter = '';

    #[Url(as: 'status', except: '')]
    public string $statusFilter = '';

    #[Computed]
    public function items()
    {
        Gate::authorize('wifi.session.view');

        return WifiSsoSession::query()
            ->when($this->search !== '', function ($q) {
                $term = '%'.$this->search.'%';
                $q->where(fn ($w) => $w
                    ->where('email', 'like', $term)
                    ->orWhere('name', 'like', $term)
                    ->orWhere('mac', 'like', $term));
            })
            ->when($this->routerFilter !== '', fn ($q) => $q->where('router', $this->routerFilter))
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->latest('id')
            ->paginate(20);
    }

    /**
     * Titik WiFi dari config, ditambah kunci router yang ada di data tetapi
     * sudah tidak ada di config, supaya baris lama tetap dapat disaring.
     *
     * @return array<string,string>
     */
    #[Computed]
    public function routerOptions(): array
    {
        Gate::authorize('wifi.session.view');

        $configured = (array) config('nawasara-wifi.sso.routers', []);
        $inData = WifiSsoSession::query()->distinct()->pluck('router')->all();

        $options = $configured;
        foreach ($inData as $key) {
            $options[$key] ??= $key;
        }

        return $options;
    }

    public function isFiltered(): bool
    {
        return $this->search !== '' || $this->routerFilter !== '' || $this->statusFilter !== '';
    }

    /** Saringan berubah: kembali ke halaman pertama. */
    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'routerFilter', 'statusFilter'], true)) {
            $this->resetPage();
        }
    }

    public function render()
    {
        return view('nawasara-wifi::livewire.pages.session.section.table');
    }
}
