<?php

namespace App\Services;

use RuntimeException;

class LdapDirectoryService
{
    // Busca personas por usuario, nombre o correo.
    public function search(string $term): array
    {
        $safe = ldap_escape($term, '', LDAP_ESCAPE_FILTER);

        $users = $this->query(
            $this->baseFilter("(|(sAMAccountName=*{$safe}*)(displayName=*{$safe}*)(mail=*{$safe}*))"),
            (int) config('directory.search_limit', 20)
        );

        usort($users, fn ($a, $b) => strcasecmp($a['name'], $b['name']));

        return $users;
    }

    // Busca una persona exacta por su usuario de red.
    public function find(string $username): ?array
    {
        $safe = ldap_escape($username, '', LDAP_ESCAPE_FILTER);

        return $this->query($this->baseFilter("(sAMAccountName={$safe})"), 1)[0] ?? null;
    }

    // Solo personas con la cuenta habilitada en Active Directory.
    private function baseFilter(string $match): string
    {
        return '(&(objectCategory=person)(objectClass=user)'
            . '(!(userAccountControl:1.2.840.113556.1.4.803:=2))'
            . $match . ')';
    }

    private function query(string $filter, int $limit): array
    {
        $config = config('ldap.connections.' . config('ldap.default', 'default'), []);

        $host = $config['hosts'][0] ?? null;
        $port = (int) ($config['port'] ?? 389);
        $baseDn = $config['base_dn'] ?? null;

        $serviceUser = config('directory.service_username');
        $servicePassword = config('directory.service_password');

        if (! $host || ! $baseDn || ! $serviceUser || ! $servicePassword) {
            throw new RuntimeException('Falta configuración LDAP o la cuenta de servicio.');
        }

        // Acepta "usuario", "CORP\usuario" o "usuario@dominio".
        $bindDn = (str_contains($serviceUser, '\\') || str_contains($serviceUser, '@'))
            ? $serviceUser
            : 'CORP\\' . $serviceUser;

        $connection = @ldap_connect($host, $port);

        if (! $connection) {
            throw new RuntimeException('No se pudo crear la conexión LDAP.');
        }

        try {
            ldap_set_option($connection, LDAP_OPT_PROTOCOL_VERSION, 3);
            ldap_set_option($connection, LDAP_OPT_REFERRALS, 0);
            ldap_set_option($connection, LDAP_OPT_NETWORK_TIMEOUT, (int) ($config['timeout'] ?? 5));

            if (! @ldap_bind($connection, $bindDn, $servicePassword)) {
                throw new RuntimeException(
                    'Falló la cuenta de servicio LDAP: ' . ldap_error($connection)
                );
            }

            $search = @ldap_search(
                $connection,
                $baseDn,
                $filter,
                ['samaccountname', 'displayname', 'mail', 'cn'],
                0,
                $limit
            );

            if (! $search) {
                throw new RuntimeException(
                    'Falló la búsqueda LDAP: ' . ldap_error($connection)
                );
            }

            $entries = ldap_get_entries($connection, $search);
            $result = [];

            for ($i = 0; $i < ($entries['count'] ?? 0); $i++) {
                $entry = $entries[$i];
                $username = $entry['samaccountname'][0] ?? null;

                if (! $username) {
                    continue;
                }

                $result[] = [
                    'username' => $username,
                    'name' => $entry['displayname'][0] ?? $entry['cn'][0] ?? $username,
                    'email' => $entry['mail'][0] ?? null,
                ];
            }

            return $result;
        } finally {
            ldap_unbind($connection);
        }
    }
}
