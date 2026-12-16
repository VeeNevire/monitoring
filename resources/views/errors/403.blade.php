@include('errors.tata-letak', ['kode' => 403, 'judul' => 'Akses ditolak', 'pesan' => $exception->getMessage() ?: 'Peran Anda tidak memiliki izin untuk membuka halaman ini.'])
