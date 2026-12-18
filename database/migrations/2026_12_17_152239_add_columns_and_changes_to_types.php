<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddColumnsAndChangesToTypes extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('bmc', function (Blueprint $table) {
            if (!Schema::hasColumn('bmc', 'payment_details')) {
                $table->json('payment_details')
                      ->nullable()
                      ->after('proof_of_transfer');
            }

            if (!Schema::hasColumn('bmc', 'refund_details')) {
                $table->json('refund_details')
                      ->nullable()
                      ->after('proof_of_refund');
            }
        });

        DB::statement("
            ALTER TABLE bmc_accountabilities
            MODIFY COLUMN released_at
            TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ");

        DB::statement("
            ALTER TABLE bmc_accountability_returns
            MODIFY COLUMN returned_at
            TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ");
    }

}
