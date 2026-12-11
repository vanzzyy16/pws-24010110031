<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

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
