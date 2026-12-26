<?php

namespace App\Models;

use App\Models\Concerns\HasSiteSearch;
use App\Models\Concerns\HasTranslatableFields;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class PublicationCategory extends Model implements HasMedia
{
    use HasFactory, HasSiteSearch, HasTranslatableFields, InteractsWithMedia;

    public array $translatable = ['name'];

    protected array $searchable = ['name'];

    protected $fillable = ['name', 'slug', 'sort'];

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('image')->singleFile();
    }

    public function publications(): HasMany
    {
        return $this->hasMany(Publication::class);
    }
}
