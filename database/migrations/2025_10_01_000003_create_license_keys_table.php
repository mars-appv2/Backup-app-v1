<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateLicenseKeysTable extends Migration
{
    public function up()
    {
        Schema::create('license_keys', function (Blueprint $table) {
            $table->id();
            $table->string('serial_number')->unique();
            $table->string('company_name');
            $table->date('valid_until');
            $table->boolean('is_active')->default(true);
            $table->text('features')->nullable(); // JSON encoded features
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('license_keys');
    }
}