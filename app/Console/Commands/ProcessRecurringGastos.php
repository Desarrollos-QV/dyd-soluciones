<?php

namespace App\Console\Commands;

use App\Models\Gasto;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ProcessRecurringGastos extends Command
{
    protected $signature = 'gastos:process-recurring';

    protected $description = 'Genera automáticamente los cargos y egresos recurrentes vencidos o del día';

    public function handle()
    {
        $generated = Gasto::syncRecurringExpenses();
        Log::info("gastos:process-recurring ejecutado. Cargos generados: {$generated}");
        $this->info("Cargos recurrentes generados: {$generated}");

        return Command::SUCCESS;
    }
}
