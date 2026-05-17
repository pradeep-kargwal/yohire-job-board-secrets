<?php
/**
 * job_sync.php
 * -------------
 * Fetches new job posts from FreshersHunt RSS,
 * rewrites them via OpenAI API, and inserts into your MySQL DB.
 *
 * Run via cron every 2 minutes (cron pattern: every 2nd minute)
 *   php /path/to/job_sync.php >> /path/to/logs/job_sync.log 2>&1
 */

// 
// CONFIGURATION - update these values
// 
define('DB_HOST', 'localhost');
define('DB_NAME', 'u970984668_autopost');
define('DB_USER', 'u970984668_autopost');
define('DB_PASS', 'YOUR_DB_PASSWORD_HERE');
define('DB_CHARSET', 'utf8mb4');

define('OPENAI_API_KEY', 'YOUR_OPENAI_API_KEY_HERE'); // from platform.openai.com
define('OPENAI_MODEL', 'gpt-4o-mini');

define('RSS_URL', 'https://freshershunt.in/feed/');

// Optional: your site's base URL for logging
define('SITE_URL', 'https://yoursite.com');

// 
// BOOTSTRAP
// 
date_default_timezone_set('Asia/Kolkata');
$log_prefix = '[' . date('Y-m-d H:i:s') . '] ';

function log_msg(string $msg): void
{
    global $log_prefix;
    echo $log_prefix . $msg . PHP_EOL;
}

// 
// DATABASE CONNECTION
// 
function get_db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', DB_HOST, DB_NAME, DB_CHARSET);
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }
    return $pdo;
}

// 
// FETCH & PARSE RSS
// 
function fetch_rss(string $url): array
{
    $ctx = stream_context_create([
        'http' => [
            'timeout' => 15,
            'user_agent' => 'Mozilla/5.0 (compatible; JobSyncBot/1.0)',
        ]
    ]);

    $xml_str = @file_get_contents($url, false, $ctx);
    if ($xml_str === false) {
        throw new RuntimeException("Failed to fetch RSS: $url");
    }

    $xml = simplexml_load_string($xml_str);
    if ($xml === false) {
        throw new RuntimeException("Failed to parse RSS XML");
    }

    $posts = [];
    foreach ($xml->channel->item as $item) {
        // Strip HTML tags from description for clean text
        $desc = strip_tags((string) $item->description);
        $desc = html_entity_decode($desc, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $desc = preg_replace('/\s+/', ' ', trim($desc));

        $posts[] = [
            'guid' => (string) $item->guid,
            'title' => (string) $item->title,
            'link' => (string) $item->link,
            'description' => $desc,
            'pub_date' => (string) $item->pubDate,
            'apply_url' => null, // Will be scraped later
        ];
    }

    return $posts;
}

// 
// CHECK IF POST ALREADY PROCESSED
// 
function is_already_processed(string $guid): bool
{
    $stmt = get_db()->prepare('SELECT id FROM synced_jobs WHERE source_url = ? LIMIT 1');
    $stmt->execute([$guid]);
    return (bool) $stmt->fetch();
}

// 
// SCRAPE APPLY URL FROM INDIVIDUAL POST PAGE
// 
function scrape_apply_url(string $post_url): ?string
{
    $ctx = stream_context_create([
        'http' => [
            'timeout' => 15,
            'user_agent' => 'Mozilla/5.0 (compatible; JobSyncBot/1.0)',
        ]
    ]);

    $html = @file_get_contents($post_url, false, $ctx);
    if ($html === false) {
        log_msg("WARNING: Failed to fetch post page: $post_url");
        return null;
    }

    // Use regex to find the Apply Now link
    // Pattern: href="[external URL]" target="_blank" rel="noopener">Apply Now
    if (preg_match('/href="(https?:\/\/[^"]+)"\s+target="_blank"\s+rel="noopener"\s*>\s*Apply Now/si', $html, $matches)) {
        return $matches[1];
    }

    // Alternative pattern without rel="noopener"
    if (preg_match('/href="(https?:\/\/[^"]+)"\s+target="_blank"[^>]*>\s*Apply Now/si', $html, $matches)) {
        return $matches[1];
    }

    // Fallback: try to find any Apply Now link
    if (preg_match('/<a\s+[^>]*href="(https?:\/\/[^"]+)"[^>]*>\s*Apply Now/si', $html, $matches)) {
        return $matches[1];
    }

    log_msg("WARNING: No Apply Now link found on page: $post_url");
    return null;
}

// 
// REWRITE CONTENT VIA OPENAI API
// 
function rewrite_with_claude(string $title, string $description): array
{
    $prompt = <<<PROMPT
You are a job post writer for a job listing website targeting freshers in India.

Rewrite the following job post with these rules:
- Write a new, unique title (do NOT copy the original title)
- Write a fresh description in your own words (200-300 words)
- Keep all factual details intact: company name, role, salary, eligibility, location, apply link
- Use a professional yet friendly tone
- Structure it with these sections: Overview, Key Details, Eligibility, How to Apply
- Do NOT mention "FreshersHunt" or the source website anywhere
- Return ONLY a JSON object with keys: "title" and "description" (HTML allowed in description)

Original Title: {$title}

Original Description: {$description}
PROMPT;

    $payload = json_encode([
        'model' => OPENAI_MODEL,
        'max_tokens' => 1000,
        'messages' => [
            ['role' => 'user', 'content' => $prompt],
        ],
    ]);

    $ch = curl_init('https://api.openai.com/v1/chat/completions');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . OPENAI_API_KEY,
        ],
    ]);

    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($http_code !== 200) {
        throw new RuntimeException("OpenAI API error (HTTP $http_code): $response");
    }

    $data = json_decode($response, true);
    $raw_text = $data['choices'][0]['message']['content'] ?? '';

    // Strip markdown code fences if present
    $raw_text = preg_replace('/^```json\s*/i', '', trim($raw_text));
    $raw_text = preg_replace('/```$/', '', trim($raw_text));

    $result = json_decode(trim($raw_text), true);
    if (!isset($result['title'], $result['description'])) {
        throw new RuntimeException("OpenAI returned unexpected format: $raw_text");
    }

    return $result;
}

