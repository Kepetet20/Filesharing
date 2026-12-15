<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SharedFile extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'folder_id',
        'original_name',
        'path',
        'mime_type',
        'size',
        'upload_id',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function folder(): BelongsTo
    {
        return $this->belongsTo(SharedFolder::class, 'folder_id');
    }

    public function shareLinks(): HasMany
    {
        return $this->hasMany(SharedLink::class);
    }

    public function isPreviewable(): bool
    {
        return $this->isSpreadsheet() || $this->isWordDocument() || $this->isInlinePreviewable();
    }

    public function isSpreadsheet(): bool
    {
        return $this->mime_type === 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
    }

    public function isWordDocument(): bool
    {
        return $this->mime_type === 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';
    }

    public function isInlinePreviewable(): bool
    {
        return in_array($this->mime_type, [
            'application/pdf',
            'image/jpeg',
            'image/png',
            'text/plain',
            'text/csv',
            'application/csv',
        ], true);
    }
}
