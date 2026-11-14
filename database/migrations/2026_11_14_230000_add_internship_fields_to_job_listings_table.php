<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_listings', function (Blueprint $table) {
            $table->string('company_logo')->nullable()->after('company');
            $table->string('work_mode')->default('on-site')->after('employment_type'); // remote, on-site, hybrid
            $table->boolean('is_paid')->default(true)->after('work_mode');
            $table->string('duration')->nullable()->after('is_paid'); // e.g. 3 Months, 6 Months
            $table->text('skills_required')->nullable()->after('duration');
            $table->string('category')->nullable()->after('skills_required'); // e.g. Software Engineering Intern
        });
    }

    public function down(): void
    {
        Schema::table('job_listings', function (Blueprint $table) {
            $table->dropColumn([
                'company_logo',
                'work_mode',
                'is_paid',
                'duration',
                'skills_required',
                'category',
            ]);
        });
    }
};

