<?php

namespace App\Http\Controllers;

use App\Services\FirebaseService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class AdminAuthController extends Controller
{
    protected $firebase;

    // Lista de usuarios autorizados [email => password]
    private const AUTHORIZED_USERS = [
        'angelcamalc@gmail.com' => 'angelcamalc',
        'romanalexandra944@gmail.com' => 'n4mi0724',
    ];

    public function __construct(FirebaseService $firebase)
    {
        $this->firebase = $firebase;
    }

    public function showLoginForm()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|min:6',
        ]);

        // Verificar si el email está autorizado
        if (!array_key_exists($request->email, self::AUTHORIZED_USERS)) {
            return back()->withErrors([
                'email' => 'No tienes autorización para acceder al panel de administración.'
            ])->withInput();
        }

        // Verificar contraseña
        if (self::AUTHORIZED_USERS[$request->email] !== $request->password) {
            return back()->withErrors([
                'email' => 'Credenciales incorrectas. Verifica tu email y contraseña.'
            ])->withInput();
        }

        // Guardar datos en sesión
        Session::put('admin_authenticated', true);
        Session::put('admin_email', $request->email);

        return redirect()->route('admin.dashboard')->with('success', 'Bienvenido al panel de administración');
    }

    public function dashboard()
    {
        if (!Session::get('admin_authenticated')) {
            return redirect()->route('admin.login');
        }

        $adminEmail = Session::get('admin_email');
        
        return view('admin.dashboard', compact('adminEmail'));
    }

    public function logout()
    {
        Session::flush();
        return redirect()->route('admin.login')->with('success', 'Has cerrado sesión correctamente');
    }
}
