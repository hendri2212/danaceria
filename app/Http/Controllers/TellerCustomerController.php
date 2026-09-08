<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\TellerValidation;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TellerCustomerController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'max:72', 'confirmed'],
        ], TellerValidation::MESSAGES, TellerValidation::ATTRIBUTES);
        $user = new User($data);
        $user->role = 'customer';
        $user->save();

        return redirect()->route('teller', ['view' => 'customers'])->with('success', 'Akun customer berhasil dibuat.');
    }

    public function update(Request $request, User $customer)
    {
        abort_unless($customer->role === 'customer', 404);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($customer->id)],
        ], TellerValidation::MESSAGES, TellerValidation::ATTRIBUTES);
        $customer->update($data);

        return redirect()->route('teller', ['view' => 'customers'])->with('success', 'Data customer berhasil diperbarui.');
    }
}
