<?php

/*
|--------------------------------------------------------------------------
| Trusted proxies (SEC-05)
|--------------------------------------------------------------------------
|
| Dibaca middleware TrustProxies bawaan Laravel. Di belakang reverse proxy
| atau load balancer, isi TRUSTED_PROXIES dengan IP/CIDR proxy (dipisah koma)
| agar $request->ip() memakai IP klien dari X-Forwarded-For. Tanpa ini semua
| tamu terlihat dengan IP proxy dan berbagi satu kuota rate limit.
|
| Kosong = tidak ada proxy yang dipercaya (aman untuk akses langsung). Jangan
| pakai "*" kecuali server hanya bisa dijangkau lewat proxy: header
| X-Forwarded-For dari klien langsung bisa dipalsukan untuk menghindari limit.
|
*/

return [
    'proxies' => env('TRUSTED_PROXIES') ?: null,
];
