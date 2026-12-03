<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')->where('role', 'pelanggan')->update(['role' => 'client']);
        DB::table('users')->where('role', 'arsitek')->update(['role' => 'architect']);
        DB::table('users')->whereNotIn('role', ['client', 'architect', 'admin'])->update(['role' => 'client']);

        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['client', 'architect', 'admin'])->default('client')->change();
            $table->enum('status', ['active', 'inactive'])->default('active')->after('role');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('status');
            $table->string('role')->default('pelanggan')->change();
        });

        DB::table('users')->where('role', 'client')->update(['role' => 'pelanggan']);
        DB::table('users')->where('role', 'architect')->update(['role' => 'arsitek']);
    }
};
