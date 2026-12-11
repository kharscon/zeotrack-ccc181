<?php
namespace App\Http\Controllers;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
class UserRoleController extends Controller
{
    public function index() { return view('users.index', ['users' => User::orderBy('id')->paginate(20)]); }
    public function update(Request $request, User $user) {
        $data = $request->validate(['role' => 'required|in:administrator,laboratory_analyst']);
        DB::transaction(function () use ($request, $user, $data) {
            $admins = User::where('role', 'administrator')->orderBy('id')->lockForUpdate()->get();
            abort_unless($admins->contains('id', $request->user()->id), 403);
            $target = User::lockForUpdate()->findOrFail($user->id);
            if ($target->id === $request->user()->id) throw ValidationException::withMessages(['role' => 'You cannot change your own role.']);
            $target->role = $data['role'];
            $target->save();
        });
        return back()->with('success', 'User role updated.');
    }
}