// 
// INSERT POST INTO YOUR DB
// 
function insert_job(array $post, array $rewritten): int
{
    $slug = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $rewritten['title']));
    $slug = trim($slug, '-') . '-' . time();

    $stmt = get_db()->prepare(
        'INSERT INTO jobs (title, slug, description, source_url, apply_url, status, created_at)
         VALUES (:title, :slug, :description, :source_url, :apply_url, :status, NOW())'
    );
    $stmt->execute([
        ':title' => $rewritten['title'],
        ':slug' => $slug,
        ':description' => $rewritten['description'],
        ':source_url' => $post['link'],
        ':apply_url' => $post['apply_url'],
        ':status' => 'published',
    ]);

    $job_id = (int) get_db()->lastInsertId();

    // Mark as synced to avoid reprocessing
    $stmt2 = get_db()->prepare(
        'INSERT INTO synced_jobs (source_url, job_id, synced_at)
         VALUES (:source_url, :job_id, NOW())'
    );
    $stmt2->execute([':source_url' => $post['link'], ':job_id' => $job_id]);

    return $job_id;
}

// 
// MAIN EXECUTION
// 
try {
    log_msg('Starting job sync...');

    $posts = fetch_rss(RSS_URL);
    log_msg('Fetched ' . count($posts) . ' posts from RSS feed.');

    $new_count = 0;

    foreach ($posts as $post) {
        if (is_already_processed($post['guid'])) {
            log_msg('Skipping (already processed): ' . $post['title']);
            continue;
        }

        log_msg('Processing: ' . $post['title']);

        try {
            // Scrape the Apply Now URL from the individual post page
            $post['apply_url'] = scrape_apply_url($post['link']);
            
            // 1-second delay after scraping to avoid hammering the source site
            sleep(1);
            
            $rewritten = rewrite_with_claude($post['title'], $post['description']);
            $job_id = insert_job($post, $rewritten);
            log_msg("Published job ID $job_id: " . $rewritten['title']);
            $new_count++;

            // Small delay between API calls to avoid rate limiting
            sleep(2);

        } catch (Exception $e) {
            log_msg('ERROR processing post: ' . $e->getMessage());
        }
    }

    log_msg("Done. $new_count new job(s) published.");

} catch (Exception $e) {
    log_msg('FATAL ERROR: ' . $e->getMessage());
    exit(1);
}
