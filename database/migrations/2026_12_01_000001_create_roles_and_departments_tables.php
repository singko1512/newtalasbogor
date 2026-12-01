<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 50)->unique();
            $table->string('description')->nullable();
            $table->timestamps();
        });

        Schema::create('departments', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 60)->unique();
            $table->string('name', 180);
            $table->string('location', 150)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('role_id')->nullable()->after('id')->constrained('roles')->nullOnDelete();
            $table->foreignId('department_id')->nullable()->after('role_id')->constrained('departments')->nullOnDelete();
            $table->string('nip', 30)->nullable()->unique()->after('department_id');
            $table->string('phone', 30)->nullable()->after('email');
            $table->string('position', 120)->nullable()->after('phone');
            $table->string('avatar_path')->nullable()->after('position');
            $table->string('account_status', 20)->default('active')->index()->after('avatar_path');
            $table->foreignId('verified_by')->nullable()->after('account_status')->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable()->after('verified_by');
            $table->string('rejection_reason')->nullable()->after('verified_at');

            $table->index(['role_id', 'account_status']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex(['role_id', 'account_status']);
            $table->dropConstrainedForeignId('verified_by');
            $table->dropConstrainedForeignId('department_id');
            $table->dropConstrainedForeignId('role_id');
            $table->dropUnique(['nip']);
            $table->dropColumn([
                'nip',
                'phone',
                'position',
                'avatar_path',
                'account_status',
                'verified_at',
                'rejection_reason',
            ]);
        });

        Schema::dropIfExists('departments');
        Schema::dropIfExists('roles');
    }
};
