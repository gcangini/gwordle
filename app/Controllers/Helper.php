<?php

namespace App\Controllers;

class Helper extends BaseController
{
    protected $alphabet = "ABCDEFGHIJKLMNOPQRSTUVWXYZ";

    // read data from POST form
    private function getData()
    {
        $green_letters = "     ";
        $i = 1;
        $this->data['p_words'] = array();
        $this->data['try_colors'] = array();
        for ($i = 1; $i < 7; $i++) { // check up to 6 words
            $w = request()->getPost('w' . $i);
            if (!isset($w)) { // exit from the cycle
                break;
            }
            $w = strtoupper($w);
            // check again that word is correct
            if ((null === request()->getPost('del' . $i)) && // not marked for deletion
                (strlen($w) == 5) &&                         // 5 chars
                (strspn($w, $this->alphabet) == 5) &&        // all literals
                (!in_array($w, $this->data['p_words']))      // not already present
            ) {
                $color = request()->getPost('c' . $i);
                for ($j = 0; $j < 5; $j++) {
                    if ($color[$j] == '2') {
                        if ($green_letters[$j] != ' ' &&  $green_letters[$j] != $w[$j]) { // mismatch !! (should not happen)
                            // error
                        } else {
                            $green_letters[$j] = $w[$j];
                        }
                    }
                    if ($w[$j] == $green_letters[$j]) {
                        $color[$j] = '2';
                    }
                }
                $this->data['p_words'][] = $w;
                $this->data['try_colors'][] = $color;
            }
        }

        // add new word ?
        $add = request()->getPost('add');
        $new = request()->getPost('new');
        if ($new) $new = strtoupper($new);
        if (
            $add && $new &&                             // request to add new word
            (count($this->data['p_words']) < 6) &&        // space available
            (strlen($new) == 5) &&                      // 5 chars
            (strspn($new, $this->alphabet) == 5) &&      // all literals
            (!in_array($new, $this->data['p_words']))    // not already present
        ) {
            $this->data['p_words'][] = $new;
            $color = "00000";
            for ($j = 0; $j < 5; $j++) {
                if ($new[$j] == $green_letters[$j]) {
                    $color[$j] = '2';
                }
            }
            $this->data['try_colors'][] = $color;
        }

        // get result ?
        if (request()->getPost('search')) {
            $this->data['search'] = true;
        } else {
            $this->data['search'] = false;
        }

        // reset
        if (request()->getPost('reset')) {
            $this->data['reset'] = true;
        } else {
            $this->data['reset'] = false;
        }
    }

    public function postIndex()
    {
        $this->getData();
        if ($this->data['search']) {
            $this->data['res'] = self::filtraParoleHelper(cache('words'), $this->data['p_words'], $this->data['try_colors']);
        }
        if ($this->data['reset']) {
            $this->data['p_words'] = [];
            $this->data['try_colors'] = [];
        }
        $this->data['view'] = 'helper';
        return view('index', $this->data);
    }
}
