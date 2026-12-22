<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // migrate:fresh drops tables but not types.
        DB::statement('DROP TYPE IF EXISTS visit_status');
        DB::statement("CREATE TYPE visit_status AS ENUM ('scheduled','assigned','started','review_requested','not_correct','submitted','cancelled')");

        Schema::create('visits', function (Blueprint $table) {
            $table->id('visit_id');
            $table->date('visit_date');
            $table->rawColumn('status', 'visit_status')->default('scheduled');
            $table->string('risk_level')->nullable();
            $table->string('notes')->nullable();
            $table->string('tax_number');
            $table->foreign('tax_number')->references('tax_number')->on('businesses');
            $table->string('employee_no')->nullable()->index();
            $table->foreign('employee_no')->references('employee_no')->on('employees');
            $table->string('supervisor_no')->index();
            $table->foreign('supervisor_no')->references('employee_no')->on('employees');
            $table->geography('start_location', subtype: 'point', srid: 4326)->nullable();
            $table->timestamp('started_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        // One open visit per business.
        DB::statement("CREATE UNIQUE INDEX visits_one_open_per_business ON visits (tax_number) WHERE deleted_at IS NULL AND status NOT IN ('submitted', 'cancelled')");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('visits');
        DB::statement('DROP TYPE IF EXISTS visit_status');
    }
};
