<?php

namespace App\Http\Controllers;

use Goutte\Client;
use App\Models\Book;
use App\Models\Category;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use App\Http\Traits\BookHelpers;
use Illuminate\Http\Request;
use App\Models\TelegramNotification;
use Revolution\Amazon\ProductAdvertising\Facades\AmazonProduct;

class BooksController extends Controller
{
    use BookHelpers;

    public function index()
    {
        $books = Book::filter(request(["search", "category", "tag", "published", "language"]))->where(
            'draft',
            0
        )->paginate(24);
        $shareComponent = \Share::currentPage()
            ->facebook()
            ->pinterest()
            ->twitter()
            ->whatsapp()
            ->linkedin()
            ->reddit()
            ->telegram();

        $currentCategory = str_replace("-", " ", request("category"));
        $category_description= Category::where('slug',request("category"))->first()->Meta_Tag ??'';
        $tags = Book::groupBy("tag")->get('tag');
        if ($currentCategory == "") {
            $currentCategory = null;
        }

        if(count($books) == 0){
            return view('no-result');
        }

        return view("index", [
            "books" => $books,
            "categories" => Category::all(),
            "currentCategory" => $currentCategory,
            "shareComponent" => $shareComponent,
            "tags" => $tags,
            "category_description"=>$category_description
        ]);
    }

    public function show(string $slug)
    {
        $book = Book::where("slug", $slug)->firstorFail();

        $shareComponent = \Share::currentPage()
            ->facebook()
            ->twitter()
            ->linkedin()
            ->telegram()
            ->pinterest()
            ->whatsapp()
            ->reddit();

        $relatedBooks = Book::get()->where("tag", $book->tag)->where('title', '!=', $book->title);
        if (count($relatedBooks) == 0) {
            $relatedBooks = Book::get()->where("category_slug", $book->category_slug);
        }

        if (count($relatedBooks) > 6) {
            $relatedBooks = $relatedBooks->random(6);
        }

        $avatars = [
            "avatar1.svg",
            "avatar2.svg",
            "avatar3.svg",
            "avatar4.svg",
            "avatar5.svg",
            "avatar6.svg",
            "avatar7.svg",
            "avatar8.svg",
            "avatar9.svg",
            "avatar10.svg",
            "avatar11.svg",
            "avatar12.svg",
            "avatar13.svg",
            "avatar14.svg",
            "avatar15.svg"
        ];

        return view("single-book", [
            "book" => $book,
            "relatedBooks" => $relatedBooks,
            "shareComponent" => $shareComponent,
            "avatars" => $avatars
        ]);
    }

    public function add()
    {
        $categories = Category::all();
        $tags = Book::groupBy("tag")->get('tag');
        return view("admin.add-book", [
            "categories" => $categories,
            "tags" => $tags,
        ]);
    }

