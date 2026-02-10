<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Report extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_READ = 'read';
    public const STATUS_CLOSED = 'closed';

    protected $fillable = [
        'magic_link_id', 'subject', 'body', 'status',
        'is_anonymous', 'reporter_email', 'attachment_path', 'attachment_original_name',
    ];

    protected $casts = [
        'is_anonymous' => 'boolean',
    ];

    protected $attributes = [
        'status' => self::STATUS_PENDING,
    ];

    public function magicLink(): BelongsTo
    {
        return $this->belongsTo(MagicLink::class);
    }
}
