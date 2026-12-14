<?php

namespace App\Models;

use CodeIgniter\Model;

class ChampionshipModel extends Model
{
        protected $table = 'championship';
        protected $primaryKey = 'id';
        protected $allowedFields = ['ym', 'start_id', 'end_id', 'note'];
}