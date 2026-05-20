<?php

namespace App\Services;

use GuzzleHttp\Client;
use Illuminate\Support\Facades\Cache;

/**
 * Cliente REST directo para Firestore sin necesidad de gRPC
 */
class FirestoreRestClient
{
    protected $client;
    protected $projectId;
    protected $accessToken;

    public function __construct()
    {
        $credentialsPath = storage_path('app/luumilapp-607aa-firebase-adminsdk-fbsvc-516c2d9a64.json');
        
        if (!file_exists($credentialsPath)) {
            throw new \Exception("Firebase credentials file not found");
        }

        $credentials = json_decode(file_get_contents($credentialsPath), true);
        $this->projectId = $credentials['project_id'];
        
        $this->client = new Client([
            'base_uri' => "https://firestore.googleapis.com/v1/projects/{$this->projectId}/databases/(default)/documents/",
            'timeout' => 10.0,
            'verify' => false, // Deshabilitar verificación SSL temporalmente
        ]);
        
        $this->accessToken = $this->getAccessToken($credentials);
    }

    /**
     * Obtener token de acceso OAuth2
     */
    protected function getAccessToken($credentials)
    {
        return Cache::remember('firebase_access_token', 3000, function () use ($credentials) {
            try {
                $client = new Client([
                    'verify' => false // Deshabilitar verificación SSL temporalmente
                ]);
                
                $jwt = $this->createJWT($credentials);
                
                $response = $client->post('https://oauth2.googleapis.com/token', [
                    'form_params' => [
                        'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                        'assertion' => $jwt,
                    ]
                ]);

                $data = json_decode($response->getBody(), true);
                return $data['access_token'];
            } catch (\Exception $e) {
                \Log::error('Error getting Firebase access token: ' . $e->getMessage());
                throw $e;
            }
        });
    }

