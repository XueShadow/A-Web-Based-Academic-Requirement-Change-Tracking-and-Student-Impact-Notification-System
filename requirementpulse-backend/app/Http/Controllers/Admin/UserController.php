<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        return User::query()
            ->when($request->query('role'), fn ($q, $r) => $q->where('role', $r))
            ->when($request->query('search'), fn ($q, $s) => $q->where(fn ($w) => $w
                ->where('full_name', 'like', "%$s%")->orWhere('id_number', 'like', "%$s%")))
            ->orderBy('full_name')->paginate(50);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'id_number' => ['required', 'string', 'max:30', 'unique:users,id_number'],
            'full_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', Rule::in(User::ROLES)],
        ]);

        $user = User::create([
            'id_number' => $data['id_number'], 'full_name' => $data['full_name'],
            'email' => $data['email'], 'password_hash' => $data['password'], 'role' => $data['role'],
        ]);
        AuditLogger::log($request->user(), 'user.created', 'user', $user->user_id, ['role' => $user->role]);

        return response()->json($user, 201);
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'full_name' => ['sometimes', 'string', 'max:255'],
            'email' => ['sometimes', 'email', Rule::unique('users', 'email')->ignore($user->user_id, 'user_id')],
            'password' => ['sometimes', 'string', 'min:8'],
            'role' => ['sometimes', Rule::in(User::ROLES)],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if (isset($data['password'])) {
            $data['password_hash'] = $data['password'];
            unset($data['password']);
        }
        $user->update($data);

        // A disabled account must stop working immediately.
        if (array_key_exists('is_active', $data) && ! $data['is_active']) {
            $user->tokens()->delete();
        }
        AuditLogger::log($request->user(), 'user.updated', 'user', $user->user_id, array_keys($data));

        return $user;
    }
}
