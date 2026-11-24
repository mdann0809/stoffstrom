<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Foto eines Containers (meist zur laufenden Belegung) */
#[Fillable(['container_occupancy_id', 'original_name', 'path', 'mime_type', 'size', 'uploaded_by'])]
class ContainerPhoto extends Model
{
    public function container(): BelongsTo
    {
        return $this->belongsTo(Container::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
