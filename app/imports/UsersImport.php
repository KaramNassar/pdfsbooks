<?php

namespace App\Imports;

use App\User;
use App\Models\Book;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Concerns\ToCollection;

class UsersImport implements ToCollection
{
    public function collection(Collection $rows)
    {
    }

    public function uploadBooksLinksFile()
    {
        return view('admin.update-books-links');
    }

    public function updateBooksLinks()
    {
        $sheets = Excel::toArray(new UsersImport, request()->file('excelFile'));
        $numOfRows = 0;
        foreach ($sheets as $sheet) {
            foreach ($sheet as $row) {
                if ($row[0] === 'id') {
                    continue;
                }
                $book = Book::find($row[0]);
                if (!$book) {
                    return back()->with('error', 'Book id <strong>' . $row[0] . '</strong> doesn\'t exist');
                }

                $book->update([
                    "download_link2" => $row[3],
                    "download_link3" => $row[2]
                ]);
                $numOfRows++;
            }
        }
        return back()->with('success', $numOfRows . ' links have been updated');
    }
}
