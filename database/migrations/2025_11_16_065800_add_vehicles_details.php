<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            
            // Basic Vehicle Details
            $table->string('brand')->nullable()->after('license_plate');
            $table->string('model')->nullable()->after('brand');
            $table->year('year')->nullable()->after('model');
            $table->string('color')->nullable()->after('year');

            // Engine + Chassis Details
            // $table->string('engine_capacity')->nullable()->after('color');
            // $table->string('chassis_number')->nullable()->after('engine_capacity');
            // $table->string('engine_number')->nullable()->after('chassis_number');

            // Registration & Insurance
            // $table->date('roadtax_expiry')->nullable()->after('engine_number');
            // $table->date('insurance_expiry')->nullable()->after('roadtax_expiry');
            // $table->string('insurance_provider')->nullable()->after('insurance_expiry');
            // $table->boolean('is_commercial')->default(false)->after('insurance_provider');

            // Images
            $table->string('vehicle_image')->nullable()->after('color');
            // $table->string('license_image')->nullable()->after('vehicle_image');

            // Vehicle Status
            // $table->enum('status', ['active', 'inactive', 'pending', 'rejected'])
            //       ->default('pending')
            //       ->after('license_image');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropColumn([
                'brand',
                'model',
                'year',
                'color',
                'vehicle_image',
            ]);
        });
    }
};
