<?php

namespace App\Http\Controllers;

use App\Models\Book;
use Illuminate\Http\Request;

class RssFeedController extends Controller
{
    public function feed()
    {
        $today = date('l');

        $startWeek = date('Y-m-d', strtotime("$today Last Week")) . PHP_EOL;
        $endWeek = date('Y-m-d', strtotime("$today This Week"));

        $books = Book::whereBetween('created_at', [$startWeek, $endWeek])->get();
        return response()->view("rss.feed", [
            "books" => $books
        ])->header("Content-Type", "application/xml");
    }

    public function categoryFeed($category)
    {
        $books = Book::where("category_slug", $category)->orderBy("id", "desc")->get();
        if (count($books) == 0)
            abort(404);
        return response()->view("rss.feed", [
            "books" => $books
        ])->header("Content-Type", "application/xml");
    }
}
