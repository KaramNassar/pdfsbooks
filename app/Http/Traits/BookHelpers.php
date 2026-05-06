<?php

namespace App\Http\Traits;

use Image;
use DOMXPath;
use DOMDocument;
use App\Models\Book;
use GuzzleHttp\Client;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use App\Models\TelegramNotification;
use Exception;
use Revolution\Amazon\ProductAdvertising\Facades\AmazonProduct;


trait BookHelpers
{
    public function uploadImage($image, $path = '/storage/posters/')
    {
        $image_name = time() . '.' . 'webp';
        $imageResize = Image::make($image)->encode('webp', 90);
        $imageResize->resize(280, 420);
        $destinationPath = public_path($path);
        $imageResize->save($destinationPath . $image_name);
        return $path . $image_name;
    }

    public function makeItPaid($id)
    {
        if (request()->has("draftForm")) {
            $book = Book::find($id);
            $book->update(["draft" => 1]);
            return back();
        }
    }

    public function makeItFree($id)
    {
        if (request()->has("publishForm")) {
            $book = Book::find($id);
            $book->update(["draft" => 0]);
            return back();
        }
    }

    public function getTheLink($slug)
    {
        return back();
        // $book = Book::where("slug", $slug)->firstOrFail();
        // $relatedBooks = Book::get()->where("tag", $book->tag)->where('title', '!=', $book->title);
        // if (count($relatedBooks) == 0) {
        //     $relatedBooks = Book::get()->where("category", $book->category);
        // }
        // $url = $book->download_link;
        // $d_link2 = "";
        // if ($url) {
        //     $httpClient = new Client();
        //     $response = $httpClient->get($url);
        //     $htmlString = (string)$response->getBody();
        //     libxml_use_internal_errors(true);
        //     $doc = new DOMDocument();
        //     $doc->loadHTML($htmlString);
        //     $xpath = new DOMXPath($doc);
        //     $download_link = $xpath->evaluate('//a[@class="btn-down"]');
        //     foreach ($download_link as $link) {
        //         $d_link = 'https://www.dbooks.org' . $link->attributes['href']->value;
        //     }
        // } else {
        //     $d_link = $book->download_link2;
        //     $d_link2 = $book->download_link3;
        // }
        // return view("get-the-link", [
        //     "d_link" => $d_link,
        //     "d_link2" => $d_link2,
        //     "slug" => $slug,
        //     "book_size" => $book->PDF_size,
        //     "book" => $book,
        //     "relatedBooks" => $relatedBooks
        // ]);
    }

    public function sendTelegramNotification(Request $request)
    {
        $book = Book::findOrFail($request->id);
        if (TelegramNotification::where("title", $book->title)->first()) {
            return response()->json(['failed' => 'The book is already in Telegram notification queue']);
        }
        TelegramNotification::create([
            "poster" => $book->poster,
            "title" => $book->title,
            "slug" => $book->slug,
        ]);
        return response()->json(['success' => 'The book has been added to Telegram notification queue']);
    }

    public function insertBook()
    {
        $rules = [
            "title" => "required|unique:books,title",
            "quote" => "",
            "author" => "required",
            "description" => "required",
            "category" => "required",
            "publisher" => "required",
            "published" => "required",
            "pages" => "required|numeric",
            "PDF_size" => "numeric",
            "tag" => "required",
            "language" => "required",
            "download_link2" => "required",
        ];
        if (request()->image_url == '') {
            $rules["poster"] = "required|image";
        }
        $attributes = request()->validate($rules);
        if (request()->has("draft")) {
            $attributes["draft"] = 1;
        }
        $attributes["tag"] = Str::upper($attributes["tag"]);
        $slug = Str::slug($attributes["title"]);
        $attributes["paid_download_link"] = request("paid_download_link");
        $attributes["download_link3"] = request("download_link3");
        if (request()->file("poster")) {
            $attributes["poster"] = $this->uploadImage(request()->file("poster"));
        } else {
            $attributes["poster"] = request("image_url");
        }
        $attributes["PDF_size"] .= " MB";
        if ($book = Book::create($attributes)) {
            if (request("telegram_notif")) {
                TelegramNotification::create([
                    "poster" => $book->poster,
                    "title" => $book->title,
                    "slug" => $book->slug,
                ]);
            }
            return "Book has been added. <a href='https://pdfsbooks.com/book/"
                . $slug . "' target='_blank'>Book link</a>";
        }
    }

    public function fillAmazonLink(Request $request)
    {
        if ($request->id === "fillAmazonLink" && $request->asin !== null) {
            $amazonResponse = AmazonProduct::item($request->asin);
            $amazonLink = $amazonResponse['ItemsResult']['Items'][0]['DetailPageURL'];

            return response()->json(['url' => $amazonLink]);
        }
    }
}
