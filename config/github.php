<?php
declare(strict_types=1);

final class GithubHttp
{
    private const API_VERSION = '2026-03-10';
    private const USER_AGENT = 'Minimal-GitHub-Profile/1.0 (+self-hosted PHP application)';

    public static function request(string $url, ?string $token = null, string $accept = 'application/vnd.github+json', string $method = 'GET', ?array $payload = null): array
    {
        if (!str_starts_with($url, 'https://api.github.com/')) {
            throw new InvalidArgumentException('Only the official GitHub API host is allowed.');
        }

        $headers = [
            'Accept: ' . $accept,
            'User-Agent: ' . self::USER_AGENT,
            'X-GitHub-Api-Version: ' . self::API_VERSION,
        ];
        if ($token !== null && $token !== '') {
            $headers[] = 'Authorization: Bearer ' . $token;
        }
        if ($payload !== null) {
            $headers[] = 'Content-Type: application/json';
        }

        $body = false;
        $status = 0;
        $responseHeaders = [];

        if (function_exists('curl_init')) {
            $curl = curl_init($url);
            curl_setopt_array($curl, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_CONNECTTIMEOUT => 8,
                CURLOPT_TIMEOUT => 20,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_CUSTOMREQUEST => $method,
                CURLOPT_HEADERFUNCTION => static function ($curlHandle, string $header) use (&$responseHeaders): int {
                    $length = strlen($header);
                    $parts = explode(':', $header, 2);
                    if (count($parts) === 2) {
                        $responseHeaders[strtolower(trim($parts[0]))] = trim($parts[1]);
                    }
                    return $length;
                },
            ]);
            if ($payload !== null) {
                curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($payload, JSON_UNESCAPED_SLASHES));
            }
            $body = curl_exec($curl);
            $status = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
            $curlError = curl_error($curl);
            curl_close($curl);
            if ($body === false) {
                throw new RuntimeException('GitHub connection failed: ' . ($curlError ?: 'unknown cURL error'));
            }
        } else {
            if (!ini_get('allow_url_fopen')) {
                throw new RuntimeException('Enable PHP cURL or allow_url_fopen to connect to GitHub.');
            }
            $context = stream_context_create(['http' => [
                'method' => $method,
                'header' => implode("\r\n", $headers),
                'content' => $payload !== null ? json_encode($payload, JSON_UNESCAPED_SLASHES) : '',
                'timeout' => 20,
                'ignore_errors' => true,
            ]]);
            $body = @file_get_contents($url, false, $context);
            foreach (($http_response_header ?? []) as $header) {
                if (preg_match('/^HTTP\/\S+\s+(\d+)/i', $header, $match)) {
                    $status = (int)$match[1];
                } elseif (str_contains($header, ':')) {
                    [$key, $value] = explode(':', $header, 2);
                    $responseHeaders[strtolower(trim($key))] = trim($value);
                }
            }
            if ($body === false) {
                throw new RuntimeException('GitHub connection failed.');
            }
        }

        if ($status < 200 || $status >= 300) {
            $decoded = json_decode((string)$body, true);
            $message = is_array($decoded) ? (string)($decoded['message'] ?? 'GitHub API request failed.') : 'GitHub API request failed.';
            if ($status === 403 && isset($responseHeaders['x-ratelimit-reset'])) {
                $message .= ' Rate limit reset: ' . date('Y-m-d H:i:s', (int)$responseHeaders['x-ratelimit-reset']);
            }
            throw new RuntimeException('GitHub API HTTP ' . $status . ': ' . $message);
        }

        return [
            'body' => (string)$body,
            'status' => $status,
            'headers' => $responseHeaders,
        ];
    }

    public static function json(string $url, ?string $token = null): array
    {
        $response = self::request($url, $token);
        $decoded = json_decode($response['body'], true);
        if (!is_array($decoded)) {
            throw new RuntimeException('GitHub returned invalid JSON.');
        }
        return $decoded;
    }
}

final class GithubService
{
    private string $username;
    private ?string $token;

    public function __construct()
    {
        $this->username = self::username();
        $storedToken = (string)(Database::getSetting('github_token', '') ?? '');
        $token = Security::decryptSecret($storedToken);
        $this->token = trim($token) !== '' ? trim($token) : null;
        // Migrate legacy plaintext tokens on first use without requiring user action.
        if ($this->token !== null && !Security::isEncryptedSecret($storedToken)) {
            Database::setSetting('github_token', Security::encryptSecret($this->token));
            Logger::info('Legacy GitHub token encrypted during migration.');
        }
    }

