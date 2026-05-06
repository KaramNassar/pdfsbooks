<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateBooksTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('books', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('quote')->nullable();
            $table->string('author');
            $table->string('tag')->nullable();
            $table->string('poster')->nullable();
            $table->text('description')->nullable();
            $table->string('category')->nullable();
            $table->string('category_slug')->nullable();
            $table->string('publisher')->nullable();
            $table->string('published')->nullable();
            $table->integer('pages')->nullable();
            $table->string('PDF_size')->nullable();
            $table->string('language')->nullable();
            $table->string('download_link')->nullable();
            $table->string('paid_download_link')->nullable();
            $table->string('download_link2')->nullable();
            $table->string('download_link3')->nullable();
            $table->boolean('draft')->default(0);
            $table->text('post_text')->nullable();
            $table->string('post_link')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('books');
    }
}
