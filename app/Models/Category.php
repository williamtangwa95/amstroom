<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

use App\Traits\LogsActivity;

class Category extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = ['category_name', 'description', 'is_admin_category', 'is_pos_component', 'shop_id'];

    protected $casts = [
        'is_admin_category' => 'boolean',
        'is_pos_component' => 'boolean',
    ];

    public function items()
    {
        return $this->hasMany(Item::class);
    }
}
