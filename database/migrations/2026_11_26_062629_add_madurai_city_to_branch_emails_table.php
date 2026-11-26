<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $exists = DB::table('branch_emails')
            ->where('state', 'Tamil Nadu')
            ->where('city', 'Madurai')
            ->exists();

        if (!$exists) {
            DB::table('branch_emails')->insert([
                'zone_name'        => 'South',
                'state'            => 'Tamil Nadu',
                'city'             => 'Madurai',
                'branch_name'      => 'Chennai',
                'commercial_email' => 'chennai@greenlam.com',
                'created_at'       => now(),
                'updated_at'       => now(),
            ]);
        } else {
            DB::table('branch_emails')
                ->where('state', 'Tamil Nadu')
                ->where('city', 'Madurai')
                ->update([
                    'branch_name'      => 'Chennai',
                    'commercial_email' => 'chennai@greenlam.com',
                    'updated_at'       => now(),
                ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('branch_emails')
            ->where('state', 'Tamil Nadu')
            ->where('city', 'Madurai')
            ->delete();
    }
};
