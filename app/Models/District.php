<?php

namespace App\Models;

use App\Observers\AuditObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[ObservedBy(AuditObserver::class)]
#[Fillable(['city_id', 'code', 'name'])]
class District extends Model
{
    use SoftDeletes;

    // satu kecamatan milik satu kota
    public function city()
    {
        return $this->belongsTo(City::class);
    }
}
