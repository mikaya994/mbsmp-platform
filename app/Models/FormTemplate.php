<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;

class FormTemplate extends Model
{
    use BelongsToBusiness;

    protected $fillable = ['business_id', 'name', 'description', 'schema', 'is_global'];

    protected $casts = ['schema' => 'array', 'is_global' => 'boolean'];
}
