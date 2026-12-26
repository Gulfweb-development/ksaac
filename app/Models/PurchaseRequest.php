<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/** A book order sent from the public purchase form. The deposit receipt is private media ('receipt'). */
class PurchaseRequest extends Model implements HasMedia
{
    use InteractsWithMedia;

    protected $fillable = ['publication_id', 'book_title', 'quantity', 'name', 'phone', 'email', 'address', 'message', 'locale', 'handled_at'];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'handled_at' => 'datetime',
        ];
    }

    public function publication(): BelongsTo
    {
        return $this->belongsTo(Publication::class);
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('receipt')->singleFile()->useDisk('local');
    }

    public function scopeUnhandled(Builder $query): void
    {
        $query->whereNull('handled_at');
    }
}
