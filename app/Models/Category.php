<?php

namespace App\Models;

use App\Support\CatalogClassification;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use HasFactory;

    protected $table = 'categories';

    protected $fillable = [
        'name',
        'description',
        'is_active',
        'tipo',
        'controla_stock',
        'visible_en_mesas',
        'visible_en_mostrador',
        'visible_en_kova',
        'usable_en_recetas',
        'descuenta_en_receta',
        'unidad',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'controla_stock' => 'boolean',
            'visible_en_mesas' => 'boolean',
            'visible_en_mostrador' => 'boolean',
            'visible_en_kova' => 'boolean',
            'usable_en_recetas' => 'boolean',
            'descuenta_en_receta' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Category $category) {
            $attrs = $category->getAttributes();
            $tipo = $attrs['tipo'] ?? CatalogClassification::inferCategoryClassification((string) ($attrs['name'] ?? ''))['tipo'];
            $defaults = CatalogClassification::defaultsForType((string) $tipo, $attrs['unidad'] ?? null);

            foreach ($defaults as $field => $defaultValue) {
                if (! array_key_exists($field, $attrs)) {
                    $category->{$field} = $defaultValue;
                }
            }
        });
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function scopeMenuCategories($query)
    {
        return $query->where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('tipo')->orWhere('tipo', '!=', 'insumo');
            });
    }

    public function scopeVisibleInTables($query)
    {
        return $query->where('is_active', true)
            ->where('tipo', '!=', 'insumo')
            ->where('visible_en_mesas', true);
    }

    public function scopeVisibleInCounter($query)
    {
        return $query->where('is_active', true)
            ->where('tipo', '!=', 'insumo')
            ->where('visible_en_mostrador', true);
    }
}
