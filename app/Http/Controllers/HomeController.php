<?php

namespace App\Http\Controllers;

use App\Enums\MediaType;
use App\Models\Media;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        return view('home', [
            'photos' => Media::publiclyVisible()->ofType(MediaType::Photo)->with('user:id,name')->latest()->limit(8)->get(),
        ]);
    }
}
