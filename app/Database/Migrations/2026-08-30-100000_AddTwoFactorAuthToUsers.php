<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddTwoFactorAuthToUsers extends Migration
{
    public function up()
    {
        $this->forge->addColumn('users', [
            'two_factor_secret' => [
                'type'       => 'TEXT',
                'null'       => true,
                'after'      => 'pin',
            ],
            'two_factor_enabled' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
                'after'      => 'two_factor_secret',
            ],
            'two_factor_recovery_codes' => [
                'type'       => 'TEXT',
                'null'       => true,
                'after'      => 'two_factor_enabled',
            ],
            'two_factor_enabled_at' => [
                'type'       => 'DATETIME',
                'null'       => true,
                'after'      => 'two_factor_recovery_codes',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('users', [
            'two_factor_secret',
            'two_factor_enabled',
            'two_factor_recovery_codes',
            'two_factor_enabled_at',
        ]);
    }
}
