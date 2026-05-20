<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\FirebaseService;

class FirebaseAuthController extends Controller
{
    protected $firebase;

    public function __construct(FirebaseService $firebase)
    {
        $this->firebase = $firebase;
    }

    // Registro de usuario
    public function register(Request $request)
    {
        $auth = $this->firebase->auth();

        $user = $auth->createUserWithEmailAndPassword(
            $request->email,
            $request->password
        );

        return response()->json($user);
    }

    // Login de usuario
    public function login(Request $request)
    {
        $auth = $this->firebase->auth();

        $signInResult = $auth->signInWithEmailAndPassword(
            $request->email,
            $request->password
        );

        return response()->json($signInResult);
    }
}