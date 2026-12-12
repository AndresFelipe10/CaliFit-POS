<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RestaurantOrderItemOption extends Model
{
    use HasFactory;

    protected $table = 'restaurant_order_item_options';

    protected $fillable = [
        'order_item_id',
        'option_id',
        'group_name',
        'option_name',
        'extra_price',
        'quantity',
        'subtotal',
    ];

    protected function casts(): array
    {
        return [
            'extra_price' => 'decimal:2',
            'quantity'    => 'decimal:3',
            'subtotal'    => 'decimal:2',
        ];
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(RestaurantOrderItem::class, 'order_item_id');
    }

    public function option(): BelongsTo
    {
        return $this->belongsTo(ProductOption::class, 'option_id');
    }
}
