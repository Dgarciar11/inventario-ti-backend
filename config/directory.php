<?php

return [
    // Cuenta de servicio de solo lectura para buscar usuarios en el directorio.
    'service_username' => env('LDAP_SERVICE_USERNAME'),
    'service_password' => env('LDAP_SERVICE_PASSWORD'),

    // Máximo de resultados por búsqueda.
    'search_limit' => 20,
];