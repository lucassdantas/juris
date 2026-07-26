<?php

namespace App\Actions\Holidays;

use App\Models\Holiday;

/**
 * Hard delete: a holiday that no longer applies is a correction, not history.
 * The removal itself is kept in audit_logs, which is what matters — it is the
 * record of why the office's deadline dates changed from that day on.
 */
class DeleteHoliday
{
    public function execute(Holiday $holiday): void
    {
        $holiday->delete();
    }
}
