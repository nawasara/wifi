<div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-4">
    <x-nawasara-ui::stat-card compact label="Login hari ini" :value="number_format($this->stats['today'], 0, ',', '.')"
        color="primary" description="Menurut jam WIB" />
    <x-nawasara-ui::stat-card compact label="Pengguna unik" :value="number_format($this->stats['unique'], 0, ',', '.')"
        color="success" description="{{ $this::WINDOW_DAYS }} hari terakhir" />
    <x-nawasara-ui::stat-card compact label="Kuota terpakai" :value="$this->stats['bytes']"
        color="info" description="{{ $this::WINDOW_DAYS }} hari terakhir" />
    <x-nawasara-ui::stat-card compact label="Total login" :value="number_format($this->stats['total'], 0, ',', '.')"
        color="neutral" description="Sejak awal" />
</div>
