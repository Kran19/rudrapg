<?php

namespace App\Console\Commands;

use App\Models\Bed;
use App\Models\Student;
use Illuminate\Console\Command;

class SyncBedStatuses extends Command
{
    protected $signature = 'beds:sync';
    protected $description = 'Align bed statuses (OCCUPIED / AVAILABLE) with active student assignments';

    public function handle(): int
    {
        $inactive = ['EXITED', 'VACATED', 'REJECTED'];

        $activeBedIds = Student::whereNotNull('bed_id')
            ->where('status', 'ACTIVE')
            ->pluck('bed_id')
            ->unique()
            ->toArray();

        $fixedOccupied = Bed::whereIn('id', $activeBedIds)
            ->where('status', '!=', 'OCCUPIED')
            ->update(['status' => 'OCCUPIED']);

        $allAssignedBedIds = Student::whereNotNull('bed_id')
            ->whereNotIn('status', $inactive)
            ->pluck('bed_id')
            ->unique()
            ->toArray();

        $fixedAvailable = Bed::whereNotIn('id', $allAssignedBedIds)
            ->whereIn('status', ['OCCUPIED', 'RESERVED'])
            ->update(['status' => 'AVAILABLE']);

        $this->info("Synced beds: {$fixedOccupied} marked OCCUPIED, {$fixedAvailable} marked AVAILABLE.");
        return self::SUCCESS;
    }
}
