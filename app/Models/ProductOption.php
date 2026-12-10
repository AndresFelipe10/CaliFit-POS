<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductOption extends Model
{
    use HasFactory;

    protected $table = 'product_options';

    protected $fillable = [
        'group_id',
        'nombre',
        'precio_extra',
        'activo',
        'orden',
    ];

    protected function casts(): array
    {
        return [
            'precio_extra' => 'decimal:2',
            'activo'       => 'boolean',
            'orden'        => 'integer',
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(ProductOptionGroup::class, 'group_id');
    }

    public function ingredients(): HasMany
    {
        return $this->hasMany(ProductOptionIngredient::class, 'option_id');
    }
}