    public function store()
    {
        if (request()->has("publish") || request()->has("draft")) {
            $message = $this->insertBook();
            return back()->with('success', $message);
        }
        if (request()->has('fill')) {
            $url = request()->validate([
                'url' => 'required',
            ]);
            $categories = Category::all();
            $tags = Book::groupBy('tag')->get('tag');
            $httpClient = new Client();
            $response = $httpClient->request(
                'GET',
                $url['url']
            );
            if (str_contains($url['url'], 'itbook.store')) {
                $title = addslashes($response->evaluate('//h1')->text());
                $description = addslashes($response->evaluate('//div[@id="desc"]')->html());
                $publisher = $response->evaluate(
                    '//table[@class="table table-striped"]//td[@itemprop="publisher"]//b'
                )->text();
                $pages = $response->evaluate(
                    '//table[@class="table table-striped"]//b[@itemprop="numberOfPages"]'
                )->text();
                $language = $response->evaluate(
                    '//table[@class="table table-striped"]//b[@itemprop="inLanguage"]'
                )->text();
                $published = $response->evaluate('//table[@class="table table-striped"]//td//a')->text();
                $quoteNum = $response->filter('h2')->count();
                if ($quoteNum > 0) {
                    $quote = addslashes($response->filter('h2')->text());
                } else {
                    $quote = '';
                }
                $authors = $response->filter('td.t50')->siblings()->text();
                $poster = 'https://itbook.store' . $response->evaluate('//img[@class="imgborder"]')->extract(['src']
                    )[0];
                $image = $this->uploadImage($poster);
                $size = '';
                $link1 = '';
                $link2 = '';
                $amazonLink = '';
            } else {
                if (str_contains($url['url'], 'link.springer.com')) {
                    $title = addslashes($response->evaluate('//span[@id="title"]')->text());
                    try {
                        $quote = addslashes($response->evaluate('//span[@id="sub-title"]')->text());
                    } catch (\Throwable $e) {
                        $quote = '';
                    }
                    try {
                        $author = addslashes($response->evaluate('//span[@id="editors"]')->html());
                    } catch (\Throwable $e) {
                        $author = addslashes($response->evaluate('//span[@id="authors"]')->html());
                    }
                    try {
                        $authors = substr(
                            str_replace('<br>', ', ', $author),
                            0,
                            strlen(str_replace('<br>', ',', $author)) - 1
                        );
                        $poster = $response->evaluate('//img[@class="test-cover-image"]')->extract(["src"])[0];
                        $image = $this->uploadImage(file_get_contents($poster));
                        $description = addslashes($response->evaluate('//div[@itemprop="description"]')->html());
                        $publisher = addslashes($response->evaluate('//span[@itemprop="publisher"]')->text());
                        $published = addslashes($response->evaluate('//span[@itemprop="copyrightYear"]')->text());
                        $pages = addslashes($response->evaluate('//span[@id="number-of-pages"]')->text());
                        $pages = explode(', ', $pages)[1];
                    } catch (\Throwable $e) {
                        echo $e->getMessage();
                    }
                    try {
                        $link1 = 'https://link.springer.com' . $response->evaluate(
                                '//a[@data-track-action="Book download - pdf"]'
                            )->extract(['href'])[0];
                        $link2 = 'https://link.springer.com' . $response->evaluate(
                                '//a[@data-track-action="Book download - ePub"]'
                            )->extract(['href'])[0];
                    } catch (\Throwable $e) {
                        $link1 = '';
                        $link2 = '';
                    }

                    $language = 'English';
                    $amazonLink = '';
                } else {
                    if (str_contains($url['url'], 'libgen')) {
                        $attr = $response->filter('tr td');
                        $quote = '';
                        $amazonLink = '';
                        foreach ($attr as $value) {
                            if ($value->textContent == 'Title: ') {
                                $title = $value->nextSibling->textContent;
                            } elseif ($value->textContent == 'Author(s):') {
                                $authors = $value->nextSibling->textContent;
                            } elseif ($value->textContent == 'Publisher:') {
                                $publisher = $value->nextSibling->textContent;
                            } elseif ($value->textContent == 'Year:') {
                                $published = $value->nextSibling->textContent;
                            } elseif (str_contains($value->textContent, 'Pages (biblio\\tech):')) {
                                $pages = $value->nextSibling->textContent;
                                $pages = explode('\\', $pages);
                                $pages = preg_replace('/[^0-9]/', '', $pages);
                                if ($pages[0] !== 0 && $pages[0] !== '' && $pages[0] < 5000) {
                                    $pages = $pages[0];
                                } else {
                                    $pages = $pages[1];
                                }
                            } elseif ($value->textContent == 'Language:') {
                                $language = $value->nextSibling->textContent;
                            } elseif ($value->textContent == 'Size:') {
                                $size_temp = $value->nextSibling->textContent;
                                $size = explode('(', $size_temp)[0];
                                $size = preg_replace('/[^0-9.]/', '', $size);
                                if (str_contains($size_temp, 'kB')) {
                                    $size = number_format($size / 1024, 1);
                                }
                            } elseif ($value->textContent == 'ASIN:') {
                                try {
                                    $asin = $value->parentNode->parentNode->childNodes->item(1)->childNodes->item(
                                        16
                                    )->textContent;
                                } catch (\Throwable $e) {
                                    $asin = '';
                                }
                                if ($asin != '') {
                                    try {
                                        $amazonResponse = AmazonProduct::item($asin);
                                        $amazonLink = $amazonResponse['ItemsResult']['Items'][0]['DetailPageURL'];
                                        if ($amazonLink) {
                                            break;
                                        }
                                    } catch (\Throwable $e) {
                                        $amazonLink = '';
                                    }
                                }
                            } elseif ($value->textContent == 'ISBN:' && $amazonLink === '') {
                                $isbns = explode(',', $value->nextSibling->textContent);
                                foreach ($isbns as $isbn) {
                                    if (strlen($isbn) !== 10) {
                                        $isbn = substr($isbn, 3);
                                    }
                                    try {
                                        $amazonResponse = AmazonProduct::item($isbn);
                                        $amazonLink = $amazonResponse['ItemsResult']['Items'][0]['DetailPageURL'];
                                        if ($amazonLink) {
                                            break;
                                        }
                                    } catch (\Throwable $e) {
                                    }
                                }

                                // $ISBN = substr($value->nextSibling->textContent, 0, 10);
                                // try {
                                //     $amazonResponse = AmazonProduct::item($ISBN);
                                //     $amazonLink = $amazonResponse['ItemsResult']['Items'][0]['DetailPageURL'];
                                // } catch (\Throwable $e) {
                                // }
                            }
                        }
                        $description = addslashes($response->evaluate('//td[@colspan="4"]')->html());
                        try {
                            $image_src = $response->evaluate('//img')->extract(['src'])[0];
                            if (str_contains($image_src, 'https')) {
                                $poster = $image_src;
                            } else {
                                $poster = 'https://www.libgen.is' . $image_src;
                            }
                            $image = $this->uploadImage($poster);
                        } catch (\Throwable $e) {
                            $image = '';
                        }
                        try {
                            $link1 = '';
                            $link2 = '';
                            $nextPageLink = $response->selectLink('this mirror')->link();
                            $nextPage = $httpClient->click($nextPageLink);
                            $download_links = $nextPage->evaluate('//div[@id="download"]//ul//li//a');
                            $tempCount = 0;
                            foreach ($download_links as $d) {
                                if ($tempCount == 0) {
                                    $link1 = $d->attributes[0]->value;
                                } else {
                                    if ($tempCount == 1) {
                                        $link2 = $d->attributes[0]->value;
                                    } else {
                                        break;
                                    }
                                }
                                $tempCount++;
                            }
                        } catch (\Throwable $e) {
                            $link1 = '';
                            $link2 = '';
                        }
                    } elseif (!str_contains($url['url'], 'http')) {
                        $authors = '';
                        $image = '';
                        $language = '';
                        $pages = '';
                        $published = '';
                        $amazonLink = '';
                        $title = '';
                        $quote = '';
                        $description = '';
                        $publisher = '';
                        $size = '';
                        $link1 = '';
                        $link2 = '';
                        $amazonResponse = AmazonProduct::item($url['url']);
                        try {
                            $title = $amazonResponse['ItemsResult']['Items'][0]['ItemInfo']['Title']['DisplayValue'];
                        } catch (\Throwable $e) {
                        }
                        try {
                            $authors = $amazonResponse['ItemsResult']['Items'][0]['ItemInfo']['ByLineInfo']['Contributors'][0]['Name'];
                        } catch (\Throwable $e) {
                        }
                        try {
                            $image = $amazonResponse['ItemsResult']['Items'][0]['Images']['Primary']['Large']['URL'];
                            $image = $this->uploadImage($image);
                        } catch (\Throwable $e) {
                        }
                        try {
                            $language = $amazonResponse['ItemsResult']['Items'][0]['ItemInfo']['ContentInfo']['Languages']['DisplayValues'][0]['DisplayValue'];
                        } catch (\Throwable $e) {
                        }
                        try {
                            $pages = $amazonResponse['ItemsResult']['Items'][0]['ItemInfo']['ContentInfo']['PagesCount']['DisplayValue'];
                        } catch (\Throwable $e) {
                        }
                        try {
                            $published = substr(
                                $amazonResponse['ItemsResult']['Items'][0]['ItemInfo']['ContentInfo']['PublicationDate']['DisplayValue'],
                                0,
                                4
                            );
                        } catch (\Throwable $e) {
                        }
                        try {
                            $amazonLink = $amazonResponse['ItemsResult']['Items'][0]['DetailPageURL'];
                        } catch (\Throwable $e) {
                        }
                        // $category =  $amazonResponse['ItemsResult']['Items'][0]['BrowseNodeInfo']['BrowseNodes'][0]['ContextFreeName'];
                    } else {
                        return back()->with('error', 'Please enter a valid url');
                    }
                }
            }

            $details['title'] = $title;
            $details['quote'] = $quote;
            $details['author'] = $authors;
            $details['image_url'] = $image;
            $details['description'] = $description;
            $details['publisher'] = $publisher;
            $details['published'] = $published;
            $details['pages'] = $pages;
            $details['language'] = $language;
            $details['size'] = $size;
            $details['amazonLink'] = $amazonLink;
            $details['link1'] = $link1;
            $details['link2'] = $link2;

            return view('admin.add-book', [
                'categories' => $categories,
                'details' => $details,
                'tags' => $tags
            ]);
        }
    }

