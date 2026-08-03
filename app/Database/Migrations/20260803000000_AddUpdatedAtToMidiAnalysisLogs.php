<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddUpdatedAtToMidiAnalysisLogs extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('updated_at', 'midi_analysis_logs')) {
            $this->forge->addColumn('midi_analysis_logs', [
                'updated_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->fieldExists('updated_at', 'midi_analysis_logs')) {
            $this->forge->dropColumn('midi_analysis_logs', 'updated_at');
        }
    }
}
