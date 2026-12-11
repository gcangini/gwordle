<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class Gwordle extends BaseConfig
{
    /**
     * --------------------------------------------------------------------------
     * Auth method
     * --------------------------------------------------------------------------
     *
     * You can choose if use a mockup authentication (auth_method = 'mock') for TEST purposes
     * by reading directly from db the admin with id => mock_user_id
     * OR
     * to perform a real authetication, currently only available through Google authentication
     * (auth_method = 'google')
     */
    //public string $auth_method = 'google';
    public string $auth_method = 'mock';
    public int $mock_user_id = 1;

    /**
     * --------------------------------------------------------------------------
     * Google client
     * --------------------------------------------------------------------------
     *
     * You need to configure these two variables in your .env file
     * with your Google client authentication parameters (from https://console.cloud.google.com/)
     * to override these default empty values
     *
     * E.g.,    gwordle.google_clientID = 1234-56abcd.apps.googleusercontent.com
     *          gwordle.google_clientSecret = GOCSPX-AbcD12-EfG34h56
     */
    public string $google_clientID = '';
    public string $google_clientSecret = '';
}