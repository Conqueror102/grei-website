<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('stays')->orderBy('id')->each(function ($stay) {
            $amenities = json_decode($stay->amenities ?? '[]', true) ?? [];
            $amenities = array_filter($amenities, fn ($label) => ! preg_match('/airport\s+(?:transfer|pick[ -]?up|meet.and.greet)/i', $label));
            $description = str_replace('airport meet-and-greet, ', '', $stay->description);
            $summary = $stay->summary === 'A one-bedroom executive suite with a proper workspace, designed by GREI Interiors for longer business stays.'
                ? 'A furnished one-bedroom suite with a proper workspace for short and extended stays.' : $stay->summary;
            DB::table('stays')->where('id', $stay->id)->update([
                'amenities' => json_encode($amenities), 'description' => $description, 'summary' => $summary,
            ]);
        });
    }

    public function down(): void
    {
        // Do not recreate withdrawn service claims when rolling back.
    }
};
