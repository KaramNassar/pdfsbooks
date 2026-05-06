<?php

namespace App\Models;

use Illuminate\Support\Str;
use App\Models\SearchResults;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Notifications\Notifiable;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Book extends Model
{
    use HasFactory, Notifiable, LogsActivity;

    protected $fillable = [
        "title",
        "slug",
        "quote",
        "author",
        "tag",
        "poster",
        "description",
        "category",
        "category_slug",
        "publisher",
        "published",
        "pages",
        "PDF_size",
        "language",
        "paid_download_link",
        "download_link2",
        "download_link3",
        "draft",
        "post_text",
        "post_link"

    ];

    public function scopeFilter($query, array $filters)
    {
        $search = request('search');
        $search = str_replace(['"', ')', '(', '\''], '', $search);
        if ($search) {
            $this->SearchResults($query, $search);
        }
        if (preg_match('/(@)|(#)|(\*)|(\+\+)|(a\+)|(\$)/', $search)) {
            $query->where('title', 'like', '%' . $search . '%');
        } elseif (isset($filters["search"])) {
//            $search = str_replace([' '], '* ', $search);
            if (request("exact_search") == "on" || $search[strlen($search) - 1] === '-' || $search[strlen(
                    $search
                ) - 1] === '+') {
                $search = '"' . $search . '"';
            } elseif (!str_contains($search, '-') && !str_contains($search, '+')) {
                $search .= '*';
            }

            $mode = 'IN BOOLEAN MODE';
            if (str_contains($search, '-') && $search[strpos($search, '-') - 1] !== ' ') {
                $mode = '';
            }
            $query->whereRaw("MATCH (title, author) AGAINST (? $mode)", [$search]);
        }

        if (request()->has("free") || request("free_books") == "on") {
            $query->where('draft', 0);
        }
        $query->when(
            $filters["category"] ?? false,
            fn($query, $category) => $query->where("category_slug", "like", "%" . $category . "%")
        );
        $query->when(
            $filters["tag"] ?? false,
            fn($query, $tag) => $query->where("tag", "like", "%" . $tag . "%")
        );
        $query->when(
            $filters["published"] ?? false,
            fn($query, $published) => $query->where("published", "like", "%" . $published . "%")
        );
        $query->when(
            $filters["language"] ?? false,
            fn($query, $language) => $query->where("language", "like", "%" . $language . "%")
        );
        if (!isset($filters["search"])) {
            $query->latest();
        }
    }

    public function comments()
    {
        return $this->hasMany(Comment::class);
    }

    public function SearchResults($query, $searchWord)
    {
        $search = SearchResults::where("query", $searchWord)->first();
        if ($search) {
            $num = $search->num_of_searches + 1;
            $search->update([
                "num_of_searches" => $num,
                "result" => count($query->get()) > 0,
            ]);
        } else {
            SearchResults::create([
                "query" => $searchWord,
                "result" => count($query->get()) > 0,
                "num_of_searches" => 1
            ]);
        }
    }

    public function setTitleAttribute($value)
    {
        $this->attributes["title"] = $value;
        $this->attributes["slug"] = Str::slug($value);
    }

    public function setcategoryAttribute($value)
    {
        $this->attributes["category"] = $value;
        $this->attributes["category_slug"] = Str::slug($value);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults();
    }
}
