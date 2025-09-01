<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CategorySpecificationTemplate extends Model
{
    use HasFactory;

    protected $table = 'category_specification_templates';
    protected $fillable = ['category_id','template_name','specification_fields','is_active'];


   protected $casts = [
        'specification_fields' => 'array',
        'is_active' => 'boolean',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }
}
