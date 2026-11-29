<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Un PV est désormais identifié par (promotion, semestre, session) :
     * une même promotion peut avoir un PV par semestre et par session (normale / rattrapage).
     */
    public function up(): void
    {
        Schema::table('pvs', function (Blueprint $table) {
            $table->string('semestre', 10)->default('S1')->after('promotion_id');
            $table->string('session', 20)->default('normale')->after('semestre');
            $table->unique(['promotion_id', 'semestre', 'session'], 'pvs_promotion_semestre_session_unique');
        });

        // Séparé : la clé étrangère doit toujours disposer d'un index (MySQL).
        Schema::table('pvs', function (Blueprint $table) {
            $table->dropUnique('pvs_promotion_id_unique');
        });
    }

    public function down(): void
    {
        Schema::table('pvs', function (Blueprint $table) {
            $table->unique('promotion_id');
        });

        Schema::table('pvs', function (Blueprint $table) {
            $table->dropUnique('pvs_promotion_semestre_session_unique');
            $table->dropColumn(['semestre', 'session']);
        });
    }
};
