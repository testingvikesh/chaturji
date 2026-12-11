<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('paid_enrollments', function (Blueprint $table) {
            $table->id();
            $table->string('order_id', 40)->unique();
            $table->string('name');
            $table->string('email');
            $table->string('mobile', 20);
            $table->string('medium', 20);
            $table->string('standard', 40);
            $table->string('city', 80);
            $table->decimal('amount', 10, 2);
            $table->string('status', 20)->default('pending')->index();
            $table->text('login_password')->nullable();
            $table->string('tracking_id', 40)->nullable();
            $table->string('bank_ref_no', 80)->nullable();
            $table->string('payment_mode', 40)->nullable();
            $table->string('gateway_message')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('mail_sent_at')->nullable();
            $table->timestamps();
        });

        if (! Schema::hasColumn('users', 'city')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('city', 80)->nullable()->after('standard');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('paid_enrollments');

        if (Schema::hasColumn('users', 'city')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('city');
            });
        }
    }
};
