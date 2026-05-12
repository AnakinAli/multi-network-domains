<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Domain extends Model
{
    use HasFactory;

    protected $fillable = [
        'domain',
        'ns1',
        'ns2',
        'ns3',
        'ns4',
        'ip',
        'host',
    ];

    public function content(): HasOne
    {
        return $this->hasOne(DomainContent::class);
    }
}
