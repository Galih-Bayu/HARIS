<?php

use function Laravel\Folio\middleware;
use function Laravel\Folio\name;

middleware(['auth', 'role:HRD']);
name('karyawan');

?>

<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="eyebrow">HRD / Karyawan</p>
            <h1 class="mt-1 text-xl font-semibold tracking-tight text-ink">Manajemen karyawan</h1>
        </div>
    </x-slot>

    <livewire:employee-manager />
</x-app-layout>