    public function edit($id)
    {
        $categories = Category::all();
        $book = Book::find($id);
        $tags = Book::groupBy("tag")->get('tag');
        return view("admin.edit-book", [
            "categories" => $categories,
            "book" => $book,
            "tags" => $tags,
        ]);
    }

    public function update($id)
    {
        if (request()->has("updateForm")) {
            $book = Book::find($id);

            $attributes = request()->validate([
                "title" => "required",
                "quote" => "",
                "author" => "required",
                "poster" => "image",
                "description" => "required",
                "category" => "required",
                "tag" => "",
                "publisher" => "required",
                "published" => "required",
                "pages" => "required|numeric",
                "PDF_size" => "",
                "language" => "required",
                "post_link" => "",
                "post_text" => "max:255"
            ]);

            if (isset($attributes["poster"])) {
                $attributes["poster"] = $this->uploadImage(request()->file("poster"));
            }
            $attributes["paid_download_link"] = request("paid_download_link");
            $attributes["download_link2"] = request("download_link2");
            $attributes["download_link3"] = request("download_link3");
            $attributes["tag"] = Str::upper($attributes["tag"]);
            if ($book->update($attributes)) {
                if (request("telegram_notif")) {
                    if (!TelegramNotification::where("title", $attributes['title'])->first()) {
                        TelegramNotification::create([
                            "poster" => $book->poster,
                            "title" => $book->title,
                            "slug" => $book->slug,
                        ]);
                    }
                }
            }

            if (request("publishBook")) {
                $book = Book::find($id);
                $book->update(["draft" => 0]);
            }
            if (request("draftBook")) {
                $book = Book::find($id);
                $book->update(["draft" => 1]);
            }
            return back()->with("success", "Book has been updated");
        }
    }

