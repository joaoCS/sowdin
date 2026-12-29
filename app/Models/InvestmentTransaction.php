
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InvestmentTransaction extends Model
{
    protected $table = 'investment_transactions';

    protected $fillable = [
        'investment_id',
        'tipo',
        'valor',
        'data',
    ];

    protected $casts = [
        'valor' => 'decimal:2',
        'data' => 'date',
    ];

    public function investment()
    {
        return $this->belongsTo(Investments::class, 'investment_id');
    }
}
