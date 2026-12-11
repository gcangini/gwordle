<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
        protected $table = 'user';
        protected $primaryKey = 'id';
        protected $allowedFields = ['oauth_id', 'name', 'email', 'img', 'created_at', 'updated_at'];

        private $googleClient = null;
        private $loginURL = null;
        private $authMethod = null;

        function __construct(?ConnectionInterface $db = null, ?ValidationInterface $validation = null) {
            parent::__construct($db, $validation);

            // Legge la variabile dal file .env (se presente, altrimenti da Config/Gwordle.php)
            $myConfig = config('Gwordle');
            $this->authMethod = $myConfig->auth_method;
            if ($this->authMethod === 'google') {  
//                require_once APPPATH. "Libraries/vendor/autoload.php";
                $this->googleClient = new \Google_Client();
                $this->googleClient->setClientId($myConfig->google_clientID);
                $this->googleClient->setClientSecret($myConfig->google_clientSecret);
                $this->googleClient->setRedirectUri(base_url('user/login'));
//                $this->googleClient->setRedirectUri("http://localhost/gw-dev/public/");
                $this->googleClient->addScope('email');
                $this->googleClient->addScope('profile');
                $this->loginURL = $this->googleClient->createAuthUrl();
            } elseif ($this->authMethod === 'mock' ) {
                $this->loginURL = base_url('user/login');
            }
        }

        function getLoginURL(){
            return $this->loginURL;
        }

        function useGoogleLogin(){
            return ($this->authMethod === 'google');
        }

        function getMockUser() {
            $myConfig = config('Gwordle');
            $userId = $myConfig->mock_user_id;
            if (empty($userId)) {
                return null;
            }
            return $this->find($userId);
        }

        // cerca l'email nella tabella "user" per oauth_id
        // per verificare se l'utente è già registrato
        function isAlreadyRegister($authid){
            return $this->where(['oauth_id'=>$authid])->find();
        }

        // cerca l'email nella tabella "user"
        // per verificare che l'utente con quell'indirizzo email sia autorizzato ad accedere
        function isAllowed($email) {
            $user = $this->where(['email' => $email])->first();
            return isset($user) ? $user['id'] : false;
        }
}