    public function delete($id)
    {
        $book = Book::find($id);
        $book->delete();
        if (request()->has('deleteForm')) {
            return back();
        }
        if (request()->has('delete_book')) {
            return redirect('/');
        }
    }

    public function addMany()
    {
        $path = public_path('/storage/uploads');
        $files = File::allFiles($path);

        return view("admin.add-many-books", [
            'files' => $files
        ]);
    }

    public function storeMany(Request $request)
    {
        if ($request->file('file')) {
            $request->file('file')->storePubliclyAs('public/uploads', date('d-m-Y_h-i-s') . '_links.txt');
            return back()
                ->with('success', 'File has been uploaded.');
        }
    }

    public function startAddingFiles(Request $request)
    {
        $httpClient = new Client();
        $urls = file($request->path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        $url = $urls[0];
        $urls[0] = '';
        file_put_contents($request->path, implode("\n", $urls));
        $total = count(file(request()->path));
        $response = $httpClient->request('GET', $url);
        $attr = $response->filter('tr td');
        $quote = '';
        $title = '';
        $authors = '';
        $publisher = '';
        $published = '';
        $pages = '';
        $size = '';
        $language = '';
        $amazonLink = '';
        foreach ($attr as $value) {
            if ($value->textContent == 'Title: ') {
                $title = addslashes($value->nextSibling->textContent);
                if (Book::where("title", "like", "%$title%")->first()) {
                    return response([
                        'total' => $total
                    ]);
                }
            } elseif ($value->textContent == 'Author(s):') {
                $authors = addslashes($value->nextSibling->textContent);
            } elseif ($value->textContent == 'Publisher:') {
                $publisher = addslashes($value->nextSibling->textContent);
            } elseif ($value->textContent == 'Year:') {
                $published = $value->nextSibling->textContent;
            } elseif (str_contains($value->textContent, 'Pages (biblio\\tech):')) {
                $pages = $value->nextSibling->textContent;
                if ($pages == 0) {
                    $pages = $value->textContent;
                }
                $pages = explode('\\', $pages)[1];
                $pages = preg_replace('/[^0-9]/', '', $pages);
            } elseif ($value->textContent == 'Language:') {
                $language = $value->nextSibling->textContent;
            } elseif ($value->textContent == 'Size:') {
                $size_temp = $value->nextSibling->textContent;
                $size = explode('(', $size_temp)[0];
                $size = preg_replace('/[^0-9.]/', '', $size);
                if (str_contains($size_temp, 'kB')) {
                    $size = number_format($size / 1024, 1);
                }
            } elseif ($value->textContent == 'ASIN:') {
                try {
                    $asin = $value->parentNode->parentNode->childNodes->item(1)->childNodes->item(
                        16
                    )->textContent;
                } catch (\Throwable $e) {
                    $asin = '';
                }
                if ($asin != '') {
                    try {
                        $amazonResponse = AmazonProduct::item($asin);
                        $amazonLink = $amazonResponse['ItemsResult']['Items'][0]['DetailPageURL'];
                    } catch (\Throwable $e) {
                    }
                }
            } elseif ($value->textContent == 'ISBN:' && $amazonLink === '') {
                $isbns = explode(',', $value->nextSibling->textContent);
                foreach ($isbns as $isbn) {
                    if (strlen($isbn) !== 10) {
                        $isbn = substr($isbn, 3);
                    }
                    try {
                        $amazonResponse = AmazonProduct::item($isbn);
                        $amazonLink = $amazonResponse['ItemsResult']['Items'][0]['DetailPageURL'];
                        if ($amazonLink) {
                            break;
                        }
                    } catch (\Throwable $e) {
                        $amazonLink = "https://www.amazon.com/s/ref=nb_sb_noss?url=search-alias%3Daps&field-keywords=$title&tag=pdfsbooks-20";
                    }
                }

                // $ISBN = substr($value->nextSibling->textContent, 0, 10);
                // try {
                //     $amazonResponse = AmazonProduct::item($ISBN);
                //     $amazonLink = $amazonResponse['ItemsResult']['Items'][0]['DetailPageURL'];
                // } catch (\Throwable $e) {
                // }
            }
        }
        $description = addslashes($response->evaluate('//td[@colspan="4"]')->html());
        $slug = str::slug($title);
        try {
            $image_src = $response->evaluate('//img')->extract(['src'])[0];
            if (str_contains($image_src, 'https')) {
                $poster = $image_src;
            } else {
                $poster = 'https://www.libgen.is' . $image_src;
            }

            $image = $this->uploadImage($poster, '/storage/posters22/');
        } catch (\Throwable $e) {
            $image = '';
        }
        try {
            $link1 = '';
            $link2 = '';
            $nextPageLink = $response->selectLink('this mirror')->link();
            $nextPage = $httpClient->click($nextPageLink);
            $download_links = $nextPage->evaluate('//div[@id="download"]//ul//li//a');
            $tempCount = 0;
            foreach ($download_links as $d) {
                if ($tempCount == 0) {
                    $link1 = $d->attributes[0]->value;
                } else {
                    if ($tempCount == 1) {
                        $link2 = $d->attributes[0]->value;
                    } else {
                        break;
                    }
                }
                $tempCount++;
            }
        } catch (\Throwable $e) {
            $link1 = '';
            $link2 = '';
        }

        try {
            Book::create([
                "title" => $title,
                "slug" => $slug,
                "quote" => $quote,
                "author" => $authors,
                "tag" => "",
                "poster" => $image,
                "description" => $description,
                "category" => "uncategorized",
                "category_slug" => "uncategorized",
                "publisher" => $publisher,
                "published" => $published,
                "pages" => $pages,
                "PDF_size" => $size,
                "language" => $language,
                "paid_download_link" => $amazonLink,
                "download_link2" => $link1,
                "download_link3" => $link2,
                "draft" => 1,
                "post_text" => '',
                "post_link" => '',
            ]);
        } catch (\Exception $e) {
        }
        $stop = false;
        if ($total == 0) {
            $stop = true;
        }
        return response()->json([
            'total' => $total,
            'stop' => $stop
        ]);
    }


    public function filesUrlsCount()
    {
        $total = count(file(request()->path));

        return response()->json([
            'total' => $total,
        ]);
    }
}
