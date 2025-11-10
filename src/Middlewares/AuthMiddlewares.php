<?php

namespace App\Middlewares;

use Slim\Http\Request;
use Slim\Http\Response;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class AuthMiddlewares
{
    public function isValidToken(Request $request, Response $response, $next)
    {
        $secretKey = 'akademikasiajaya4514';
        if (!isset($_SESSION['token'])) {
            return $response->withRedirect('/logOut');
        } else {
            try {
                JWT::decode($_SESSION['token'], new Key($secretKey, 'HS256'));
            } catch (\Exception $e) {
                return $response->withRedirect('/logOut');
            }
        }

        return $next($request, $response);
    }

    public function isAuth(Request $request, Response $response, $next)
    {
        if (isset($_SESSION['token'])) {
            return $response->withRedirect('/pengumuman');
        }
        return $next($request, $response);
    }
}
