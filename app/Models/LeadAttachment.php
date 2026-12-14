<?php

namespace App\Models;


use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class LeadAttachment extends Model
{
    protected $fillable = [
        'lead_id',
        'attachment_type',
        'file_name',
        'file_path',
        'file_size',
        'mime_type',
        'url',
        'title',
        'notes',
        'uploaded_by',
    ];

    protected $casts = [
        'file_size' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the lead that owns this attachment
     */
    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    /**
     * Get the user who uploaded this attachment
     */
    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /**
     * Get the full URL for the file
     */
    public function getFileUrlAttribute(): ?string
    {
        if ($this->attachment_type === 'link') {
            return $this->url;
        }

        if ($this->file_path) {
            // Files are stored with storeAs('public/lead_attachments/...', ...)
            // so file_path = 'public/lead_attachments/...'.
            // Storage::url() on the 'public' disk expects a path relative to
            // its root (storage/app/public), i.e. WITHOUT the leading 'public/'
            // segment. Strip it to avoid a double-prefixed URL like
            // /storage/public/lead_attachments/... which results in a 404.
            $relativePath = preg_replace('#^public/#', '', $this->file_path);
            $url = Storage::disk('public')->url($relativePath);
            
            // The Storage::url() already includes APP_URL based on the disk config.
            // Clean up double slashes before 'storage' (e.g., if APP_URL has a trailing slash in .env)
            // It replaces "com//storage" with "com/storage" but ignores "https://"
            return preg_replace('/([^:])\/\/storage/', '$1/storage', $url);
        }

        return null;
    }

    /**
     * Get human-readable file size
     */
    public function getFormattedFileSizeAttribute(): string
    {
        if (!$this->file_size) {
            return 'N/A';
        }

        $units = ['B', 'KB', 'MB', 'GB'];
        $size = $this->file_size;
        $unitIndex = 0;

        while ($size >= 1024 && $unitIndex < count($units) - 1) {
            $size /= 1024;
            $unitIndex++;
        }

        return round($size, 2) . ' ' . $units[$unitIndex];
    }

    /**
     * Scope: Filter by attachment type
     */
    public function scopeOfType($query, string $type)
    {
        return $query->where('attachment_type', $type);
    }

    /**
     * Scope: Get only file attachments (exclude links)
     */
    public function scopeFiles($query)
    {
        return $query->where('attachment_type', '!=', 'link');
    }

    /**
     * Scope: Get only links
     */
    public function scopeLinks($query)
    {
        return $query->where('attachment_type', 'link');
    }

    /**
     * Delete file from storage when model is deleted
     */
    protected static function booted()
    {
        static::deleting(function ($attachment) {
            if ($attachment->file_path && Storage::exists($attachment->file_path)) {
                Storage::delete($attachment->file_path);
            }
        });
    }
}
