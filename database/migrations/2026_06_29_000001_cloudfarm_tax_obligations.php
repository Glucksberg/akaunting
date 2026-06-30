<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up(): void
    {
        Schema::create('tax_obligations', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('company_id');
            $table->unsignedInteger('document_id');
            $table->string('tax_type', 50);
            $table->string('competence', 7);
            $table->date('assessment_start_at')->nullable();
            $table->date('assessment_end_at')->nullable();
            $table->string('revenue_code')->nullable();
            $table->text('barcode')->nullable();
            $table->string('created_from', 100)->nullable();
            $table->unsignedInteger('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique('document_id');
            $table->index('company_id');
            $table->index('tax_type');
            $table->index('competence');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists('tax_obligations');
    }
};
