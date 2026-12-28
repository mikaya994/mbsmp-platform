<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use App\Models\Concerns\HasLocalizedContent;
use Illuminate\Database\Eloquent\Model;

class FormFieldOption extends Model
{
    use HasLocalizedContent;
    use BelongsToBusiness;

    protected $fillable = ['business_id', 'field_id', 'label', 'label_sw', 'value', 'sort_order'];
}
