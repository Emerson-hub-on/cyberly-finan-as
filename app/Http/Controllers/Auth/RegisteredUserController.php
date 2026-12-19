<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Database\Seeders\CategoriaSeeder;
use Database\Seeders\ContaSeeder;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View|RedirectResponse
    {
        if (User::exists()) {
            return $this->cadastroFechado();
        }

        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        if (User::exists()) {
            return $this->cadastroFechado();
        }

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $user = new User([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);
        $user->forceFill(['admin' => true])->save();

        // Contas e categorias iniciais do titular.
        app(ContaSeeder::class)->run();
        app(CategoriaSeeder::class)->run();

        event(new Registered($user));

        Auth::login($user);

        return redirect(route('dashboard', absolute: false));
    }

    /** Só o primeiro usuário (titular e administrador) se cadastra sozinho; os demais são criados na área admin. */
    private function cadastroFechado(): RedirectResponse
    {
        return redirect()->route('login')->with('status', 'O cadastro está fechado. Peça um acesso ao administrador.');
    }
}
