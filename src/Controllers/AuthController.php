<?php

namespace App\Controllers;

use Slim\Views\Twig;
use Firebase\JWT\JWT;
use PDO;

class AuthController
{
    private $view;
    private $db;

    public function __construct(Twig $view, PDO $db)
    {
        $this->view = $view;
        $this->db = $db;
    }

    public function loginPage($request, $response, $args)
    {
        return $this->view->render($response, 'login.html');
    }

    public function signIn($request, $response, $args)
    {
        $data = $request->getParsedBody();
        $username = $data['username'];
        $password = $data['password'];
        $recaptchaResponse = $data['g-recaptcha-response'];

        $secretKey = '6Ld17zApAAAAAE8_2Abf906CXgnz9Xg28W1xBDiV';
        $ip = $_SERVER['REMOTE_ADDR'];

        $url = 'https://www.google.com/recaptcha/api/siteverify';
        $data = [
            'secret' => $secretKey,
            'response' => $recaptchaResponse,
            'remoteip' => $ip
        ];

        $options = [
            'http' => [
                'header' => "Content-type: application/x-www-form-urlencoded\r\n",
                'method' => 'POST',
                'content' => http_build_query($data)
            ]
        ];

        $context = stream_context_create($options);
        $result = file_get_contents($url, false, $context);
        $responseData = json_decode($result, true);

        if ($responseData['success']) {
            // Prepare the SQL statement with parameter binding
            $sql = "SELECT password FROM webasia_users WHERE username = :username";
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':username', $username, PDO::PARAM_STR);
            $stmt->execute();
            $password_db = $stmt->fetch();

            // Check if user exists and password matches
            if ($password_db && password_verify($password, $password_db['password'])) {
                $userData = [
                    "nama" => $username,
                    "password" => $password
                ];
                $token = $this->createJwtToken($userData);
                
                $_SESSION['token'] = $token;

                return $response->withRedirect('/pengumuman');
            } else {
                return $response->withRedirect('/login-page');
            }
        } else {
            return $response->withRedirect('/login-page');
        }
    }


    public function logOut($request, $response, $args)
    {
        session_destroy();
        return $response->withRedirect('/login-page');
    }

    private function createJwtToken($userData)
    {
        $secretKey = 'akademikasiajaya4514';

        $issuedAt = time();
        $expirationTime = $issuedAt + 43200;

        $token = [
            'iat'  => $issuedAt,
            'exp'  => $expirationTime,
            'data' => $userData
        ];

        return JWT::encode($token, $secretKey, 'HS256');
    }
}
