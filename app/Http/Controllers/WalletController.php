
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class Wallet extends Model
{
    protected $table = 'wallets';

    protected $fillable = [
        'investment_wallet_id',
        'asset',
        'amount',
        'yield',
    ];

    public function investmentWallet()
    {
        return $this->belongsTo(InvestmentWallet::class);
    }
}
