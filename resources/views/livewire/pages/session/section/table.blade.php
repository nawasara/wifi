<div>
    <x-nawasara-ui::page-header
        title="Sesi Login"
        description="Warga yang masuk WiFi publik dengan akun Google. Yang dicatat hanya durasi dan volume data, bukan situs yang dibuka."
        :count="$this->items->total()" />

    {{-- Toolbar: pola baku halaman daftar (AGENTS §1a). --}}
    <div class="space-y-2 mb-4">
        <div class="flex flex-col md:flex-row md:flex-nowrap md:items-center gap-2">
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <x-nawasara-ui::filter-panel
                    label="Filter"
                    :state="['routerFilter' => $routerFilter, 'statusFilter' => $statusFilter]"
                    :labels="['routerFilter' => $this->routerOptions, 'statusFilter' => $this::STATUS_OPTIONS]">
                    <x-nawasara-ui::filter-group
                        label="Titik WiFi"
                        model="routerFilter"
                        :items="$this->routerOptions"
                        icon="lucide-router" />

                    <x-nawasara-ui::filter-group
                        label="Status"
                        model="statusFilter"
                        :items="$this::STATUS_OPTIONS"
                        icon="lucide-activity" />
                </x-nawasara-ui::filter-panel>
            </div>

            {{-- prop `model`, bukan wire:model: lihat PHPDoc komponennya --}}
            <x-nawasara-ui::search-input model="search" placeholder="Cari email, nama, atau MAC..." />
        </div>

        <div wire:ignore data-filter-chips class="flex flex-wrap items-center gap-2"></div>
    </div>

    @if ($this->items->isEmpty())
        @if ($this->isFiltered())
            <x-nawasara-ui::empty-state
                icon="lucide-search-x"
                title="Tidak ada sesi yang cocok"
                description="Ubah kata kunci atau saringannya." />
        @else
            <x-nawasara-ui::empty-state
                icon="lucide-wifi"
                title="Belum ada login WiFi"
                description="Sesi muncul di sini setelah warga masuk WiFi publik dengan akun Google." />
        @endif
    @else
        <x-nawasara-ui::table :headers="['Warga', 'Titik WiFi', 'Perangkat', 'Status', 'Pemakaian', 'Login']">
            <x-slot:table>
                @foreach ($this->items as $item)
                    <tr wire:key="wifi-session-{{ $item->id }}">
                        <td class="px-6 py-4">
                            <p class="text-sm font-medium text-neutral-800 dark:text-neutral-100">{{ $item->name ?: 'Tanpa nama' }}</p>
                            <p class="mt-0.5 text-xs text-neutral-500 dark:text-neutral-400">{{ $item->email ?: '-' }}</p>
                        </td>

                        <td class="px-6 py-4 whitespace-nowrap text-sm text-neutral-700 dark:text-neutral-200">
                            {{ $this->routerOptions[$item->router] ?? $item->router }}
                        </td>

                        <td class="px-6 py-4 whitespace-nowrap">
                            <p class="font-mono text-xs text-neutral-700 dark:text-neutral-200">{{ $item->mac }}</p>
                            <p class="mt-0.5 font-mono text-xs text-neutral-500 dark:text-neutral-400">{{ $item->ip }}</p>
                        </td>

                        <td class="px-6 py-4 whitespace-nowrap">
                            <x-nawasara-ui::badge :color="match ($item->status) {
                                \Nawasara\Wifi\Models\WifiSsoSession::STATUS_ACTIVE => 'success',
                                \Nawasara\Wifi\Models\WifiSsoSession::STATUS_DELIVERED => 'info',
                                default => 'warning',
                            }">
                                {{ $this::STATUS_OPTIONS[$item->status] ?? $item->status }}
                            </x-nawasara-ui::badge>
                        </td>

                        <td class="px-6 py-4 whitespace-nowrap">
                            <p class="text-sm text-neutral-700 dark:text-neutral-200">
                                {{ \Nawasara\Wifi\Support\Bytes::human($item->bytes_in + $item->bytes_out) }}
                            </p>
                            <p class="mt-0.5 text-xs text-neutral-500 dark:text-neutral-400">
                                {{ $item->uptime_seconds > 0 ? \Carbon\CarbonInterval::seconds($item->uptime_seconds)->cascade()->locale('id')->forHumans(['short' => true, 'parts' => 2]) : 'belum ada data' }}
                            </p>
                        </td>

                        <td class="px-6 py-4 whitespace-nowrap">
                            {{-- Jam WIB: app.timezone UTC, dan login dini hari harus jatuh di tanggal yang benar. --}}
                            <p class="text-sm text-neutral-700 dark:text-neutral-200">{{ $item->created_at->timezone(\Nawasara\Wifi\Livewire\Session\Section\Stats::TIMEZONE)->locale('id')->translatedFormat('d M Y, H.i') }} WIB</p>
                            @if ($item->last_seen_at)
                                <p class="mt-0.5 text-xs text-neutral-500 dark:text-neutral-400">aktif {{ $item->last_seen_at->locale('id')->diffForHumans() }}</p>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </x-slot:table>

            <x-slot:footer>
                {{ $this->items->links() }}
            </x-slot:footer>
        </x-nawasara-ui::table>
    @endif
</div>
