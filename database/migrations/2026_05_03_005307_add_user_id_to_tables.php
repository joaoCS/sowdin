
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tables = [
            'receitas',
            'despesas',
            'categories',
            'cartoes',
            'investments',
            'milhas',
            'wallets',
            'metas',
            'recorrencias',
            'investment_transactions',
            'investment_snapshots',
        ];

        foreach ($tables as $tableName) {

            if (!Schema::hasTable($tableName)) {
                continue;
            }

            if (Schema::hasColumn($tableName, 'user_id')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) {
                $table->foreignId('user_id')
                    ->constrained('users')
                    ->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        // Migration de regularização de estrutura existente.
        // Não remover colunas preexistentes automaticamente.
    }
};
