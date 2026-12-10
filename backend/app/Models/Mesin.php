<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class Mesin extends Model
{
    protected $fillable = [
        'nama',
        'tipe',
        'mode_pemantauan',
        'interval_servis_hari',
        'terakhir_servis_at',
        'lokasi',
        'tanggal_pasang',
        'total_jam_berbobot',
        'status_operasional',
        'last_seen_at',
    ];

    protected $casts = [
        'interval_servis_hari' => 'integer',
        'terakhir_servis_at'   => 'date',
        'total_jam_berbobot'   => 'float',
        'last_seen_at'         => 'datetime',
    ];

    public function komponens()
    {
        return $this->hasMany(Komponen::class);
    }

    public function dataSensors()
    {
        return $this->hasMany(DataSensor::class);
    }

    public function isSensorOtomatis(): bool
    {
        return ($this->mode_pemantauan ?? 'berkala') === 'iot';
    }

    public function jadwalServisBerikutnya(): ?Carbon
    {
        if ($this->isSensorOtomatis() \vert{}\vert{} empty($this->interval_servis_hari)) {
            return null;
        }

        $dasarTanggal =$this->terakhir_servis_at
            ?? ($this->tanggal_pasang ? Carbon::parse($this->tanggal_pasang) :$this->created_at);

        if (!$dasarTanggal) {
            return null;
        }

        return Carbon::parse($dasarTanggal)->addDays((int)$this->interval_servis_hari);
    }

    public function sensorTerkini()
    {
        // Mengambil 1 baris data sensor paling baru untuk mesin ini
        return $this->hasOne(DataSensor::class, 'mesin_id')->latestOfMany('id');
    }
}