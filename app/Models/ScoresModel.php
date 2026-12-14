<?php

namespace App\Models;

use CodeIgniter\Model;

class ScoresModel extends Model
{
        protected $table = 'scores';
        protected $primaryKey = 'id';
        protected $allowedFields = ['id', 'game_id', 'user_id', 'tries'];
}