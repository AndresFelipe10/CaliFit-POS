<?php

namespace App\Models;

use App\Support\CatalogClassification;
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
        'tipo',
        'insumo_tipo',
        'controla_stock',
        'visible_en_mesas',
        'visible_en_mostrador',
        'visible_en_kova',
        'usable_en_recetas',
        'descuenta_en_receta',
        'unidad_base',
        'unidad',
        'category_id',
        'stock',
        'stock_minimo',
        'precio_compra',
        'precio_venta',
        'activo',
        'clasificacion_revision',
        'clasificacion_nota',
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
            'controla_stock' => 'boolean',
            'visible_en_mesas' => 'boolean',
            'visible_en_mostrador' => 'boolean',
            'visible_en_kova' => 'boolean',
            'usable_en_recetas' => 'boolean',
            'descuenta_en_receta' => 'boolean',
            'clasificacion_revision' => 'boolean',
            'requiere_desechable' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Product $product) {
            $attrs = $product->getAttributes();
            $category = ! empty($attrs['category_id']) ? Category::find($attrs['category_id']) : null;

            if (! array_key_exists('tipo', $attrs)) {
                if ($category && $category->tipo && ! array_key_exists('tipo_producto', $attrs)) {
                    $product->tipo = CatalogClassification::normalizeTipo($category->tipo);
                } elseif (
                    $category
                    && in_array($category->tipo, ['bebida', 'agua'], true)
                    && strtoupper((string) ($attrs['tipo_producto'] ?? '')) === 'SUPLEMENTO'
                ) {
                    $product->tipo = $category->tipo;
                } else {
                    $product->tipo = CatalogClassification::defaultTipoFromLegacy(
                        $attrs['tipo_producto'] ?? null,
                        $attrs['nombre'] ?? null,
                        $category?->name
                    );
                }
            }

            if (! array_key_exists('tipo_producto', $attrs)) {
                $product->tipo_producto = CatalogClassification::legacyTipoFromTipo((string) $product->tipo);
            }

            if ($product->tipo === 'insumo' || $product->tipo_producto === 'INSUMO') {
                if (empty($attrs['insumo_tipo'])) {
                    $product->insumo_tipo = CatalogClassification::inferInsumoTipo(
                        (string) ($attrs['nombre'] ?? ''),
                        $category?->name
                    );
                } else {
                    $product->insumo_tipo = CatalogClassification::normalizeInsumoTipo((string) $attrs['insumo_tipo']);
                }
            } elseif (! array_key_exists('insumo_tipo', $attrs)) {
                $product->insumo_tipo = null;
            }

            if (! array_key_exists('unidad', $attrs)) {
                $product->unidad = array_key_exists('unidad_base', $attrs)
                    ? CatalogClassification::unitFromLegacy($attrs['unidad_base'])
                    : CatalogClassification::normalizeUnidad($category?->unidad ?? 'unidad');
            }

            if (! array_key_exists('unidad_base', $attrs)) {
                $product->unidad_base = CatalogClassification::legacyUnidadFromUnidad((string) $product->unidad);
            }

            $defaults = CatalogClassification::defaultsForType((string) $product->tipo, (string) $product->unidad);
            foreach (['controla_stock', 'visible_en_mesas', 'visible_en_mostrador', 'visible_en_kova', 'usable_en_recetas', 'descuenta_en_receta'] as $flag) {
                if (! array_key_exists($flag, $attrs)) {
                    $product->{$flag} = $category && $category->getAttribute($flag) !== null && ! array_key_exists('tipo_producto', $attrs)
                        ? (bool) $category->{$flag}
                        : $defaults[$flag];
                }
            }
        });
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

        if (($this->tipo ?? null) === 'agua' || preg_match('/\b(agua|aguas)\b/', $cat . ' ' . $nom)) {
            return false;
        }

        if (($this->tipo ?? null) === 'insumo' || $this->tipo_producto === 'INSUMO') {
            return false;
        }

        if (in_array($this->tipo ?? null, ['suplemento', 'bebida'], true) && ! str_contains($cat, 'batido') && ! str_contains($nom, 'batido')) {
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

    public function isBeverage(): bool
    {
        return in_array($this->tipo, ['bebida', 'agua'], true);
    }

    /**
     * Productos elaborados en cocina/barra que operan mediante receta base/opciones (sin stock propio).
     */
    public function usesRecipe(): bool
    {
        if (in_array($this->tipo, ['plato', 'batido'], true)) {
            return true;
        }

        return in_array($this->tipo_producto, self::RECIPE_TYPES, true);
    }

    /**
     * Productos que controlan existencias físicas propias (bebidas, aguas, suplementos e insumos con stock).
     */
    public function tracksOwnStock(): bool
    {
        if ($this->usesRecipe()) {
            return false;
        }

        if ($this->getAttribute('controla_stock') !== null) {
            return (bool) $this->controla_stock;
        }

        return in_array($this->tipo_producto, self::STOCK_TYPES, true);
    }

    public function scopeSellable($query)
    {
        return $query->where('activo', true)
            ->where('tipo', '!=', 'insumo')
            ->where('tipo_producto', '!=', 'INSUMO')
            ->where(function ($q) {
                $q->where('visible_en_mesas', true)
                    ->orWhere('visible_en_mostrador', true);
            });
    }

    public function scopeVisibleInTables($query)
    {
        return $query->where('activo', true)
            ->where('tipo', '!=', 'insumo')
            ->where('tipo_producto', '!=', 'INSUMO')
            ->where('visible_en_mesas', true);
    }

    public function scopeVisibleInCounter($query)
    {
        return $query->where('activo', true)
            ->where('tipo', '!=', 'insumo')
            ->where('tipo_producto', '!=', 'INSUMO')
            ->where('visible_en_mostrador', true);
    }

    public function scopeVisibleInKova($query)
    {
        return $query->where('activo', true)
            ->where('tipo', '!=', 'insumo')
            ->where('tipo_producto', '!=', 'INSUMO')
            ->where('visible_en_kova', true);
    }

    public function scopeRecipeBacked($query)
    {
        return $query->whereIn('tipo_producto', self::RECIPE_TYPES);
    }

    public function scopeInventoryTracked($query)
    {
        return $query->where('activo', true)
            ->where('controla_stock', true)
            ->whereNotIn('tipo', ['plato', 'batido']);
    }

    public function scopeUsableInRecipes($query)
    {
        return $query->where('activo', true)
            ->where(function ($q) {
                $q->where('usable_en_recetas', true)
                    ->orWhere('tipo', 'insumo')
                    ->orWhere('tipo_producto', 'INSUMO');
            });
    }

    public function getTipoLabelAttribute(): string
    {
        if (($this->tipo === 'insumo' || $this->tipo_producto === 'INSUMO') && $this->insumo_tipo) {
            return CatalogClassification::insumoTipoLabel($this->insumo_tipo) ?? 'Insumos de Cocina';
        }

        return match ($this->tipo) {
            'plato' => 'Por Receta (Plato)',
            'batido' => 'Por Receta (Batido)',
            'bebida' => $this->controla_stock ? 'Con Stock Propio (Bebida)' : 'Sin control de stock',
            'agua' => $this->controla_stock ? 'Con Stock Propio (Agua)' : 'Sin control de stock',
            'suplemento' => $this->controla_stock ? 'Con Stock Propio' : 'Sin control de stock',
            'insumo' => 'Insumos de Cocina',
            default => match ($this->tipo_producto) {
                'PLATO' => 'Plato (Con Receta)',
                'PREPARACION' => 'Batido / Prep. (Con Receta)',
                'SUPLEMENTO' => $this->controla_stock ? 'Venta Directa (Stock)' : 'Sin control de stock',
                'INSUMO' => 'Insumo / Materia Prima',
                default => (string) $this->tipo_producto,
            },
        };
    }

    public function getInsumoTipoLabelAttribute(): ?string
    {
        if ($this->tipo !== 'insumo' && $this->tipo_producto !== 'INSUMO') {
            return null;
        }

        return CatalogClassification::insumoTipoLabel($this->insumo_tipo ?: 'cocina');
    }

    public function getStockModeAttribute(): string
    {
        if ($this->usesRecipe()) {
            return 'receta';
        }

        return $this->controla_stock ? 'stock_propio' : 'sin_control';
    }

    /**
     * Formatea cantidades de inventario en formato colombiano claro:
     * enteros sin decimales parásitos (5 -> "5", 5000 -> "5.000") y decimales reales con coma (2.5 -> "2,5").
     */
    public static function formatQuantity(float|int|string|null $value): string
    {
        $num = round((float) ($value ?? 0), 3);
        if (abs($num - round($num)) < 0.0005) {
            return number_format((float) round($num), 0, ',', '.');
        }

        return rtrim(rtrim(number_format($num, 3, ',', '.'), '0'), ',');
    }

    public function getFormattedStockAttribute(): string
    {
        return static::formatQuantity($this->stock);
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
        $key = strtolower(trim($tipoProducto));
        $prefix = match ($key) {
            'plato' => 'PLA-',
            'bebida' => 'BEB-',
            'agua' => 'AGU-',
            'batido' => 'BAT-',
            'preparacion' => 'PREP-',
            'insumo' => 'INS-',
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

    /**
     * Localiza el producto activo con control de stock que representa el "Desechable" para domicilios/para llevar.
     */
    public static function findActiveDisposablePackagingProduct(): ?self
    {
        $candidates = static::where('activo', true)
            ->with('category:id,name')
            ->get()
            ->filter(fn (self $p) => $p->tracksOwnStock());

        foreach ($candidates as $p) {
            if (in_array(mb_strtoupper(trim((string) $p->sku)), ['DESECHABLE', 'EMPAQUE', 'EMPAQUE-01'], true)) {
                return $p;
            }
        }

        $normalize = fn (string $s): string => trim((string) preg_replace('/\s+/', ' ', Str::lower(Str::ascii($s))));
        foreach ($candidates as $p) {
            $n = $normalize((string) $p->nombre);
            if (in_array($n, ['desechable', 'desechables', 'empaque desechable'], true)) {
                return $p;
            }
        }

        foreach ($candidates as $p) {
            $n = $normalize((string) $p->nombre);
            if (str_starts_with($n, 'desechable')) {
                return $p;
            }
        }

        return null;
    }
}
