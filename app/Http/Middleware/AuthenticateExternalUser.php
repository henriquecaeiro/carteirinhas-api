<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateExternalUser
{
    /**
     * Valida o token Bearer na API externa e restringe o acesso aos perfis configurados.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if (! $token) {
            return response()->json([
                'success' => false,
                'message' => 'Token de autenticação não informado.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        $baseUrl = rtrim((string) config('services.people_api.base_url'), '/');
        $systemId = (string) config('services.people_api.auth_system_id');

        if ($baseUrl === '' || $systemId === '') {
            return response()->json([
                'success' => false,
                'message' => 'Serviço de autenticação não configurado.',
            ], Response::HTTP_SERVICE_UNAVAILABLE);
        }

        try {
            $response = Http::baseUrl($baseUrl)
                ->withToken($token)
                ->acceptJson()
                ->timeout(10)
                ->retry(2, 200)
                ->get('/auth/user', ['codigo_sistema' => $systemId]);
        } catch (ConnectionException) {
            return response()->json([
                'success' => false,
                'message' => 'Serviço de autenticação indisponível.',
            ], Response::HTTP_SERVICE_UNAVAILABLE);
        }

        if ($response->unauthorized()) {
            return response()->json([
                'success' => false,
                'message' => 'Token de autenticação inválido.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        if (! $response->successful()) {
            return response()->json([
                'success' => false,
                'message' => 'Não foi possível validar o acesso.',
            ], Response::HTTP_BAD_GATEWAY);
        }

        $profile = (string) data_get($response->json(), 'data.perfil.descricao');
        $allowedProfiles = config('services.people_api.allowed_profiles', []);

        if (! in_array($profile, $allowedProfiles, true)) {
            return response()->json([
                'success' => false,
                'message' => 'Usuário sem permissão para esta operação.',
            ], Response::HTTP_FORBIDDEN);
        }

        $request->attributes->set('external_user', data_get($response->json(), 'data'));

        return $next($request);
    }
}
