<?php

namespace App\Controllers;

use App\Models\WordsModel;
use App\Models\UserModel;

class Home extends BaseController
{
    public function getIndex($view = 'game')
    {
        if ($view == 'offline') {
            return view('offline', $data);
        }
        $this->data['view'] = $view;

        return view('index', $this->data);
    }
}
