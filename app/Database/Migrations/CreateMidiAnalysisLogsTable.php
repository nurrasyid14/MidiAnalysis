<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateMidiAnalysisLogsTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'filename' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
            ],
            'format_type' => [
                'type'       => 'INT',
                'constraint' => 11,
            ],
            'dominant_key' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
            ],
            'analysis_json' => [
                'type' => 'TEXT',
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        
        $this->forge->addKey('id', true);
        $this->forge->createTable('midi_analysis_logs');
    }

    public function down()
    {
        $this->forge->dropTable('midi_analysis_logs');
    }
}