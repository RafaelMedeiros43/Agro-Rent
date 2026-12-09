<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Location;
use Illuminate\View\View;

/**
 * Página inicial: apresentação, pesquisa rápida e categorias.
 */
class HomeController extends Controller
{
    public function index(): View
    {
        return view('home', [
            'categories' => Category::orderBy('type')->get(),
            'locations' => Location::orderBy('name')->get(),
        ]);
    }
}
