<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pengaturan extends Model
{
    public const CREATED_AT = null;

    protected $table = 'pengaturan';
    protected $primaryKey = 'kunci';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'kunci',
        'nilai',
        'keterangan',
    ];

    public static function get(string $key, ?string $default = null): ?string
    {
        $setting = static::find($key);
        return $setting ? $setting->nilai : $default;
    }

    public static function set(string $key, string $value, ?string $keterangan = null): self
    {
        return static::updateOrCreate(
            ['kunci' => $key],
            ['nilai' => $value, 'keterangan' => $keterangan]
        );
    }
}
