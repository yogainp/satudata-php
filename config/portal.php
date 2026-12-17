<?php

$profiles = [
    'kalbar' => [
        'id' => 'kalbar',
        'name' => 'Satu Data Kalimantan Barat',
        'shortName' => 'Kalbar',
        'provinceName' => 'Provinsi Kalimantan Barat',
        'capitalName' => 'Pontianak',
        'provinceCode' => '6100',
        'regionScopeLabel' => '14 Kabupaten/Kota',
        'regionScopeCount' => 14,
        'ckanBaseUrl' => 'https://data.kalbarprov.go.id',
        'govDomainSuffix' => '.go.id',
        'managedBy' => 'Dinas Komunikasi dan Informatika Provinsi Kalimantan Barat',
        'footerCopyright' => 'Pemerintah Provinsi Kalimantan Barat',
    ],
    'bappenas' => [
        'id' => 'bappenas',
        'name' => 'Portal Satu Data Bappenas',
        'shortName' => 'Bappenas',
        'provinceName' => 'Kementerian PPN/Bappenas',
        'capitalName' => 'Jakarta',
        'provinceCode' => '0000',
        'regionScopeLabel' => 'Seluruh Provinsi',
        'regionScopeCount' => 38,
        'ckanBaseUrl' => 'https://data.bappenas.go.id',
        'govDomainSuffix' => '.go.id',
        'managedBy' => 'Kementerian PPN/Bappenas RI',
        'footerCopyright' => 'Kementerian PPN/Bappenas Republik Indonesia',
    ],
];

$id = env('PORTAL_ID', 'kalbar');

return $profiles[$id] ?? $profiles['kalbar'];
