<?php

namespace App\Models;

use App\Models\Concerns\HasTranslatableFields;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A book in the society's information center catalogue (imported from the old ksaac.org library). */
class LibraryItem extends Model
{
    use HasTranslatableFields;

    public array $translatable = ['title', 'author', 'subject'];

    protected $fillable = ['library_publisher_id', 'title', 'author', 'subject', 'year', 'isbn', 'catalogue_number', 'legacy_id'];

    protected function casts(): array
    {
        return ['year' => 'integer'];
    }

    public function publisher(): BelongsTo
    {
        return $this->belongsTo(LibraryPublisher::class, 'library_publisher_id');
    }
}
