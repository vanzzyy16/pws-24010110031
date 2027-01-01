<?php

namespace App\Models;

use App\Observers\AuditObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[ObservedBy(AuditObserver::class)]
#[Fillable(['province_id', 'code', 'name'])]
class City extends Model
{
    use SoftDeletes;

    // satu kota milik satu provinsi
    public function province()
    {
        return $this->belongsTo(Province::class);
    }

    // satu kota punya banyak kecamatan
    public function districts()
    {
        return $this->hasMany(District::class);
    }
}
