<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Response;

final class HomeController extends Controller
{
    public function index(): Response
    {
        return $this->render('home', [
            'title'    => null,
            'latest'   => $this->listings->latest(8),
            'popularBrands' => $this->catalog->popularBrands(12),
        ]);
    }

    public function about(): Response
    {
        return $this->render('about', ['title' => 'Nasıl çalışır?']);
    }
}
