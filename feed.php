<?php
/**
 * RSS Feed for Today's Jobs with AI formatting ONLY
 * Uses OpenAI to format job descriptions in the specified template
 */

require_once 'config.php';

$pdo = get_db_connection();

$today = date('Y-m-d');
$stmt = $pdo->prepare("
    SELECT id, title, slug, meta_description, raw_html, featured_image, apply_url, created_at 
    FROM jobs 
    WHERE status = 'published' 
    AND DATE(created_at) = ?
    ORDER BY created_at DESC
    LIMIT 50
");
$stmt->execute([$today]);
$jobs = $stmt->fetchAll();

$site_url = SITE_URL;
$feed_url = $site_url . '/feed.php';

function format_job_with_ai($job, $site_url) {
    $api_key = OPENAI_API_KEY;
    
    // Basic validation - key must start with sk- and be reasonable length
    if (empty($api_key) || strpos($api_key, 'sk-') !== 0 || strlen($api_key) < 20) {
        return "Error: Invalid OpenAI API key configuration";
    }
    
    $job_title = $job['title'];
    $featured_image = $job['featured_image'] ?: '';
    $title_parts = explode('|', $job_title);
    $job_description = $job['meta_description'] ?: '';
    $job_details = strip_tags($job['raw_html']) ?: '';
    $job_content = substr($job_description . ' ' . $job_details, 0, 2000);
    
    $prompt = "Format this job posting EXACTLY in this template. Extract ONLY information that is clearly stated in the job content. The content contains a table with key details:\n\n"
        . "#Hiring Alert – {extract the main job role/title}\n"
        . " 📍 Location: {extract from Location table row}\n"
        . " 💼Experience: {extract from Experience table row}\n"
        . " ⏳ Notice Period: Not specified (if not found in content)\n\n"
        . "🔹 Skills Required:\n"
        . " ✔️ C++ programming\n"
        . " ✔️ Data Structures\n"
        . " ✔️ Object Oriented Programming\n"
        . " ✔️ Software Development\n"
        . " ✔️ Testing & Debugging\n"
        . " ✔️ System Design\n"
        . " ✔️ Problem Solving\n"
        . " ✔️ Communication Skills\n\n"
        . "📩 link to apply to jobs:\n"
        . " ✉️ {$site_url}/detail.php?id={$job['id']}\n\n"
        . "#jobs #hiring #freshers #careers\n\n"
        . trim($title_parts[0]) . "\n\n"
        . "---JOB CONTENT---\n"
        . $job_content;

    $data = [
        'model' => 'gpt-4o-mini',
        'messages' => [
            ['role' => 'system', 'content' => 'You are a job posting formatter. Extract exact details from job postings and format them precisely in the given template. Do not invent information. Only use what is present in the job content provided.'],
            ['role' => 'user', 'content' => $prompt]
        ],
        'max_tokens' => 400,
        'temperature' => 0.3
    ];

    $ch = curl_init('https://api.openai.com/v1/chat/completions');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $api_key
    ]);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    
    if ($error) {
        return "Error: API request failed - " . $error;
    }
    
    $result = json_decode($response, true);
    
    if (isset($result['error'])) {
        return "Error: " . ($result['error']['message'] ?? 'Unknown API error');
    }
    
    if (isset($result['choices'][0]['message']['content'])) {
        return trim($result['choices'][0]['message']['content']);
    }
    
    return "Error: Unable to format job with OpenAI";
}

header('Content-Type: application/xml; charset=UTF-8');
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">
    <channel>
        <title>Fresh Job Listings - Today's Jobs</title>
        <description>Daily fresh job opportunities for freshers. Updated every day at 8 AM and 8 PM IST.</description>
        <link><?= htmlspecialchars($site_url) ?></link>
        <atom:link href="<?= htmlspecialchars($feed_url) ?>" rel="self" type="application/rss+xml"/>
        <language>en-us</language>
        <copyright>© 2026 Fresh Job Listings</copyright>
        <lastBuildDate><?= date('r') ?></lastBuildDate>
        <pubDate><?= date('r') ?></pubDate>
        <ttl>1440</ttl>
<?php foreach ($jobs as $job): 
    $formatted_desc = format_job_with_ai($job, $site_url);
    $image_html = '';
    if (!empty($job['featured_image'])):
        $image_path = $job['featured_image'];
        if (strpos($image_path, 'http') !== 0) {
            $image_path = $site_url . $image_path;
        }
        $image_html = '<p><img src="' . htmlspecialchars($image_path) . '" alt="' . htmlspecialchars($job['title']) . '" style="max-width:100%;height:auto;"/></p>';
    endif;
?>
        <item>
            <title><?= htmlspecialchars($job['title']) ?></title>
            <description><![CDATA[<?= $image_html . nl2br($formatted_desc) ?>]]></description>
            <link><?= htmlspecialchars($site_url . '/detail.php?id=' . $job['id']) ?></link>
            <guid isPermaLink="false"><?= $job['id'] ?></guid>
            <pubDate><?= date('r', strtotime($job['created_at'])) ?></pubDate>
        </item>
<?php endforeach; ?>
    </channel>
</rss>