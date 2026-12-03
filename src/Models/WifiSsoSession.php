<?php

namespace Nawasara\Wifi\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Satu login WiFi lewat SSO warga. Lihat migrasi untuk alur status.
 */
class WifiSsoSession extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_DELIVERED = 'delivered';

    public const STATUS_ACTIVE = 'active';

    protected $table = 'nawasara_wifi_sso_sessions';

    protected $guarded = ['id'];

    protected $hidden = ['hotspot_password'];

    protected $casts = [
        'hotspot_password' => 'encrypted',
        'delivered_at' => 'datetime',
        'last_seen_at' => 'datetime',
        'bytes_in' => 'integer',
        'bytes_out' => 'integer',
        'uptime_seconds' => 'integer',
        'citizen_profile_id' => 'integer',
    ];
}
