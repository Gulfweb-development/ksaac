<?php

namespace App\Models;

use App\Models\Concerns\HasTranslatableFields;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProjectCategory extends Model
{
    use HasTranslatableFields;

    public array $translatable = ['name'];

    protected $fillable = ['name', 'slug', 'sort'];

    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }
}
