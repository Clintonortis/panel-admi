<?php

namespace App\Services;

use Kreait\Firebase\Factory;

class FirebaseService
{
    protected $firebase;

    public function __construct()
    {
        $credentialsPath = storage_path('app/luumilapp-607aa-firebase-adminsdk-fbsvc-516c2d9a64.json');
        
        $this->firebase = (new Factory)
            ->withServiceAccount($credentialsPath)
            ->withDatabaseUri(config('services.firebase.database_url'));
    }

    public function auth()
    {
        return $this->firebase->createAuth();
    }

    public function firestore()
    {
        // Usar REST API en lugar de gRPC para evitar problemas en Windows
        putenv('FIRESTORE_EMULATOR_HOST=');
        return $this->firebase->createFirestore()->database();
    }
}