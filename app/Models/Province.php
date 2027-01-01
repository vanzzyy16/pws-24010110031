<?php

namespace App\Models;

use App\Observers\AuditObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[ObservedBy(AuditObserver::class)]
#[Fillable(['code', 'name'])]
class Province extends Model
{
    use SoftDeletes;

    // satu provinsi punya banyak kota/kabupaten
    public function cities()
    {
        return $this->hasMany(City::class);
    }
}
