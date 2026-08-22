<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddPakaiSkorToReviewModul extends Migration
{
    public function up()
    {
        $this->forge->addColumn('review_modul', [
            'pakai_skor' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1, 'null' => false, 'after' => 'bobot'],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('review_modul', 'pakai_skor');
    }
}
