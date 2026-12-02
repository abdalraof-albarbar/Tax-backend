<?php
// الاقرار الضريبي

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaxDeclaration extends Model
{
    protected $primaryKey = 'declaration_id';

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'tax_number', 'tax_number');
    }
    
    
    }
