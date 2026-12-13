<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductOptionIngredient extends Model
{
    use HasFactory;

    protected $table = 'product_option_ingredients';

    protected $fillable = [
        'option_id',
        'ingrediente_id',
        'cantidad_por_porcion',
        'unidad',
    ];

    protected function casts(): array
    {
        return [
            'cantidad_por_porcion' => 'decimal:3',
        ];
    }

    public function option(): BelongsTo
    {
        return $this->belongsTo(ProductOption::class, 'option_id');
    }

    public function ingrediente(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'ingrediente_id')->withTrashed();
    }

    public function ingredient(): BelongsTo
    {
        return $this->ingrediente();
    }
}
