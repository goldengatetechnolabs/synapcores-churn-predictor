<?php

namespace App\Services;

use Exception;
use Illuminate\Support\Facades\Http;

class SynapCores
{
    public function execute(string $sql)
    {
        // Send POST request to SynapCores SQL endpoint.
        $response = Http::timeout(60)
            ->withHeaders([
        // $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . config('synapcores.api_key'),
                'Accept' => 'application/json',
            ])
            ->post(
                config('synapcores.url') . '/v1/query/execute',
                [
                    'sql' => $sql,
                ]
            );

        return $response->json();
    }
}
