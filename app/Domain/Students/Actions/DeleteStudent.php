<?php

namespace App\Domain\Students\Actions;

use App\Domain\Students\Models\Student;
use Illuminate\Support\Facades\DB;

/**
 * Exclusão definitiva (LGPD). Parcelas em aberto somem; as pagas ficam no caixa, sem o vínculo,
 * para o faturamento passado não mudar.
 */
class DeleteStudent
{
    public function handle(Student $student): void
    {
        DB::transaction(function () use ($student): void {
            $student->payments()->whereNull('paid_on')->delete();
            $student->delete();
        });
    }
}
