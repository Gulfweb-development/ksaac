<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Publisher list of the legacy library catalogue (the old "add library record" dropdown). */
class LibraryPublisher extends Model
{
    protected $fillable = ['name', 'legacy_id'];

    public function items(): HasMany
    {
        return $this->hasMany(LibraryItem::class);
    }
}
