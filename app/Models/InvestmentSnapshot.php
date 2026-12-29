
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InvestmentSnapshot extends Model
{
    protected $table = 'investment_snapshots';

    protected $fillable = [
        'investment_id',
        'valor_atual',
        'data',
    ];

    protected $casts = [
        'valor_atual' => 'decimal:2',
        'data' => 'date',
    ];

    public function investment()
    {
        return $this->belongsTo(Investments::class, 'investment_id');
    }
}


