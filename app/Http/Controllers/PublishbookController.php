<?php

namespace App\Http\Controllers;

use App\Mail\ContactMail;
use App\Models\email_black_list;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class PublishbookController extends Controller
{
    public function Publishbook()
    {
        return view("publishbook");
    }

    public function sendEmail(Request $request)
    {

        $details = $request->validate([
            "name" => "required",
            "email" => "required|email",
            "book_title" => "required",
            "message" => "required",
            "Link" => "required|url",
            'g-recaptcha-response' => 'recaptcha',
        ]);
       if (isset($request['is_free']))
       { $details['is_free']="Free";}
       else  $details['is_free']="Charged";
        $blocked = email_black_list::pluck('email')->values()->toArray();
        if (!(in_array(strtolower($details['name']), $blocked) || in_array(strtolower($details['email']), $blocked)))
         Mail::to("info@pdfsbooks.com")->send(new ContactMail($details,1));
        return back()->with("success", "Your message has been sent successfully, Thank You for contacting us");
    }
}
