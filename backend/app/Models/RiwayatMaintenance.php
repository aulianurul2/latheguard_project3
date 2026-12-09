<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RiwayatMaintenance extends Model
{
    use HasFactory;

    protected $table = 'riwayat_maintenances';

    protected $fillable = [
        'komponen_id',
        'mesin_id',
        'user_id',
        'jenis',
        'jam_saat_servis',
        'catatan',
        'tanggal_maintenance',
    ];

    protected function casts(): array
    {
        return [
            'jam_saat_servis' => 'decimal:2',
            'tanggal_maintenance' => 'datetime',
        ];
    }

    public function komponen()
    {
        return $this->belongsTo(Komponen::class, 'komponen_id');
    }

    public function mesin()
    {
        return $this->belongsTo(Mesin::class, 'mesin_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}