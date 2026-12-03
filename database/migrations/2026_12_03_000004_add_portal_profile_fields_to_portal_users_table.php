<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Portal users live in a separate database (`user` connection).
     *
     * The earlier migration 2026_09_01_000002 used the default connection,
     * so these columns were only added to the admin database and never to
     * the portal database. The portal profile update writes to them, which
     * caused "Unknown column 'mukim'" errors on j_zakat_user.
     */
    public function up(): void
    {
        if (! Schema::connection('user')->hasTable('users')) {
            return;
        }

        Schema::connection('user')->table('users', function (Blueprint $table) {
            $schema = Schema::connection('user');

            if (! $schema->hasColumn('users', 'mukim')) {
                $table->string('mukim', 100)->nullable()->after('district');
            }
            if (! $schema->hasColumn('users', 'occupation')) {
                $table->string('occupation')->nullable()->after('mukim');
            }
            if (! $schema->hasColumn('users', 'marital_status')) {
                $table->string('marital_status', 20)->nullable()->after('occupation');
            }
            if (! $schema->hasColumn('users', 'monthly_income')) {
                $table->decimal('monthly_income', 10, 2)->default(0)->after('marital_status');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::connection('user')->hasTable('users')) {
            return;
        }

        Schema::connection('user')->table('users', function (Blueprint $table) {
            $schema = Schema::connection('user');

            if ($schema->hasColumn('users', 'monthly_income')) {
                $table->dropColumn('monthly_income');
            }
            if ($schema->hasColumn('users', 'marital_status')) {
                $table->dropColumn('marital_status');
            }
            if ($schema->hasColumn('users', 'occupation')) {
                $table->dropColumn('occupation');
            }
            if ($schema->hasColumn('users', 'mukim')) {
                $table->dropColumn('mukim');
            }
        });
    }
};