    public static function validateToken(string $token): array
    {
        if ($token === '') {
            throw new InvalidArgumentException('GitHub token is empty.');
        }
        $user = GithubHttp::json('https://api.github.com/user', $token);
        $login = (string)($user['login'] ?? '');
        if ($login === '') {
            throw new RuntimeException('GitHub did not return the authenticated account for this token.');
        }
        return ['login' => $login, 'name' => (string)($user['name'] ?? '')];
    }

    public static function username(): string
    {
        if (!Database::configured() || !Database::isInstalled()) {
            return 'jalalbagheri95';
        }
        $username = Database::getSetting('github_username', 'jalalbagheri95') ?: 'jalalbagheri95';
        try {
            return Security::normalizeGithubUsername($username);
        } catch (Throwable) {
            return 'jalalbagheri95';
        }
    }

    private function rest(string $endpoint): array
    {
        return GithubHttp::json('https://api.github.com' . $endpoint, $this->token);
    }

    /** Fetch a public collection page by page, with a safety cap on API requests. */
    private function restCollection(string $endpoint): array
    {
        $items = [];
        $separator = str_contains($endpoint, '?') ? '&' : '?';
        for ($page = 1; $page <= 20; $page++) {
            $batch = $this->rest($endpoint . $separator . 'per_page=100&page=' . $page);
            if (!array_is_list($batch)) {
                throw new RuntimeException('GitHub returned an unexpected collection response.');
            }
            foreach ($batch as $item) {
                if (is_array($item)) {
                    $items[] = $item;
                }
            }
            if (count($batch) < 100) {
                break;
            }
            if ($page === 20) {
                Logger::warning('GitHub collection reached the pagination safety limit.', ['endpoint' => $endpoint]);
            }
        }
        return $items;
    }

    private function publicRepositories(): array
    {
        $repositories = $this->restCollection('/users/' . rawurlencode($this->username) . '/repos?type=owner&sort=updated&direction=desc');
        return array_values(array_filter($repositories, static fn($repo): bool => empty($repo['private'])));
    }

    private function graphql(int $year): array
    {
        if ($this->token === null) {
            return [];
        }

        $query = <<<'GRAPHQL'
query ProfileData($login: String!, $from: DateTime!, $to: DateTime!) {
  user(login: $login) {
    pinnedItems(first: 6, types: [REPOSITORY]) {
      nodes {
        ... on Repository {
          id
          name
          description
          url
          stargazerCount
          forkCount
          isFork
          primaryLanguage { name color }
        }
      }
    }
    contributionsCollection(from: $from, to: $to) {
      contributionCalendar {
        totalContributions
        weeks {
          contributionDays {
            date
            contributionCount
            color
          }
        }
      }
    }
  }
}
GRAPHQL;

        $response = GithubHttp::request(
            'https://api.github.com/graphql',
            $this->token,
            'application/json',
            'POST',
            ['query' => $query, 'variables' => [
                'login' => $this->username,
                'from' => sprintf('%04d-01-01T00:00:00Z', $year),
                'to' => sprintf('%04d-12-31T23:59:59Z', $year),
            ]]
        );
        $decoded = json_decode($response['body'], true);
        if (!is_array($decoded)) {
            throw new RuntimeException('GitHub GraphQL returned invalid JSON.');
        }
        $user = $decoded['data']['user'] ?? null;
        if (!is_array($user)) {
            $message = (string)($decoded['errors'][0]['message'] ?? 'GitHub GraphQL did not return the requested user.');
            throw new RuntimeException('GitHub GraphQL: ' . $message);
        }
        if (!empty($decoded['errors'])) {
            $messages = array_values(array_filter(array_map(
                static fn($error): string => is_array($error) ? (string)($error['message'] ?? '') : '',
                $decoded['errors']
            )));
            Logger::warning('GitHub GraphQL returned partial profile data.', ['errors' => $messages]);
        }
        $pinned = $user['pinnedItems']['nodes'] ?? [];
        $calendar = $user['contributionsCollection']['contributionCalendar'] ?? null;
        return [
            'pinned' => is_array($pinned) ? array_values(array_filter($pinned, 'is_array')) : [],
            'contributions' => is_array($calendar) ? $calendar : null,
        ];
    }

    public function profile(): array
    {
        return Cache::rememberJson('profile', Cache::ttl(), fn() => $this->rest('/users/' . rawurlencode($this->username)));
    }

