<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RestaurantOrderItem extends Model
{
    use HasFactory;

    protected $table = 'restaurant_order_items';

    protected $fillable = [
        'order_id',
        'product_id',
        'quantity',
        'unit_price',
        'subtotal',
        'notes',
        'status',
        'printed_to_kitchen',
        'batch_number',
        'is_paid',
        'paid_quantity',
        'sale_id',
        'cancellation_reason',
        'cancelled_by',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'paid_quantity' => 'decimal:3',
            'unit_price' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'printed_to_kitchen' => 'boolean',
            'batch_number' => 'integer',
            'is_paid' => 'boolean',
            'cancelled_at' => 'datetime',
        ];
    }

    public function getPendingQuantityAttribute(): float
    {
        if ($this->is_paid || $this->status === 'cancelled') {
            return 0.0;
        }

        return max(0.0, round((float) $this->quantity - (float) ($this->paid_quantity ?? 0), 3));
    }

    /**
     * Recargo unitario total por opciones seleccionadas en el plato (agrandados / acompañamientos con costo).
     */
    public function getOptionsUnitExtraAttribute(): float
    {
        $options = $this->relationLoaded('options') ? $this->options : $this->options()->get();

        return round((float) $options->sum(fn ($opt) => (float) ($opt->extra_price ?? 0)), 2);
    }

    public function getPendingSubtotalAttribute(): float
    {
        $pendingQty = $this->pending_quantity;
        if ($pendingQty <= 0.0001) {
            return 0.0;
        }

        if ((float) ($this->paid_quantity ?? 0) <= 0.0001) {
            return round((float) $this->subtotal, 2);
        }

        $unitWithOptions = round((float) $this->unit_price + $this->options_unit_extra, 2);
        $baseSubtotal = round($pendingQty * $unitWithOptions, 2);
        $additionsSubtotal = 0.0;

        foreach ($this->additions as $add) {
            $pendingAddQty = $add->pending_quantity;
            if ($pendingAddQty > 0) {
                $additionsSubtotal += round($pendingAddQty * (float) $add->unit_price, 2);
            }
        }

        return round($baseSubtotal + $additionsSubtotal, 2);
    }

    /**
     * Nota libre de cocina sin duplicar el prefijo automático de opciones ni la etiqueta genérica de KOVA.
     */
    public function getCleanNoteAttribute(): string
    {
        $noteClean = trim((string) ($this->notes ?? ''));
        if ($noteClean === '') {
            return '';
        }

        $options = $this->relationLoaded('options') ? $this->options : $this->options()->get();
        if ($options && $options->count() > 0) {
            $optNames = $options->pluck('option_name')->filter()->values();
            $optPrefix = $optNames->implode(' · ');
            if ($optPrefix !== '' && $noteClean === $optPrefix) {
                return '';
            }
            if ($optPrefix !== '' && str_starts_with($noteClean, $optPrefix . ' | ')) {
                $noteClean = trim(substr($noteClean, strlen($optPrefix . ' | ')));
            } elseif (str_contains($noteClean, ' | ')) {
                [$maybeSummary, $rest] = explode(' | ', $noteClean, 2);
                $firstOpt = (string) ($optNames->first() ?? '');
                if ($firstOpt !== '' && str_starts_with(trim($maybeSummary), $firstOpt)) {
                    $noteClean = trim($rest);
                }
            }
        }

        if (mb_strtolower($noteClean) === 'pedido desde kova') {
            return '';
        }

        return $noteClean;
    }

    public function cancelledByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(RestaurantOrder::class, 'order_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function additions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(RestaurantOrderItemAddition::class, 'order_item_id');
    }

    public function options(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(RestaurantOrderItemOption::class, 'order_item_id');
    }
}
