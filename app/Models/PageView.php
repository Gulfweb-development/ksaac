<?php

namespace App\Models;

use App\Enums\Site;
use App\Support\Visitor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class PageView extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['site', 'path', 'referrer_host', 'device', 'visitor'];

    protected function casts(): array
    {
        return ['site' => Site::class];
    }

    public static function record(Request $request): self
    {
        return self::create([
            'site' => Visitor::site($request),
            'path' => '/'.ltrim(mb_substr($request->path(), 0, 250), '/'),
            'referrer_host' => Visitor::referrerHost($request),
            'device' => Visitor::device($request),
            'visitor' => Visitor::hash($request),
        ]);
    }
}
