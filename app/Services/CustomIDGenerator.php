<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class CustomIdGenerator
{
    /**
     * Generate a unique custom ID.
     *
     * Example: CAT-202612-00001
     */
    public function generate(string $entityType, string $prefix): string
    {
        return DB::transaction(function () use ($entityType, $prefix) {

            // Create the sequence record if it does not exist.
            DB::table('id_code_sequences')->insertOrIgnore([
                'entity_type' => $entityType,
                'last_number' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Lock the sequence record to prevent duplicate numbers.
            $sequence = DB::table('id_code_sequences')
                ->where('entity_type', $entityType)
                ->lockForUpdate()
                ->first();

            // Increment the sequence.
            $nextNumber = $sequence->last_number + 1;

            DB::table('id_code_sequences')
                ->where('entity_type', $entityType)
                ->update([
                    'last_number' => $nextNumber,
                    'updated_at' => now(),
                ]);

            // Generate year-month reference.
            $date = now()->format('Ym');

            // Return formatted custom ID.
            return sprintf(
                '%s-%s-%05d',
                $prefix,
                $date,
                $nextNumber
            );
        });
    }
}
