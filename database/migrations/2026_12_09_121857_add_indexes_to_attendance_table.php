<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddIndexesToAttendanceTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->index(['employee_code', 'time_in']);
        });

        Schema::table('employee_leaves', function (Blueprint $table) {
            $table->index(['user_id', 'status', 'date_from', 'date_to']);
        });

        Schema::table('employees', function (Blueprint $table) {
            $table->index(['status', 'location']);
        });
    }
}
