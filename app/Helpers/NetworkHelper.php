<?php

namespace App\Helpers;

class NetworkHelper
{
    /**
     * Get the appropriate host for QR code generation
     * If localhost/127.0.0.1, returns LAN IP
     * Otherwise returns the current host
     */
    public static function getQrHost()
    {
        // 1) Explicit override via env (e.g. QR_HOST=192.168.1.50 or mydomain.local)
        $override = env('QR_HOST');
        if (!empty($override)) {
            return $override;
        }

        $currentHost = request()->getHost();
        
        // If it's localhost or 127.0.0.1, get LAN IP
        if (in_array($currentHost, ['localhost', '127.0.0.1', '::1'])) {
            // If APP_URL has a non-local host, prefer that first
            $appUrl = config('app.url');
            if (!empty($appUrl)) {
                $parsed = parse_url($appUrl);
                if (!empty($parsed['host']) && !in_array($parsed['host'], ['localhost', '127.0.0.1'])) {
                    return $parsed['host'];
                }
            }

            // Otherwise detect LAN IP
            return self::getLanIp();
        }
        
        return $currentHost;
    }
    
    /**
     * Get the LAN IP address of the server
     */
    public static function getLanIp()
    {
        // Try to get LAN IP on Windows (collect all IPv4 candidates)
        if (PHP_OS_FAMILY === 'Windows') {
            $output = shell_exec('ipconfig | findstr /i "IPv4"');
            if ($output) {
                preg_match_all('/(\d+\.\d+\.\d+\.\d+)/', $output, $matches);
                $ips = array_values(array_unique($matches[1] ?? []));
                // Filter out loopback and empty
                $ips = array_values(array_filter($ips, function ($ip) {
                    return $ip !== '127.0.0.1';
                }));

                // Prefer typical LAN subnets in this order: 192.168.x.x, 10.x.x.x, 172.16-31.x.x
                $prefer = function ($ips, $pattern) {
                    return array_values(array_filter($ips, function ($ip) use ($pattern) {
                        return (bool)preg_match($pattern, $ip);
                    }));
                };

                $c192 = $prefer($ips, '/^192\.168\./');
                if (!empty($c192)) return $c192[0];

                $c10 = $prefer($ips, '/^10\./');
                if (!empty($c10)) return $c10[0];

                $c172 = $prefer($ips, '/^172\.(1[6-9]|2[0-9]|3[0-1])\./');
                if (!empty($c172)) return $c172[0];

                // If anything remains, return the first
                if (!empty($ips)) return $ips[0];
            }
        } else {
            // For Linux/Mac: gather all IPs
            $output = shell_exec("hostname -I");
            if ($output) {
                $ips = preg_split('/\s+/', trim($output));
                $ips = array_values(array_filter($ips, fn($ip) => $ip && $ip !== '127.0.0.1'));

                $c192 = array_values(array_filter($ips, fn($ip) => preg_match('/^192\.168\./', $ip)));
                if (!empty($c192)) return $c192[0];

                $c10 = array_values(array_filter($ips, fn($ip) => preg_match('/^10\./', $ip)));
                if (!empty($c10)) return $c10[0];

                $c172 = array_values(array_filter($ips, fn($ip) => preg_match('/^172\.(1[6-9]|2[0-9]|3[0-1])\./', $ip)));
                if (!empty($c172)) return $c172[0];

                if (!empty($ips)) return $ips[0];
            }
        }
        
        // Fallback: try to get IP from socket connection
        $sock = @socket_create(AF_INET, SOCK_DGRAM, SOL_UDP);
        if ($sock) {
            @socket_connect($sock, "8.8.8.8", 53);
            @socket_getsockname($sock, $name);
            @socket_close($sock);
            if ($name && $name !== '127.0.0.1') {
                return $name;
            }
        }
        
        // Final fallback
        return '192.168.1.100'; // Common default
    }
    
    /**
     * Generate QR-friendly URL for table token
     */
    public static function getTableQrUrl($token)
    {
        $host = self::getQrHost();
        $port = request()->getPort();
        $scheme = request()->getScheme();
        
        // Build URL with proper host
        $url = $scheme . '://' . $host;
        
        // Add port if not standard
        if (($scheme === 'http' && $port !== 80) || ($scheme === 'https' && $port !== 443)) {
            $url .= ':' . $port;
        }
        
        $url .= '/table/' . $token;
        
        return $url;
    }
}
