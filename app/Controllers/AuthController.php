<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, Controller, Database, HttpException, Request, Response};
use App\Services\AuthService;

final class AuthController extends Controller
{
    public function register(Request $req, array $p): Response
    {
        $r = AuthService::register($req->body, $req->ip());
        return $this->ok(['verification_url' => $r['verification_url'], 'csrf' => Auth::csrf()], 201);
    }

    public function login(Request $req, array $p): Response
    {
        AuthService::login((string) $req->input('email', ''), (string) $req->input('password', ''), $req->ip());
        return $this->ok(['csrf' => Auth::csrf()]);
    }

    public function logout(Request $req, array $p): Response
    {
        Auth::logout();
        return $this->ok(['csrf' => Auth::csrf()]);
    }

    public function me(Request $req, array $p): Response
    {
        return $this->ok(AuthService::me(Auth::user()));
    }

    public function password(Request $req, array $p): Response
    {
        AuthService::changePassword(
            $this->uid(),
            (string) $req->input('current_password', ''),
            (string) $req->input('new_password', ''),
            (string) $req->input('new_password_confirm', '')
        );
        return $this->ok(['message' => 'Mot de passe modifié.']);
    }

    public function verify(Request $req, array $p): Response
    {
        return $this->ok(['verified' => AuthService::verifyEmail((string) $req->input('token', ''))]);
    }

    public function resend(Request $req, array $p): Response
    {
        return $this->ok(['verification_url' => AuthService::resendVerification($this->uid())]);
    }
}
