<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function howToDownload()
    {
        return view("how-to-download");
    }

    public function ebooksFormats()
    {
        return view("ebooks-formats");
    }
    public function about()
    {
        return view("about");
    }
    public function privayPolicy()
    {
        return view("privacy-policy");
    }
}
