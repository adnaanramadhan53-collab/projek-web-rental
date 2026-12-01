<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class FlowController extends Controller
{
    public function __invoke(): View
    {
        return view('alur.index');
    }
}