    /**
     * Crear JWT para autenticación
     */
    protected function createJWT($credentials)
    {
        $now = time();
        
        $header = json_encode(['alg' => 'RS256', 'typ' => 'JWT']);
        $payload = json_encode([
            'iss' => $credentials['client_email'],
            'sub' => $credentials['client_email'],
            'aud' => 'https://oauth2.googleapis.com/token',
            'iat' => $now,
            'exp' => $now + 3600,
            'scope' => 'https://www.googleapis.com/auth/datastore'
        ]);

        $base64UrlHeader = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($header));
        $base64UrlPayload = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($payload));
        
        $signature = '';
        openssl_sign(
            $base64UrlHeader . "." . $base64UrlPayload,
            $signature,
            $credentials['private_key'],
            'SHA256'
        );
        
        $base64UrlSignature = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($signature));
        
        return $base64UrlHeader . "." . $base64UrlPayload . "." . $base64UrlSignature;
    }

    /**
     * Consultar documentos con filtros
     */
    public function query($collection, $filters = [])
    {
        try {
            $cacheKey = 'firestore_' . $collection . '_' . md5(json_encode($filters));
            
            return Cache::remember($cacheKey, 60, function () use ($collection, $filters) {
                $body = [
                    'structuredQuery' => [
                        'from' => [['collectionId' => $collection]],
                        'limit' => 100
                    ]
                ];

                if (!empty($filters)) {
                    $body['structuredQuery']['where'] = [
                        'compositeFilter' => [
                            'op' => 'AND',
                            'filters' => array_map(function($filter) {
                                return [
                                    'fieldFilter' => [
                                        'field' => ['fieldPath' => $filter['field']],
                                        'op' => $filter['op'] ?? 'EQUAL',
                                        'value' => $this->convertValue($filter['value'])
                                    ]
                                ];
                            }, $filters)
                        ]
                    ];
                }

                $response = $this->client->post(':runQuery', [
                    'headers' => [
                        'Authorization' => 'Bearer ' . $this->accessToken,
                        'Content-Type' => 'application/json',
                    ],
                    'json' => $body
                ]);

                $results = json_decode($response->getBody(), true);
                
                return $this->parseDocuments($results);
            });
        } catch (\Exception $e) {
            \Log::error('Error querying Firestore: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Obtener un documento por ID
     */
    public function getDocument($collection, $documentId)
    {
        try {
            $response = $this->client->get("{$collection}/{$documentId}", [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->accessToken,
                ]
            ]);

            $data = json_decode($response->getBody(), true);
            return $this->parseDocument($data);
        } catch (\Exception $e) {
            \Log::error('Error getting document: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Actualizar un documento
     */
    public function updateDocument($collection, $documentId, $data)
    {
        try {
            // Limpiar todo el caché de esta colección
            Cache::flush();
            
            $fields = $this->convertToFirestoreFields($data);
            
            // Crear updateMask para hacer merge de campos (preservar campos existentes)
            $fieldPaths = array_keys($data);
            $updateMask = implode('&', array_map(function($field) {
                return 'updateMask.fieldPaths=' . urlencode($field);
            }, $fieldPaths));
            
            \Log::info('Updating Firestore document', [
                'collection' => $collection,
                'documentId' => $documentId,
                'data' => $data,
                'fields' => $fields,
                'updateMask' => $updateMask
            ]);
            
            $response = $this->client->patch("{$collection}/{$documentId}?{$updateMask}", [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->accessToken,
                    'Content-Type' => 'application/json',
                ],
                'json' => ['fields' => $fields]
            ]);

            $responseBody = json_decode($response->getBody(), true);
            \Log::info('Firestore update response', ['response' => $responseBody]);

            return true;
        } catch (\Exception $e) {
            \Log::error('Error updating document: ' . $e->getMessage());
            \Log::error('Error details: ' . $e->getTraceAsString());
            return false;
        }
    }

    /**
     * Convertir valor a formato Firestore
     */
    protected function convertValue($value)
    {
        if (is_string($value)) {
            return ['stringValue' => $value];
        } elseif (is_int($value)) {
            return ['integerValue' => $value];
        } elseif (is_bool($value)) {
            return ['booleanValue' => $value];
        } elseif (is_array($value)) {
            return ['arrayValue' => ['values' => array_map([$this, 'convertValue'], $value)]];
        }
        return ['stringValue' => (string)$value];
    }

    /**
     * Convertir datos a campos de Firestore
     */
    protected function convertToFirestoreFields($data)
    {
        $fields = [];
        foreach ($data as $key => $value) {
            $fields[$key] = $this->convertValue($value);
        }
        return $fields;
    }

    /**
     * Parsear documentos de respuesta
     */
    protected function parseDocuments($results)
    {
        $documents = [];
        
        foreach ($results as $result) {
            if (isset($result['document'])) {
                $documents[] = $this->parseDocument($result['document']);
            }
        }
        
        return $documents;
    }

    /**
     * Parsear un documento
     */
    protected function parseDocument($document)
    {
        if (!isset($document['fields'])) {
            return null;
        }

        $data = [];
        foreach ($document['fields'] as $key => $field) {
            $data[$key] = $this->extractValue($field);
        }

        // Extraer ID del nombre del documento
        if (isset($document['name'])) {
            $parts = explode('/', $document['name']);
            $data['id'] = end($parts);
        }

        // Normalizar campo 'imagenes' para que siempre sea un array
        if (isset($data['imagenes'])) {
            if (!is_array($data['imagenes'])) {
                $data['imagenes'] = [$data['imagenes']];
            }
        } else {
            $data['imagenes'] = [];
        }

        return $data;
    }

    /**
     * Extraer valor de campo Firestore
     */
    protected function extractValue($field)
    {
        if (isset($field['stringValue'])) {
            return $field['stringValue'];
        } elseif (isset($field['integerValue'])) {
            return (int)$field['integerValue'];
        } elseif (isset($field['booleanValue'])) {
            return $field['booleanValue'];
        } elseif (isset($field['timestampValue'])) {
            return $field['timestampValue'];
        } elseif (isset($field['arrayValue'])) {
            return array_map([$this, 'extractValue'], $field['arrayValue']['values'] ?? []);
        } elseif (isset($field['mapValue'])) {
            $map = [];
            foreach ($field['mapValue']['fields'] ?? [] as $k => $v) {
                $map[$k] = $this->extractValue($v);
            }
            return $map;
        }
        return null;
    }
}
