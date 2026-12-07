<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** [Bersama] Cegah boolean JSON dianggap angka. */
class TolakNilaiBoolean
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isJson()) {
            $request->json()->replace($this->bersihkan($request->json()->all()));
        }

        return $next($request);
    }

    /**
     * @param  array<array-key, mixed>  $data
     * @return array<array-key, mixed>
     */
    private function bersihkan(array $data): array
    {
        foreach ($data as $kunci => $nilai) {
            if (is_bool($nilai)) {
                $data[$kunci] = ['boolean' => $nilai];
            } elseif (is_array($nilai)) {
                $data[$kunci] = $this->bersihkan($nilai);
            }
        }

        return $data;
    }
}
