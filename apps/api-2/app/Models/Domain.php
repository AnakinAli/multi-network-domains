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
        'nameserver_1',
        'nameserver_2',
        'nameserver_3',
        'nameserver_4',
        'mx_record',
        'a_record',
    ];

    public function content(): HasOne
    {
        return $this->hasOne(DomainContent::class);
    }
}
