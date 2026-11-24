<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Prüfbericht / Analytik eines Sammelhaufwerks */
#[Fillable(['original_name', 'path', 'mime_type', 'size', 'uploaded_by'])]
class CollectionHeapDocument extends Model
{
    use SoftDeletes;

    public function heap(): BelongsTo
    {
        return $this->belongsTo(CollectionHeap::class, 'collection_heap_id');
    }
}
