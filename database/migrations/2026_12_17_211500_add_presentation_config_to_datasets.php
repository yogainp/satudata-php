<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE public.datasets ADD COLUMN IF NOT EXISTS presentation_config jsonb');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE public.datasets DROP COLUMN IF EXISTS presentation_config');
    }
};
