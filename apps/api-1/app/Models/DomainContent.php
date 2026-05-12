<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DomainContent extends Model
{
    use HasFactory;

    protected $fillable = [
        'domain_id',
        'created_by_main_user_id',
        'updated_by_main_user_id',
        'content',
    ];

    public function domain(): BelongsTo
    {
        return $this->belongsTo(Domain::class);
    }
}
