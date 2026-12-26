<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class Setting extends Model
{
    public const DEFAULTS = [
        'company_name' => 'MbunieTech',
        'currency' => 'TZS',
        'timezone' => 'Africa/Dar_es_Salaam',
        'working_days' => '1,2,3,4,5',
    ];

    public $timestamps = false;

    public $incrementing = false;

    protected $primaryKey = 'key';

    protected $keyType = 'string';

    protected $guarded = [];

    public static function value_(string $key): string
    {
        $stored = Schema::hasTable('settings') ? static::query()->where('key', $key)->value('value') : null;

        return $stored ?? (self::DEFAULTS[$key] ?? '');
    }
}
