<?php

namespace App\Http\Controllers;

use App\Support\StorePages;
use Illuminate\View\View;

class PageController extends Controller
{
    public function show(string $page): View
    {
        $content = StorePages::find($page);

        abort_unless($content !== null, 404);

        return view('pages.show', [
            'page' => $content,
        ]);
    }
}
