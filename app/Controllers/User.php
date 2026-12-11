<?php

namespace App\Controllers;

use App\Models\UserModel;

class User extends BaseController
{
        // login utente con GOOGLE (production) o MOCK LOGIN (development)
        public function getLogin() {
                $userModel = model(UserModel::class);

                if ($userModel->useGoogleLogin()) { // GOOGLE LOGIN
                        $code = $this->request->getVar('code');
                        if (!isset($code)) {
                                session()->remove('LoggedUser');
                                session()->remove('AccessToken');
                                return redirect()->to(base_url())->with('alert', [
                                                'type'    => 'error',
                                                'title'   => 'Access error',
                                                'message' => 'Google code missing'
                                                ]);
                        }
                        $googleClient = $userModel->googleClient;
                        $token = $googleClient->fetchAccessTokenWithAuthCode($code);
                        if (!isset($token['error'])) {
                                $googleClient->setAccessToken($token['access_token']);
                                session()->set("AccessToken", $token['access_token']);

                                $googleService = new \Google_Service_Oauth2($googleClient);
                                $data = $googleService->userinfo->get();
                                $currentDateTime = date("Y-m-d H:i:s");
                                //DEBUG
                                //echo "<pre>"; print_r($data);die;
                                $id = $userModel->isAllowed($data['email']);
                                if ($id !== false) {
                                        $userdata = [  
                                                'id' => $id,
                                                'oauth_id' => $data['id'],
                                                'name' => $data['givenName']." ".$data['familyName'],
                                                'email' => $data['email'],
                                                'img' => $data['picture']
                                                ];
                                        if ($userModel->isAlreadyRegister($data['id'])) {
                                                // Registered user
                                                $userdata['updated_at'] = $currentDateTime;
                                                $userModel->save($userdata);
                                        } else {
                                                //new User want to Login
                                                $userdata['created_at'] = $currentDateTime;
                                                $userModel->insert($userdata);
                                        }
                                        session()->set("LoggedUser", $userdata);
                                        session()->setFlashData("alert",[
                                                'type'    => 'success',
                                                'title'   => 'Access completed',
                                                'message' => 'Google user logged in'
                                                ]);                                        
                                } else {
                                        session()->remove('LoggedUser');
                                        session()->remove('AccessToken');
                                        return redirect()->to(base_url())->with('alert', [
                                                'type'    => 'error',
                                                'title'   => 'Access denied',
                                                'message' => 'User not authorized'
                                                ]);
                                }
                        } else {
                                session()->remove('LoggedUser');
                                session()->remove('AccessToken');
                                return redirect()->to(base_url())->with('alert', [
                                                'type'    => 'error',
                                                'title'   => 'Auth error',
                                                'message' => 'Google login error'
                                                ]);
                        }

                } else { // MOCK LOGIN
                        $user = $userModel->getMockUser();
                        if ($user) {
                                session()->set("LoggedUser", $user);
                                session()->setFlashData("alert",[
                                                'type'    => 'success',
                                                'title'   => 'Access completed',
                                                'message' => 'Mock-user logged in'
                                                ]);
                        } else {
                                session()->remove('LoggedUser');
                                session()->remove('AccessToken');
                                session()->setFlashData("alert",[
                                                'type'    => 'error',
                                                'title'   => 'Access error',
                                                'message' => 'Mock-user missing'
                                                ]);
                        }
                }
                return redirect()->to(base_url());
        }

        // logout
        public function getLogout(){
                session()->remove('LoggedUser');
                session()->remove('AccessToken');
                $info = array();
                if (!(session()->get('LoggedUser') && session()->get('AccessToken') )) {
                        session()->setFlashData("alert",[
                                                'type'    => 'success',
                                                'title'   => 'Logout successful',
                                                'message' => 'User logged out'
                                                ]);
                } else {
                        session()->setFlashData("alert",[
                                                'type'    => 'error',
                                                'title'   => 'Logout problem',
                                                'message' => 'Cannot log out user, please retry'
                                                ]);
                }
                return redirect()->to(base_url());
        }
}