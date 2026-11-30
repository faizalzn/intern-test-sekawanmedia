<?php

/*
 * Pesan validasi Bahasa Indonesia untuk aturan yang dipakai aplikasi.
 * Aturan lain otomatis memakai fallback bahasa Inggris (APP_FALLBACK_LOCALE=en).
 */
return [
    'after' => ':Attribute harus tanggal setelah :date.',
    'after_or_equal' => ':Attribute harus tanggal setelah atau sama dengan :date.',
    'array' => ':Attribute harus berupa daftar.',
    'before_or_equal' => ':Attribute harus tanggal sebelum atau sama dengan :date.',
    'date' => ':Attribute bukan tanggal yang valid.',
    'distinct' => ':Attribute tidak boleh dipilih lebih dari sekali.',
    'email' => ':Attribute harus berupa alamat email yang valid.',
    'exists' => ':Attribute yang dipilih tidak valid.',
    'in' => ':Attribute yang dipilih tidak valid.',
    'integer' => ':Attribute harus berupa bilangan bulat.',
    'max' => [
        'array' => ':Attribute maksimal berisi :max item.',
        'numeric' => ':Attribute maksimal :max.',
        'string' => ':Attribute maksimal :max karakter.',
    ],
    'min' => [
        'array' => ':Attribute minimal berisi :min item.',
        'numeric' => ':Attribute minimal :min.',
        'string' => ':Attribute minimal :min karakter.',
    ],
    'numeric' => ':Attribute harus berupa angka.',
    'required' => ':Attribute wajib diisi.',
    'required_if' => ':Attribute wajib diisi jika :other adalah :value.',
    'string' => ':Attribute harus berupa teks.',
    'unique' => ':Attribute sudah digunakan.',

    'values' => [
        'start_at' => ['today' => 'hari ini'],
        'serviced_at' => ['today' => 'hari ini'],
        'last_service_at' => ['today' => 'hari ini'],
        'ownership' => ['sewa' => 'Sewa'],
    ],

    'attributes' => [
        'employee_name' => 'nama pegawai',
        'purpose' => 'keperluan',
        'destination' => 'tujuan',
        'vehicle_id' => 'kendaraan',
        'driver_id' => 'driver',
        'start_at' => 'waktu mulai',
        'end_at' => 'waktu selesai',
        'distance_km' => 'estimasi jarak',
        'approvers' => 'approver',
        'decision' => 'keputusan',
        'note' => 'catatan',
        'from' => 'tanggal awal',
        'to' => 'tanggal akhir',
        'status' => 'status',
        'serviced_at' => 'tanggal service',
        'next_service_at' => 'service berikutnya',
        'description' => 'keterangan',
        'cost' => 'biaya',
        'password' => 'password',
    ],
];
