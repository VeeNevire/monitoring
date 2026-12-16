<?php

namespace App\Http\Controllers;

abstract class Controller
{
    /**
     * Data flash untuk toast di halaman berikutnya.
     *
     * @return array{type: string, title: string, description: string|null}
     */
    protected function toast(string $title, ?string $description = null, string $type = 'success'): array
    {
        return ['type' => $type, 'title' => $title, 'description' => $description];
    }
}