    public function repositories(): array
    {
        return Cache::rememberJson('repositories', Cache::ttl(), fn(): array => $this->publicRepositories());
    }

    public function organizations(): array
    {
        try {
            $result = Cache::rememberJson('organizations', Cache::ttl(), fn(): array => $this->restCollection('/users/' . rawurlencode($this->username) . '/orgs'));
            return is_array($result) ? $result : [];
        } catch (Throwable $exception) {
            Logger::warning('Could not load GitHub organizations; sidebar will omit this section.', ['error' => $exception->getMessage()]);
            return [];
        }
    }

    private function fetchReadmeHtml(): string
    {
        $url = 'https://api.github.com/repos/' . rawurlencode($this->username) . '/' . rawurlencode($this->username) . '/readme';
        try {
            $response = GithubHttp::request($url, $this->token, 'application/vnd.github.html+json');
        } catch (RuntimeException $exception) {
            if (str_contains($exception->getMessage(), 'HTTP 404')) {
                return '<p class="empty-readme">No profile README is available for this GitHub account.</p>';
            }
            throw $exception;
        }
        $body = trim($response['body']);
        if ($body === '') {
            return '<p class="empty-readme">No profile README found.</p>';
        }
        if (str_starts_with($body, '{')) {
            $json = json_decode($body, true);
            if (is_array($json) && isset($json['content'])) {
                $decoded = base64_decode((string)$json['content'], true);
                $body = $decoded === false ? '' : '<pre><code>' . e($decoded) . '</code></pre>';
            }
        }
        return $this->sanitizeReadmeHtml($body);
    }

    public function readmeHtml(): string
    {
        return (string)Cache::rememberJson('readme', Cache::ttl(), fn() => $this->fetchReadmeHtml());
    }

    private function graphData(int $year): ?array
    {
        if ($this->token === null) {
            return null;
        }
        try {
            $cacheKey = 'graphql_' . $year;
            $data = Cache::rememberJson($cacheKey, Cache::ttl(), fn() => $this->graphql($year));
            return is_array($data) ? $data : null;
        } catch (Throwable $exception) {
            Logger::warning('Optional GitHub GraphQL data could not be loaded.', [
                'year' => $year,
                'error' => $exception->getMessage(),
            ]);
            return null;
        }
    }

    public function pinnedRepositories(): ?array
    {
        $data = $this->graphData((int)date('Y'));
        return $data === null ? null : (is_array($data['pinned'] ?? null) ? $data['pinned'] : []);
    }

    public function contributions(int $year): ?array
    {
        $data = $this->graphData($year);
        return $data === null ? null : (is_array($data['contributions'] ?? null) ? $data['contributions'] : null);
    }

    /**
     * Refresh required REST data together. GraphQL is optional and must not block
     * profile/repository refreshes when a token lacks a permission or GitHub is down.
     */
    public function refreshAll(): array
    {
        $fresh = [];
        $fresh['profile'] = $this->rest('/users/' . rawurlencode($this->username));
        $fresh['repositories'] = $this->publicRepositories();
        $fresh['organizations'] = $this->restCollection('/users/' . rawurlencode($this->username) . '/orgs');
        $fresh['readme'] = $this->fetchReadmeHtml();

        // Commit required data first. Optional GraphQL failures must not discard it.
        Cache::writeJsonBatch($fresh);
        $graphqlError = null;
        if ($this->token !== null) {
            try {
                $year = (int)date('Y');
                $graph = $this->graphql($year);
                Cache::writeJson('graphql_' . $year, $graph);
                $fresh['graphql'] = $graph;
            } catch (Throwable $exception) {
                $graphqlError = $exception->getMessage();
                Logger::warning('GitHub GraphQL refresh failed; previous GraphQL cache was preserved.', [
                    'username' => $this->username,
                    'error' => $graphqlError,
                ]);
            }
        } else {
            for ($year = (int)date('Y'); $year >= (int)date('Y') - 4; $year--) {
                Cache::deleteData('graphql_' . $year);
            }
        }

        PageCache::clearAll();
        Logger::info('GitHub data refresh completed.', [
            'username' => $this->username,
            'sections' => array_keys($fresh),
            'graphql_error' => $graphqlError,
        ]);

        return [
            'username' => $this->username,
            'sections' => array_keys($fresh),
            'graphql_enabled' => $this->token !== null,
            'graphql_error' => $graphqlError,
        ];
    }

