<?php
/**
 * HTTP Request Helper
 */

namespace Greenstone\Core;

class Request
{
    private static ?array $jsonBody = null;

    /**
     * Get request method
     */
    public static function method(): string
    {
        return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    }

    /**
     * Get request URI path
     */
    public static function path(): string
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $path = parse_url($uri, PHP_URL_PATH);
        return $path ?: '/';
    }

    /**
     * Get JSON body
     */
    public static function json(): array
    {
        if (self::$jsonBody === null) {
            $input = file_get_contents('php://input');
            self::$jsonBody = json_decode($input, true) ?? [];
        }
        return self::$jsonBody;
    }

    /**
     * Get a specific input value
     */
    public static function input(string $key, mixed $default = null): mixed
    {
        $data = array_merge($_GET, $_POST, self::json());
        return $data[$key] ?? $default;
    }

    /**
     * Get all input data
     */
    public static function all(): array
    {
        return array_merge($_GET, $_POST, self::json());
    }

    /**
     * Get query parameter
     */
    public static function query(string $key, mixed $default = null): mixed
    {
        return $_GET[$key] ?? $default;
    }

    /**
     * Get header value
     */
    public static function header(string $name, ?string $default = null): ?string
    {
        $name = strtoupper(str_replace('-', '_', $name));
        
        if (isset($_SERVER["HTTP_$name"])) {
            return $_SERVER["HTTP_$name"];
        }
        
        if (isset($_SERVER[$name])) {
            return $_SERVER[$name];
        }

        return $default;
    }

    /**
     * Get Bearer token from Authorization header
     */
    public static function bearerToken(): ?string
    {
        $header = self::header('Authorization');
        
        if ($header && preg_match('/Bearer\s+(.+)/i', $header, $matches)) {
            return $matches[1];
        }

        return null;
    }

    /**
     * Get client IP address
     */
    public static function ip(): string
    {
        $headers = ['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'REMOTE_ADDR'];
        
        foreach ($headers as $header) {
            if (!empty($_SERVER[$header])) {
                $ip = $_SERVER[$header];
                if (strpos($ip, ',') !== false) {
                    $ip = trim(explode(',', $ip)[0]);
                }
                if (filter_var($ip, FILTER_VALIDATE_IP)) {
                    return $ip;
                }
            }
        }

        return '127.0.0.1';
    }

    /**
     * Get user agent
     */
    public static function userAgent(): string
    {
        return $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
    }

    /**
     * Check if request is AJAX
     */
    public static function isAjax(): bool
    {
        return strtolower(self::header('X-Requested-With', '')) === 'xmlhttprequest';
    }

    /**
     * Get client ID from header
     */
    public static function clientId(): ?string
    {
        return self::header('X-Client-ID');
    }

    /**
     * Validate required fields
     */
    public static function validate(array $rules): array
    {
        $errors = [];
        $data = self::all();

        foreach ($rules as $field => $rule) {
            $value = $data[$field] ?? null;
            $ruleList = explode('|', $rule);

            foreach ($ruleList as $singleRule) {
                $ruleParts = explode(':', $singleRule);
                $ruleName = $ruleParts[0];
                $ruleParam = $ruleParts[1] ?? null;

                switch ($ruleName) {
                    case 'required':
                        if (empty($value) && $value !== '0' && $value !== 0) {
                            $errors[$field] = "$field is required";
                        }
                        break;

                    case 'email':
                        if ($value && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                            $errors[$field] = "$field must be a valid email";
                        }
                        break;

                    case 'min':
                        if ($value && strlen($value) < (int)$ruleParam) {
                            $errors[$field] = "$field must be at least $ruleParam characters";
                        }
                        break;

                    case 'max':
                        if ($value && strlen($value) > (int)$ruleParam) {
                            $errors[$field] = "$field must not exceed $ruleParam characters";
                        }
                        break;

                    case 'url':
                        if ($value && !filter_var($value, FILTER_VALIDATE_URL)) {
                            $errors[$field] = "$field must be a valid URL";
                        }
                        break;

                    case 'alpha_num':
                        if ($value && !preg_match('/^[a-zA-Z0-9]+$/', $value)) {
                            $errors[$field] = "$field must contain only letters and numbers";
                        }
                        break;

                    case 'slug':
                        if ($value && !preg_match('/^[a-z0-9-]+$/', $value)) {
                            $errors[$field] = "$field must contain only lowercase letters, numbers, and hyphens";
                        }
                        break;
                }
            }
        }

        return $errors;
    }
}

