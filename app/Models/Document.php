<?php

namespace App\Models;

use App\Enums\DocumentCategory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Dokument einer Charge (Hochladen folgt in Schritt 4) */
#[Fillable(['category', 'original_name', 'path', 'mime_type', 'size', 'uploaded_by'])]
class Document extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return ['category' => DocumentCategory::class];
    }

    public function charge(): BelongsTo
    {
        return $this->belongsTo(Charge::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
