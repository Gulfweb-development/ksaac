<?php

namespace App\Models;

use App\Enums\Site;
use Illuminate\Database\Eloquent\Model;

class Redirect extends Model
{
    protected $fillable = ['site', 'from_path', 'to_url', 'status_code', 'is_active'];

    protected function casts(): array
    {
        return [
            'site' => Site::class,
            'status_code' => 'integer',
            'is_active' => 'boolean',
            'hits' => 'integer',
            'last_hit_at' => 'datetime',
        ];
    }

    /**
     * "/Old-Page/" and "old-page" are the same path: leading slash, no trailing slash, lower case.
     * A query string is kept (old ASP.NET addresses like "Publication_Details.aspx?id=124" differ only by it).
     */
    public static function normalize(string $path): string
    {
        $query = parse_url($path, PHP_URL_QUERY);
        $path = parse_url($path, PHP_URL_PATH) ?: '/';

        return '/'.mb_strtolower(trim(rawurldecode($path), '/')).($query ? '?'.mb_strtolower(rawurldecode($query)) : '');
    }

    protected static function booted(): void
    {
        static::saving(fn (self $redirect) => $redirect->from_path = self::normalize($redirect->from_path));
    }
}
