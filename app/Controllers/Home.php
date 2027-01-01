<?php

namespace App\Controllers;

class Home extends BaseController
{
    public function getIndex($view = 'game')
    {
        if ($view == 'offline') {
            return view('offline');
        }
        $this->data['view'] = $view;

        return view('index', $this->data);
    }
}