    private function sanitizeReadmeHtml(string $html): string
    {
        if ($html === '') {
            return '<p class="empty-readme">No profile README found.</p>';
        }
        if (!class_exists(DOMDocument::class)) {
            // GitHub's HTML is not emitted unsanitized if DOM is unavailable.
            return '<pre class="readme-fallback">README is available, but PHP DOM extension is required to safely render it.</pre>';
        }

        $allowedTags = [
            'p', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'ul', 'ol', 'li', 'blockquote', 'pre', 'code',
            'em', 'strong', 'del', 'hr', 'br', 'a', 'img', 'table', 'thead', 'tbody', 'tfoot', 'tr',
            'th', 'td', 'details', 'summary', 'div', 'span', 'kbd', 'sup', 'sub', 'dl', 'dt', 'dd',
        ];
        $source = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $source->loadHTML('<?xml encoding="UTF-8"><div id="gpa-readme-root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $root = null;
        foreach ($source->getElementsByTagName('div') as $candidate) {
            if ($candidate->getAttribute('id') === 'gpa-readme-root') {
                $root = $candidate;
                break;
            }
        }
        if (!$root) {
            return '<p class="empty-readme">README could not be parsed.</p>';
        }

        $target = new DOMDocument('1.0', 'UTF-8');
        $output = '';
        foreach (iterator_to_array($root->childNodes) as $child) {
            $clean = $this->sanitizeNode($child, $target, $allowedTags);
            if ($clean !== null) {
                $output .= $target->saveHTML($clean);
            }
        }
        return $output;
    }

    private function sanitizeNode(DOMNode $node, DOMDocument $target, array $allowedTags): ?DOMNode
    {
        if ($node instanceof DOMText) {
            return $target->createTextNode($node->nodeValue ?? '');
        }
        if (!$node instanceof DOMElement) {
            return null;
        }

        $tag = strtolower($node->tagName);
        if (!in_array($tag, $allowedTags, true)) {
            // Drop dangerous containers entirely; preserve ordinary wrapper text.
            if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'svg', 'math'], true)) {
                return null;
            }
            $fragment = $target->createDocumentFragment();
            foreach (iterator_to_array($node->childNodes) as $child) {
                $clean = $this->sanitizeNode($child, $target, $allowedTags);
                if ($clean !== null) {
                    $fragment->appendChild($clean);
                }
            }
            return $fragment;
        }

        $element = $target->createElement($tag);
        $allowedAttributes = ['href', 'src', 'alt', 'title', 'width', 'height', 'align', 'colspan', 'rowspan', 'start', 'open'];
        foreach ($allowedAttributes as $attribute) {
            if (!$node->hasAttribute($attribute)) {
                continue;
            }
            $value = trim($node->getAttribute($attribute));
            if (in_array($attribute, ['href', 'src'], true)) {
                $scheme = strtolower((string)parse_url($value, PHP_URL_SCHEME));
                if ($scheme !== '' && !in_array($scheme, ['http', 'https', 'mailto'], true)) {
                    continue;
                }
                if ($value === '' || str_starts_with($value, '//')) {
                    continue;
                }
                if ($scheme === '' && $attribute === 'href') {
                    $value = 'https://github.com/' . rawurlencode($this->username) . '/' . rawurlencode($this->username) . '/blob/HEAD/' . ltrim($value, '/');
                } elseif ($scheme === '' && $attribute === 'src') {
                    $value = 'https://raw.githubusercontent.com/' . rawurlencode($this->username) . '/' . rawurlencode($this->username) . '/HEAD/' . ltrim($value, '/');
                }
            }
            if ($attribute === 'width' || $attribute === 'height' || $attribute === 'colspan' || $attribute === 'rowspan' || $attribute === 'start') {
                if (!preg_match('/^\d{1,4}$/', $value)) {
                    continue;
                }
            }
            $element->setAttribute($attribute, $value);
        }
        if ($tag === 'a' && $element->hasAttribute('href')) {
            $element->setAttribute('target', '_blank');
            $element->setAttribute('rel', 'nofollow noopener noreferrer');
        }
        if ($tag === 'img') {
            $element->setAttribute('loading', 'lazy');
            $element->setAttribute('decoding', 'async');
        }
        foreach (iterator_to_array($node->childNodes) as $child) {
            $clean = $this->sanitizeNode($child, $target, $allowedTags);
            if ($clean !== null) {
                $element->appendChild($clean);
            }
        }
        return $element;
    }
}
