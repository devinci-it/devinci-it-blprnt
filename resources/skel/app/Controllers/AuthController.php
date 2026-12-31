<?php

namespace App\Controllers;

use DevinciIT\Blprnt\Core\Controller;
use DevinciIT\Blprnt\Core\Response;
use DevinciIT\Blprnt\Auth\Auth;
use DevinciIT\Blprnt\Support\RedirectIntended;

class AuthController extends Controller
{
    /**
     * Show login page
     */
    public function index()
    {
        return view('auth/login', [
            'title' => 'Login'
        ]);
    }

    /**
     * Handle login request
     */
    public function login()
    {
        $referer = $_SERVER['HTTP_REFERER'] ?? null;
        $auth = Auth::make()
            ->fields(['username', 'password'])
            ->useTokens(true);

        // Use Request object for input
        global $request;
        $input = (isset($request) && is_object($request) && method_exists($request, 'all')) ? $request->all() : $_POST;
        $result = $auth->attempt($input);

        error_log('AuthController::login() result: ' . var_export($result, true));

        if ($result instanceof \DevinciIT\Blprnt\Core\AuthResult && $result->success) {
            // Read the intended URL, then clear it before redirecting
            $intended = RedirectIntended::get();
            RedirectIntended::forget();
            if ($intended && $intended !== '/login') {
                redirect($intended);
            }
            // On success, redirect to referer or /admin
            if ($referer && strpos($referer, '/login') === false) {
                redirect($referer);
            } else {
                redirect('/admin');
            }
        }
        // Default: failed login, re-render view
        return view('auth/login', [
            'title' => 'Login',
            'error' => $result->error ?? 'Invalid credentials'
        ]);
    }

    /**
     * Logout user
     */
    public function logout()
    {
        Auth::make()->logout();

        header('Location: /login');
        exit;
    }

    /**
     * API endpoint for login
     */
    public function apiLogin()
    {
        // Accept JSON POST only, fallback to form if needed
        $raw = file_get_contents('php://input');
        $input = json_decode($raw, true);
        if (!is_array($input) || empty($input)) {
            // Fallback: parse as form-urlencoded
            parse_str($raw, $input);
        }
        $auth = Auth::make()
            ->fields(['username', 'password'])
            ->useTokens(true);

        $result = $auth->attempt($input);

        if (!$result->success) {
            return Response::json(['success' => false, 'error' => 'Invalid credentials'], 401);
        }

        return Response::json(['success' => true]);
    }
}