<?php

namespace App\Models;

use CodeIgniter\Model;

class MidiLogModel extends Model
{
    protected $table            = 'midi_analysis_logs';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $allowedFields    = ['filename', 'format_type', 'dominant_key', 'analysis_json'];

    // Dates
    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
}