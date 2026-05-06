<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use LaravelDaily\LaravelCharts\Classes\LaravelChart;

class UserController extends Controller
{
    public function showUsers()
    {
        return view("admin.users-management", [
            'users' => User::all()
        ]);
    }

    public function addUser(Request $request)
    {
        if ($request->has("addForm")) {
            $user = $request->validate([
                "name" => ["required", "unique:users,name"],
                "password" => ["required", "min:8"],
                "type" => ["required"]
            ]);
            User::create([
                "name" => strtolower($user['name']),
                "password" => bcrypt($user['password']),
                "type" => $user['type']
            ]);
            return back()->with("success", "New User has been added");
        }
    }

    public function editUser($id)
    {
        if (request()->has("editForm")) {
            $newUser = request()->validate([
                "user_name" => [
                    "required",
                    Rule::unique('users', 'name')->ignore($id)
                ],
                "user_password" => ["required", "min:8"]
            ]);
            $user = User::find($id);
            $user->update([
                "name" => strtolower($newUser["user_name"]),
                "password" => bcrypt($newUser["user_password"])
            ]);
            return back()->with("success", "The User has been Updated");
        }
    }

    public function deleteUser($id)
    {
        if (request()->has("deleteForm")) {
            $user = User::find($id);
            $user->delete();
            return back()->with("success", "The User has been deleted");
        }
    }

    public function showChart()
    {
        $users = User::all();
        return view('admin.track-users', [
            'chart' => null,
            'users' => $users
        ]);
    }

    public function trackUser(Request $request)
    {
        $users = User::all();

        $data = $request->validate([
            'user' => ['required'],
            'action' => ['required'],
            'start_date' => ['required'],
            'end_date' => ['required', 'after_or_equal:start_date']
        ]);

        $user_id = $data['user'];
        $crud = $data['action'];
        $start_date = $data['start_date'] . ' 00:00:00';
        $end_date = $data['end_date'] . ' 23:59:59';

        $total = ActivityLog::where('causer_id', $user_id)
            ->where('created_at', '>=', $start_date)
            ->where('created_at', '<=', $end_date)
            ->where('event', $crud)
            ->distinct()
            ->count('subject_id');

        $user = User::find($user_id);

        $chart_options1 = [
            'chart_title' => 'Books ' . $crud . ' by ' . ucwords($user['name']),
            'report_type' => 'group_by_date',
            'model' => ActivityLog::class,
            'field_distinct' => 'subject_id',
            'group_by_field' => 'created_at',
            'group_by_period' => 'day',
            'chart_type' => 'line',
            'conditions' => [
                [
                    'name' => 'Created',
                    'condition' => 'causer_id = ' . $user_id . ' and event = "' . $crud . '"',
                    'color' => 'black',
                    'fill' => false
                ],
            ],
            'filter_field' => 'created_at',
            'range_date_start' => $start_date,
            'range_date_end' => $end_date,
        ];

        $chart = new LaravelChart($chart_options1);

        return view('admin.track-users', [
            'chart' => $chart,
            'users' => $users,
            'data' => $data,
            'total' => $total

        ]);
    }
}
