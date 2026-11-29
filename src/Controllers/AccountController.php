<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Response;
use App\Core\Validator;

final class AccountController extends Controller
{
    public function listings(): Response
    {
        if ($r = $this->guard()) {
            return $r;
        }
        return $this->render('account/listings', [
            'title' => 'İlanlarım',
            'tab'   => 'listings',
            'items' => $this->listings->byUser($this->userId()),
        ]);
    }

    public function favorites(): Response
    {
        if ($r = $this->guard()) {
            return $r;
        }
        return $this->render('account/favorites', [
            'title' => 'Favorilerim',
            'tab'   => 'favorites',
            'items' => $this->listings->favorites($this->userId()),
        ]);
    }

    public function profileForm(): Response
    {
        if ($r = $this->guard()) {
            return $r;
        }
        [$old, $errors] = $this->session->pullInput();
        $user = $this->users->find($this->userId());
        return $this->render('account/profile', [
            'title'  => 'Profilim',
            'tab'    => 'profile',
            'old'    => $old ?: array_map(static fn ($v) => (string) $v, $user),
            'errors' => $errors,
        ]);
    }

    public function updateProfile(): Response
    {
        if ($r = $this->guard()) {
            return $r;
        }
        $this->verifyCsrf();
        $data = [];
        foreach (['first_name', 'last_name', 'email', 'phone', 'city'] as $f) {
            $data[$f] = $this->request->input($f);
        }
        $v = AuthController::profileRules(new Validator($data));
        if (!$v->fails() && $this->users->emailTaken($data['email'], $this->userId())) {
            $v->addError('email', 'Bu e-posta adresi başka bir hesapta kullanılıyor.');
        }
        if ($v->fails()) {
            return $this->back('/hesabim/profil', $data, $v->errors());
        }
        $this->users->updateProfile($this->userId(), $data);
        $this->session->flash('Profilin güncellendi.');
        return Response::redirect('/hesabim/profil');
    }

    public function passwordForm(): Response
    {
        if ($r = $this->guard()) {
            return $r;
        }
        [, $errors] = $this->session->pullInput();
        return $this->render('account/password', ['title' => 'Şifre değiştir', 'tab' => 'password', 'errors' => $errors]);
    }

    public function updatePassword(): Response
    {
        if ($r = $this->guard()) {
            return $r;
        }
        $this->verifyCsrf();
        $data = [
            'current'      => $this->request->raw('current'),
            'password'     => $this->request->raw('password'),
            'confirmation' => $this->request->raw('confirmation'),
        ];
        $v = (new Validator($data))
            ->required('password', 'Yeni şifre')->minLength('password', 8, 'Yeni şifre')->maxLength('password', 72, 'Yeni şifre')
            ->same('confirmation', 'password', 'Şifreler eşleşmiyor.');
        $user = $this->users->find($this->userId());
        if (!password_verify($data['current'], $user['password_hash'])) {
            $v->addError('current', 'Mevcut şifren hatalı.');
        }
        if ($v->fails()) {
            return $this->back('/hesabim/sifre', [], $v->errors());
        }
        $this->users->updatePassword($this->userId(), $data['password']);
        $this->session->regenerate();
        $this->session->flash('Şifren değiştirildi.');
        return Response::redirect('/hesabim/profil');
    }
}
