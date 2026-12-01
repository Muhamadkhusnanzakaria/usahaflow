<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['period', 'last_number'])]
class PlatformInvoiceSequence extends Model
{
    /**
     * @var array<string, string>
     */
    protected $casts = [
        'last_number' => 'integer',
    ];
}
