<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductOptionGroup extends Model
{
    use HasFactory;

    protected $table = 'product_option_groups';

    protected $fillable = [
        'product_id',
        'nombre',
        'requerido',
        'replaces_group_id',
        'orden',
    ];

    protected function casts(): array
    {
        return [
            'requerido' => 'boolean',
            'replaces_group_id' => 'integer',
            'orden' => 'integer',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id')->withTrashed();
    }

    public function replacesGroup(): BelongsTo
    {
        return $this->belongsTo(self::class, 'replaces_group_id');
    }

    public function options(): HasMany
    {
        return $this->hasMany(ProductOption::class, 'group_id')->orderBy('orden')->orderBy('id');
    }
}
