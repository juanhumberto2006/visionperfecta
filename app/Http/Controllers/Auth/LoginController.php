<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;

class LoginController extends Controller
{
    use AuthenticatesUsers;

    protected $redirectTo = '/home';

    public function __construct()
    {
        $this->middleware('guest')->except('logout');
        $this->middleware('auth')->only('logout');
    }

    /** Vuelve a la página que pidió el usuario (por ejemplo, el pago) o a su inicio. */
    protected function authenticated(Request $request, $user)
    {
        return $user->is_admin
            ? redirect()->intended(route('admin.index'))
            : redirect()->intended(route('shop.index'));
    }
}
