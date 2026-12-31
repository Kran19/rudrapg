<?php

namespace App\Observers;

use App\Models\Bed;
use App\Models\Student;

class StudentObserver
{
    public function saved(Student $student): void
    {
        $inactiveStatuses = ['EXITED', 'VACATED', 'REJECTED'];

        // Release previous bed if bed_id changed
        if ($student->wasChanged('bed_id')) {
            $oldBedId = $student->getOriginal('bed_id');
            if ($oldBedId) {
                $stillOccupied = Student::where('bed_id', $oldBedId)
                    ->where('id', '!=', $student->id)
                    ->whereNotIn('status', $inactiveStatuses)
                    ->exists();
                if (!$stillOccupied) {
                    Bed::where('id', $oldBedId)->where('status', '!=', 'MAINTENANCE')->update(['status' => 'AVAILABLE']);
                }
            }
        }

        if ($student->bed_id) {
            if (in_array($student->status, $inactiveStatuses)) {
                $stillOccupied = Student::where('bed_id', $student->bed_id)
                    ->where('id', '!=', $student->id)
                    ->whereNotIn('status', $inactiveStatuses)
                    ->exists();
                if (!$stillOccupied) {
                    Bed::where('id', $student->bed_id)->where('status', '!=', 'MAINTENANCE')->update(['status' => 'AVAILABLE']);
                }
            } elseif ($student->status === 'ACTIVE') {
                Bed::where('id', $student->bed_id)->update(['status' => 'OCCUPIED']);
            }
        }
    }
}
