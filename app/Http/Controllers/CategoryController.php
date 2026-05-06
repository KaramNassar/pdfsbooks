<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index()
    {
        $categories = Category::get();
        return view("admin.category", [
            "categories" => $categories
        ]);
    }

    public function store(Request $request)
    {
        if (request()->has("addForm")) {

            $category = $request->validate([
                "category" => "required|unique:categories,name"
            ]);



            $slug = str_replace(" ", "-", strtolower($category["category"]));
            $Meta_Tag="";
            Category::create([
                "name" => $request->category,
                "slug" => $slug,
                "Meta_Tag" => $request->Meta_Tag
            ]);

            return back()->with("success", "New Category has been added");
        }
    }

    public function update($id)
    {
        if (request()->has("editForm")) {
            $category = Category::find($id);
            $newCategory = request()->validate([
                "category_name" => "required|unique:categories,Meta_Tag,".$category->id,
                "Meta_Tag" => "required"
            ]);

            $category->update(["name" => $newCategory['category_name'],"Meta_Tag"=>$newCategory['Meta_Tag']]);
            return back()->with("success", "The Category has been Updated");
        }
    }
    public function destroy($id)
    {
        if (request()->has("deleteForm")) {
            $category = Category::find($id);
            $category->delete($id);
            return back()->with("success", "The Category has been deleted");
        }
    }
}
