<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\HttpException;
use App\Core\Response;
use App\Core\Validator;

final class AuthController extends Controller
{
    public function loginForm(): Response
    {
        if ($this->session->userId() !== null) {
            return Response::redirect('/hesabim');
        }
        [$old, $errors] = $this->session->pullInput();
        return $this->render('auth/login', [
            'title'  => 'Giriş yap',
            'old'    => $old,
            'errors' => $errors,
            'next'   => $this->safeRedirectPath($this->request->query('devam'), ''),
        ]);
    }

    public function login(): Response
    {
        $this->verifyCsrf();
        $email = $this->request->input('email');
        $password = $this->request->raw('password');
        $next = $this->safeRedirectPath($this->request->input('next'), '/hesabim');

        // Kaba kuvvet denemelerini yavaşlat: 5 hatalı denemeden sonra 1 dakika bekleme.
        $attempts = $this->session->get('login_attempts', ['count' => 0, 'until' => 0]);
        if ($attempts['until'] > time()) {
            return $this->back('/giris', ['email' => $email], ['email' => 'Çok fazla hatalı deneme. Lütfen bir dakika sonra tekrar deneyin.']);
        }

        $user = $email !== '' ? $this->users->findByEmail($email) : null;
        if (!$user || !password_verify($password, $user['password_hash'])) {
            $attempts['count']++;
            if ($attempts['count'] >= 5) {
                $attempts = ['count' => 0, 'until' => time() + 60];
            }
            $this->session->set('login_attempts', $attempts);
            return $this->back('/giris', ['email' => $email], ['email' => 'E-posta veya şifre hatalı.']);
        }

        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            $this->users->updatePassword((int) $user['id'], $password);
        }
        $this->session->forget('login_attempts');
        $this->session->login((int) $user['id']);
        $this->session->flash('Tekrar hoş geldin, ' . $user['first_name'] . '!');
        return Response::redirect($next);
    }

    /** Demo modunda örnek hesapla tek tıkla giriş. */
    public function demoLogin(): Response
    {
        if (!$this->config['app']['demo']) {
            throw new HttpException(404);
        }
        $this->verifyCsrf();
        $user = $this->users->findByEmail((string) $this->config['app']['demo_email']);
        if (!$user) {
            $this->session->flash('Demo hesabı bulunamadı. Örnek verileri yükleyin: php bin/install.php --seed', 'error');
            return Response::redirect('/giris');
        }
        $this->session->login((int) $user['id']);
        $this->session->flash('Demo hesabıyla giriş yaptın (' . $user['first_name'] . '). İlan verip düzenleyebilirsin; veriler düzenli olarak sıfırlanır.', 'info');
        return Response::redirect($this->safeRedirectPath($this->request->input('next'), '/hesabim'));
    }

    public function registerForm(): Response
    {
        if ($this->session->userId() !== null) {
            return Response::redirect('/hesabim');
        }
        [$old, $errors] = $this->session->pullInput();
        return $this->render('auth/register', ['title' => 'Üye ol', 'old' => $old, 'errors' => $errors]);
    }

    public function register(): Response
    {
        $this->verifyCsrf();
        $data = [];
        foreach (['first_name', 'last_name', 'email', 'phone', 'city'] as $f) {
            $data[$f] = $this->request->input($f);
        }
        $data['password'] = $this->request->raw('password');
        $data['password_confirmation'] = $this->request->raw('password_confirmation');

        $v = self::profileRules(new Validator($data))
            ->required('password', 'Şifre')->minLength('password', 8, 'Şifre')->maxLength('password', 72, 'Şifre')
            ->same('password_confirmation', 'password', 'Şifreler eşleşmiyor.');
        if (!$v->fails() && $this->users->emailTaken($data['email'])) {
            $v->addError('email', 'Bu e-posta adresiyle zaten bir hesap var.');
        }
        if ($v->fails()) {
            unset($data['password'], $data['password_confirmation']);
            return $this->back('/kayit', $data, $v->errors());
        }

        $id = $this->users->create($data);
        $this->session->login($id);
        $this->session->flash('Hesabın oluşturuldu. İlk ilanını vermeye hazırsın!');
        return Response::redirect('/hesabim');
    }

    public function logout(): Response
    {
        $this->verifyCsrf();
        $this->session->destroy();
        return Response::redirect('/');
    }

    /** Kayıt ve profil formlarında ortak kurallar. */
    public static function profileRules(Validator $v): Validator
    {
        return $v
            ->required('first_name', 'Ad')->maxLength('first_name', 100, 'Ad')
            ->required('last_name', 'Soyad')->maxLength('last_name', 100, 'Soyad')
            ->required('email', 'E-posta')->email('email')->maxLength('email', 190, 'E-posta')
            ->required('phone', 'Telefon')->phone('phone')
            ->maxLength('city', 60, 'Şehir');
    }
}
