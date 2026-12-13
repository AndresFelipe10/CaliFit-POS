<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    public const SELLABLE_TYPES = ['PLATO', 'PREPARACION', 'SUPLEMENTO'];
    public const RECIPE_TYPES = ['PLATO', 'PREPARACION'];
    public const STOCK_TYPES = ['INSUMO', 'SUPLEMENTO'];

    protected $table = 'products';

    protected $appends = [
        'requires_disposable_packaging',
    ];

    protected $fillable = [
        'sku',
        'nombre',
        'descripcion',
        'tipo_producto',
        'unidad_base',
        'category_id',
        'stock',
        'stock_minimo',
        'precio_compra',
        'precio_venta',
        'activo',
        'requiere_desechable',
    ];

    protected function casts(): array
    {
        return [
            'stock' => 'decimal:3',
            'stock_minimo' => 'decimal:3',
            'precio_compra' => 'decimal:2',
            'precio_venta' => 'decimal:2',
            'activo' => 'boolean',
            'requiere_desechable' => 'boolean',
        ];
    }

    /**
     * Determina si el producto cobra empaque desechable ($2.000) cuando es para llevar/domicilio.
     * Comida (PLATO/PREPARACION) y bebidas en categoría Batidos sí cobran; aguas y suplementos sellados no.
     */
    public function requiresDisposablePackaging(): bool
    {
        if ($this->requiere_desechable !== null) {
            return (bool) $this->requiere_desechable;
        }

        $cat = Str::lower(Str::ascii((string) ($this->relationLoaded('category') ? $this->category?->name : ($this->category()->value('name') ?? ''))));
        $nom = Str::lower(Str::ascii((string) ($this->nombre ?? '')));

        if (preg_match('/\b(agua|aguas)\b/', $cat . ' ' . $nom)) {
            return false;
        }

        if ($this->tipo_producto === 'INSUMO') {
            return false;
        }

        if ($this->tipo_producto === 'SUPLEMENTO') {
            return str_contains($cat, 'batido') || str_contains($nom, 'batido');
        }

        return in_array($this->tipo_producto, ['PLATO', 'PREPARACION'], true) || str_contains($cat, 'batido');
    }

    public function getRequiresDisposablePackagingAttribute(): bool
    {
        return $this->requiresDisposablePackaging();
    }

    public function isDish(): bool
    {
        return $this->tipo_producto === 'PLATO';
    }

    public function isRawMaterial(): bool
    {
        return $this->tipo_producto === 'INSUMO';
    }

    public function isPreparation(): bool
    {
        return $this->tipo_producto === 'PREPARACION';
    }

    public function isSupplement(): bool
    {
        return $this->tipo_producto === 'SUPLEMENTO';
    }

    /**
     * Productos elaborados en cocina/barra que operan mediante receta base/opciones (sin stock propio).
     */
    public function usesRecipe(): bool
    {
        return in_array($this->tipo_producto, self::RECIPE_TYPES, true);
    }

    /**
     * Productos que controlan existencias físicas propias (materia prima y venta directa).
     */
    public function tracksOwnStock(): bool
    {
        return in_array($this->tipo_producto, self::STOCK_TYPES, true);
    }

    public function scopeSellable($query)
    {
        return $query->where('activo', true)
            ->whereIn('tipo_producto', self::SELLABLE_TYPES);
    }

    public function scopeRecipeBacked($query)
    {
        return $query->whereIn('tipo_producto', self::RECIPE_TYPES);
    }

    public function scopeInventoryTracked($query)
    {
        return $query->where('activo', true)
            ->whereIn('tipo_producto', self::STOCK_TYPES);
    }

    public function getTipoLabelAttribute(): string
    {
        return match ($this->tipo_producto) {
            'PLATO' => 'Plato (Con Receta)',
            'PREPARACION' => 'Batido / Prep. (Con Receta)',
            'SUPLEMENTO' => 'Venta Directa (Stock)',
            'INSUMO' => 'Insumo / Materia Prima',
            default => (string) $this->tipo_producto,
        };
    }

    public function getFormattedStockAttribute(): string
    {
        return (float) $this->stock == (int) $this->stock
            ? (string) (int) $this->stock
            : rtrim(rtrim(number_format((float) $this->stock, 3, '.', ''), '0'), '.');
    }

    // Accessors y mutators de compatibilidad
    public function getNameAttribute(): string
    {
        return $this->nombre ?? '';
    }

    public function setNameAttribute($value): void
    {
        $this->attributes['nombre'] = $value;
    }

    public function getSalePriceAttribute(): string
    {
        return (string) ($this->precio_venta ?? '0.00');
    }

    public function setSalePriceAttribute($value): void
    {
        $this->attributes['precio_venta'] = $value;
    }

    public function getCostPriceAttribute(): string
    {
        return (string) ($this->precio_compra ?? '0.00');
    }

    public function setCostPriceAttribute($value): void
    {
        $this->attributes['precio_compra'] = $value;
    }

    public function getIsActiveAttribute(): bool
    {
        return (bool) ($this->activo ?? true);
    }

    public function setIsActiveAttribute($value): void
    {
        $this->attributes['activo'] = (bool) $value;
    }

    public function getMinStockAttribute(): string
    {
        return (string) ($this->stock_minimo ?? '0.000');
    }

    public function setMinStockAttribute($value): void
    {
        $this->attributes['stock_minimo'] = $value;
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function receta(): HasOne
    {
        return $this->hasOne(Recipe::class, 'producto_plato_id');
    }

    public function recipe(): HasOne
    {
        return $this->receta();
    }

    public function activeRecipe(): HasOne
    {
        return $this->hasOne(Recipe::class, 'producto_plato_id')->where('activa', true);
    }

    public function optionGroups(): HasMany
    {
        return $this->hasMany(ProductOptionGroup::class, 'product_id')
            ->orderBy('orden')
            ->orderBy('id');
    }

    public function adiciones(): BelongsToMany
    {
        return $this->belongsToMany(Addition::class, 'producto_adicion', 'producto_id', 'adicion_id')
            ->withTimestamps();
    }

    public function additions(): BelongsToMany
    {
        return $this->adiciones();
    }

    public function saleDetails(): HasMany
    {
        return $this->hasMany(SaleDetail::class, 'product_id');
    }

    public function restaurantOrderItems(): HasMany
    {
        return $this->hasMany(RestaurantOrderItem::class, 'product_id');
    }

    public function inventoryMovements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class, 'product_id');
    }

    public function recipeItems(): HasMany
    {
        return $this->hasMany(RecipeItem::class, 'ingrediente_id');
    }

    public function additionItems(): HasMany
    {
        return $this->hasMany(AdditionItem::class, 'ingrediente_id');
    }

    /**
     * Genera un SKU único, legible y secuencial para CaliFit.
     */
    public static function generateUniqueSku(string $tipoProducto = 'SUPLEMENTO'): string
    {
        $prefix = match ($tipoProducto) {
            'PLATO' => 'PLA-',
            'INSUMO' => 'INS-',
            'PREPARACION' => 'PREP-',
            default => 'SUP-',
        };

        $count = static::withTrashed()->where('sku', 'like', "{$prefix}%")->count();
        $candidateNumber = $count + 1;

        do {
            $candidateSku = sprintf('%s%03d', $prefix, $candidateNumber);
            $exists = static::withTrashed()->where('sku', $candidateSku)->exists();
            $candidateNumber++;
        } while ($exists);

        return $candidateSku;
    }
}
