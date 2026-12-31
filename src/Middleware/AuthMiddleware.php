<?php

namespace DevinciIT\Blprnt\Middleware;

use DevinciIT\Blprnt\Auth\Auth;

class AuthMiddleware
{
    /**
     * @var Auth
     */
    protected Auth $auth;

    /**
     * Auth may be injected; defaults to Auth::make() for class-string use
     */
    public function __construct(?Auth $auth = null)
    {
        $this->auth = $auth ?? Auth::make();
    }

    /**
     * Handle request, protect route
     * Checks session or token
     */
    public function handle($request, callable $next)
    {
        // Check session
        if ($this->auth->check()) {
            return $next($request);
        }

        // Check bearer token from the Authorization header
        if ($this->auth->validateToken($this->bearerToken())) {
            return $next($request);
        }

        // Not authenticated
        http_response_code(401);
        echo 'Unauthorized';
        exit;
    }

    protected function bearerToken(): ?string
    {
        $header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';

        return preg_match('/^Bearer\s+(\S+)$/i', $header, $matches) ? $matches[1] : null;
    }
}
