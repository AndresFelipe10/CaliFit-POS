<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class AppSetting extends Model
{
    protected $table = 'app_settings';

    protected $fillable = [
        'key',
        'value',
    ];

    public static function getValue(string $key, ?string $default = null): ?string
    {
        if (! Schema::hasTable('app_settings')) {
            return $default;
        }

        $row = static::where('key', $key)->first();

        return $row ? $row->value : $default;
    }

    public static function setValue(string $key, ?string $value): void
    {
        if (! Schema::hasTable('app_settings')) {
            return;
        }

        static::updateOrCreate(
            ['key' => $key],
            ['value' => $value]
        );
    }
}
