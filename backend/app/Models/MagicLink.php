<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class MagicLink extends Model
{
    protected $fillable = ['company_id', 'token', 'name'];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }

    public static function generateToken(): string
    {
        return Str::random(48);
    }
}
