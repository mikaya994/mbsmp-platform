<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;

class FormCondition extends Model
{
    use BelongsToBusiness;

    protected $fillable = ['business_id', 'form_id', 'target_field_id', 'action', 'match', 'rules'];

    protected $casts = ['rules' => 'array'];

    public function targetField()
    {
        return $this->belongsTo(FormField::class, 'target_field_id');
    }
}
