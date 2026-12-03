<?php

namespace App\Models;

use App\Enums\Site;
use App\Support\Visitor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Download extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['site', 'media_id', 'file_name', 'model_type', 'model_id', 'device', 'visitor'];

    protected function casts(): array
    {
        return ['site' => Site::class];
    }

    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }

    public static function record(Request $request, Media $media): self
    {
        return self::create([
            'site' => Visitor::site($request),
            'media_id' => $media->getKey(),
            'file_name' => $media->file_name,
            'model_type' => class_basename($media->model_type),
            'model_id' => $media->model_id,
            'device' => Visitor::device($request),
            'visitor' => Visitor::hash($request),
        ]);
    }
}
