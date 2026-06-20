<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
  public function up(): void
{
    Schema::create('customers', function (Blueprint $table) {

        $table->id();

        $table->string('name');

        $table->string('phone_number');

        $table->string('email')
              ->unique();

        $table->decimal('payment_amount', 10, 2)
              ->default(0);

        $table->enum('payment_status', [
            'Pending',
            'Paid'
        ])->default('Pending');

        $table->timestamps();

    });
}

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};