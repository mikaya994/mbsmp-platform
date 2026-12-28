<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use App\Models\Concerns\HasLocalizedContent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ExpenseCategory extends Model
{
    use BelongsToBusiness, HasLocalizedContent, SoftDeletes;

    /** Suggested starter categories every new/existing business can install with one click. */
    public const DEFAULTS = [
        ['name' => 'Stock and Product Purchases', 'name_sw' => 'Ununuzi wa Bidhaa na Stoo'],
        ['name' => 'Stationery Supplies', 'name_sw' => 'Vifaa vya Ofisi'],
        ['name' => 'Food and Meals', 'name_sw' => 'Chakula na Vinywaji'],
        ['name' => 'Transport', 'name_sw' => 'Usafiri'],
        ['name' => 'Electricity and Water', 'name_sw' => 'Umeme na Maji'],
        ['name' => 'Rent', 'name_sw' => 'Kodi ya Pango'],
        ['name' => 'Internet and Communication', 'name_sw' => 'Intaneti na Mawasiliano'],
        ['name' => 'Equipment and Maintenance', 'name_sw' => 'Vifaa na Matengenezo'],
        ['name' => 'Salaries and Wages', 'name_sw' => 'Mishahara na Malipo'],
        ['name' => 'Other Expenses', 'name_sw' => 'Matumizi Mengine'],
    ];

    protected $fillable = ['business_id', 'name', 'name_sw', 'description', 'description_sw', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function expenses()
    {
        return $this->hasMany(Expense::class);
    }
}
