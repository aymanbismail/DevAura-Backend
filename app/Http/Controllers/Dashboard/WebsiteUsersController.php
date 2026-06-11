<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\WebsiteUser;
use Illuminate\Http\Request;

class WebsiteUsersController extends Controller
{

    public function __construct()
    {
        $this->middleware('permission:view webusers')->only('index');
        $this->middleware('permission:delete webuser')->only('destroy');
    }


    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $users = WebsiteUser::filter($request->all())
            ->latest()->paginate(10);
        return response()->json($users);
    }


    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $user = WebsiteUser::findOrFail($id);
        return response()->json($user);
    }


    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $user = WebsiteUser::findOrFail($id);

        // Delete avatar file if exists and is not a Google URL
        if ($user->avatar && !filter_var($user->avatar, FILTER_VALIDATE_URL)) {
            if (file_exists(public_path($user->avatar))) {
                unlink(public_path($user->avatar));
            }
        }

        $user->delete();

        return response()->json([
            'message' => 'Website user deleted successfully',
        ]);
    }
}
