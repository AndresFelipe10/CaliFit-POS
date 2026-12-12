<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SaleDetailOption extends Model
{
    use HasFactory;

    protected $table = 'sale_detail_options';

    protected $fillable = [
        'sale_detail_id',
        'option_id',
        'group_name',
        'option_name',
        'extra_price',
        'quantity',
        'subtotal',
        'ingredients_snapshot_json',
    ];

    protected function casts(): array
    {
        return [
            'extra_price'               => 'decimal:2',
            'quantity'                  => 'decimal:3',
            'subtotal'                  => 'decimal:2',
            'ingredients_snapshot_json' => 'array',
        ];
    }

    public function saleDetail(): BelongsTo
    {
        return $this->belongsTo(SaleDetail::class, 'sale_detail_id');
    }

    public function option(): BelongsTo
    {
        return $this->belongsTo(ProductOption::class, 'option_id');
    }
}
