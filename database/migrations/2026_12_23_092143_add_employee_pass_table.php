<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddEmployeePassTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('employee_pass', function (Blueprint $table) {
            $table->increments('id');

            $table->string('employee_number', 50);
            $table->string('name', 255);
            $table->date('pass_date');
            $table->string('department');
            $table->string('designation');

            $table->string('location_or_destination', 255)->nullable();
            $table->string('personal_or_business')->nullable(); // checkbox
            $table->text('purpose');
            $table->dateTime('departure_time')->nullable();
            $table->dateTime('arrival_time')->nullable();

            $table->unsignedInteger('prepared_by')->nullable();
            $table->string('requestor_sig', 255)->nullable();

            $table->unsignedInteger('approved_by');
            $table->string('is_sig', 255)->nullable(); // immediate superior signature

            $table->unsignedInteger('hr_approval')->nullable();
            $table->string('hr_signature', 255)->nullable();

            // disapproval
            $table->unsignedInteger('disapproved_by')->nullable();
            $table->string('disapproved_stage', 20)->nullable();
            $table->dateTime('disapproved_at')->nullable();
            $table->text('disapproval_reason')->nullable();

            // cancel
            $table->dateTime('cancelled_at')->nullable();

            $table->unsignedInteger('received_by')->nullable();
            $table->datetime('received_at')->nullable();
            $table->timestamps();
        });
    }
}
