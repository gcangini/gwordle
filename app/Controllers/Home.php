<?php

namespace App\Controllers;

use App\Models\WordsModel;
use App\Models\UserModel;

class Home extends BaseController
{
    public function getIndex($view = 'game') {
        $words_model = model(WordsModel::class);
        $data['words'] = $words_model->orderBy('word ASC')->findAll();

        $user_model = model(UserModel::class);
        $data['login'] = session()->get("LoggedUser");
        $data['loginURL'] = $user_model->getLoginURL();

        if ($view == 'offline') {
            return view('offline',$data);
        }
        $data['view'] = $view;

        return view('index',$data);
    }
}