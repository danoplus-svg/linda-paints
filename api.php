<?php
/**
 * Linda Paints — Self-Hosted E-Commerce & Phone Upload API (PHP 7.4 / 8.x)
 * Designed for InMotion Hosting cPanel (zero database or Node.js required).
 */

declare(strict_types=1);

session_set_cookie_params([
    'lifetime' => 86400 * 14, // stay signed in on Linda's phone for 14 days
    'path'     => '/',
    'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

$baseConfig = require __DIR__ . '/config.php';
$dataDir = __DIR__ . '/data';
$uploadsDir = __DIR__ . '/uploads';
$catalogFile = $dataDir . '/catalog.json';
$ordersFile = $dataDir . '/orders.json';
$settingsFile = $dataDir . '/settings.json';

if (!is_dir($dataDir)) @mkdir($dataDir, 0755, true);
if (!is_dir($uploadsDir)) @mkdir($uploadsDir, 0755, true);

$savedSettings = file_exists($settingsFile) ? json_decode((string)@file_get_contents($settingsFile), true) : [];
$config = array_merge($baseConfig, is_array($savedSettings) ? $savedSettings : []);

function jsonResponse(array $payload, int $status = 200): void {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function getJsonBody(): array {
    $raw = file_get_contents('php://input');
    if (!$raw) return [];
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

function isAdmin(): bool {
    return !empty($_SESSION['linda_admin']) && $_SESSION['linda_admin'] === true;
}

function requireAdmin(): void {
    if (!isAdmin()) {
        jsonResponse(['ok' => false, 'error' => 'Studio Manager login required.'], 401);
    }
}

function readJsonFile(string $path, array $default = []): array {
    if (!file_exists($path)) return $default;
    $raw = @file_get_contents($path);
    if ($raw === false) return $default;
    $data = json_decode($raw, true);
    return is_array($data) ? $data : $default;
}

function writeJsonFile(string $path, array $data): bool {
    $encoded = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    return file_put_contents($path, $encoded, LOCK_EX) !== false;
}

function saveBase64Image(string $dataUrl, string $uploadsDir, int $maxMb): ?string {
    if (!preg_match('/^data:image\/(jpeg|jpg|png|webp);base64,(.+)$/i', $dataUrl, $matches)) {
        return null;
    }
    $binary = base64_decode($matches[2], true);
    if ($binary === false || strlen($binary) > ($maxMb * 1024 * 1024)) {
        return null;
    }
    // Verify genuine image magic bytes
    $info = @getimagesizefromstring($binary);
    if ($info === false) return null;

    $extMap = [
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_PNG  => 'png',
        IMAGETYPE_WEBP => 'webp',
    ];
    $ext = $extMap[$info[2]] ?? null;
    if (!$ext) return null;

    $filename = 'art_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $target = $uploadsDir . '/' . $filename;
    if (file_put_contents($target, $binary, LOCK_EX) === false) {
        return null;
    }
    return 'uploads/' . $filename;
}

function defaultCatalog(): array {
    return [
        ['id' => 'orange-koi-fish', 'title' => 'Orange Koi Fish', 'price' => 200, 'category' => 'wildlife', 'featured' => true, 'isNew' => false, 'sold' => false, 'img' => 'assets/painting_koi_fish.jpg', 'frame' => 'Matte black wooden frame', 'size' => '17" × 21"', 'signature' => 'LINDA DEMERCHANT', 'desc' => 'Vibrant orange, pink, and iridescent blue koi swimming across a deep charcoal pond backdrop.', 'marketplace' => 'https://www.facebook.com/marketplace/item/617974799674069/', 'palette' => ['#1E2226', '#E86A2C', '#F29CB0', '#4A8BB5'], 'variants' => [
            ['label' => 'Orange Koi Fish — 17" × 21"', 'price' => 200, 'frame' => 'Matte black wooden frame', 'size' => '17" × 21"', 'marketplace' => 'https://www.facebook.com/marketplace/item/617974799674069/'],
            ['label' => 'Orange & Blue Koi Fish — 16" × 20"', 'price' => 240, 'frame' => 'White textured wood frame', 'size' => '16" × 20"', 'marketplace' => 'https://www.facebook.com/marketplace/item/1118737572365257/'],
        ]],
        ['id' => 'blue-black-trees', 'title' => 'Blue & Black Trees', 'price' => 250, 'category' => 'landscapes', 'featured' => true, 'isNew' => false, 'sold' => false, 'img' => 'assets/painting_blue_trees.jpg', 'frame' => 'Ornate dark beaded frame', 'size' => '16" × 20"', 'signature' => 'Original Canvas', 'desc' => 'Glowing blue-lit woodland canopy with silhouetted trunks opening onto a sunlit mossy forest path.', 'marketplace' => 'https://www.facebook.com/marketplace/item/3360140977642742/', 'palette' => ['#132A43', '#2B6E9B', '#98B24B', '#1C1A18']],
        ['id' => 'sailboat-at-sunset', 'title' => 'Sailboat at Sunset', 'price' => 200, 'category' => 'seascapes', 'featured' => true, 'isNew' => false, 'sold' => false, 'img' => 'assets/painting_sailboat_sunset.jpg', 'frame' => 'Cream wood frame', 'size' => '16" × 20"', 'signature' => 'Original Canvas', 'desc' => 'Silhouetted sailboat cresting a foaming wave toward a warm orange-gold horizon with coastal seabirds.', 'marketplace' => 'https://www.facebook.com/marketplace/item/5637380082949307/', 'palette' => ['#1C4B5C', '#F08C3A', '#F6C667', '#262322']],
        ['id' => 'peacock', 'title' => 'Peacock', 'price' => 285, 'category' => 'wildlife', 'featured' => true, 'isNew' => false, 'sold' => false, 'img' => 'assets/painting_peacock.jpg', 'frame' => 'Cream wood frame', 'size' => '18" × 24"', 'signature' => 'L.D.', 'desc' => 'Teal and gold peacock perched gracefully along a blossoming branch with soft peach flowers.', 'marketplace' => 'https://www.facebook.com/marketplace/item/635947331198468/', 'palette' => ['#0F6B7A', '#C89B3C', '#F3B69E', '#EFE8DC']],
        ['id' => 'white-lighthouse-moon', 'title' => 'White Lighthouse & Moon', 'price' => 200, 'category' => 'seascapes', 'featured' => true, 'isNew' => false, 'sold' => false, 'img' => 'assets/painting_lighthouse_moon.jpg', 'frame' => 'Matte black frame', 'size' => '16" × 20"', 'signature' => 'Original Canvas', 'desc' => 'Classic white New England lighthouse framed by evergreens beneath a glowing harvest moon reflected on night water.', 'marketplace' => 'https://www.facebook.com/marketplace/item/718301615930026/', 'palette' => ['#1E2A3A', '#E68A3E', '#F4F1EA', '#2C4234']],
        ['id' => 'winter-cardinal', 'title' => 'Winter Cardinal', 'price' => 285, 'category' => 'wildlife', 'featured' => true, 'isNew' => false, 'sold' => false, 'img' => 'assets/painting_winter_cardinal.jpg', 'frame' => 'Dark brown wood frame', 'size' => '18" × 24"', 'signature' => 'Linda DeMerchant', 'desc' => 'Vivid crimson cardinal perched on a snow-dusted evergreen pine bough in crisp winter light.', 'marketplace' => 'https://www.facebook.com/marketplace/item/1830183484016150/', 'palette' => ['#C82829', '#2E4C3B', '#DCE6EE', '#4B362A']],
        ['id' => 'seascape-with-lantern', 'title' => 'Seascape with Lantern', 'price' => 275, 'category' => 'seascapes', 'featured' => true, 'isNew' => false, 'sold' => false, 'img' => 'assets/painting_seascape_lantern.jpg', 'frame' => 'White horizontal wood frame', 'size' => '18" × 24"', 'signature' => 'Linda DeMerchant', 'desc' => 'Moonlit wooden dock railing draped in nautical rope with a starfish and glowing teal candle lantern before ocean waves.', 'marketplace' => 'https://www.facebook.com/marketplace/item/1199898790743318/', 'palette' => ['#22455A', '#4AA3A2', '#E5B27A', '#D8E3E7']],
        ['id' => 'red-flowers', 'title' => 'Red Flowers', 'price' => 210, 'category' => 'florals', 'featured' => true, 'isNew' => true, 'sold' => false, 'img' => 'assets/painting_red_flowers.jpg', 'frame' => 'Antique gold frame', 'size' => '16" × 20"', 'signature' => 'Linda DeMerchant', 'desc' => 'Hanging crimson blossoms and lush heart-shaped green leaves set dramatically against a deep velvet black canvas.', 'marketplace' => 'https://www.facebook.com/marketplace/item/559038766156939/', 'palette' => ['#181716', '#B8252A', '#4C7A42', '#B59452']],
        ['id' => 'bears-at-waterfall', 'title' => 'Bears at Waterfall', 'price' => 185, 'category' => 'landscapes', 'featured' => true, 'isNew' => false, 'sold' => false, 'img' => 'assets/painting_bears_waterfall.jpg', 'frame' => 'Dark textured wood frame', 'size' => '16" × 20"', 'signature' => 'Linda DeMerchant', 'desc' => 'Forest waterfall cascading over moss-covered rock with a black bear and cub along the stream bank.', 'marketplace' => 'https://www.facebook.com/marketplace/item/384832130374273/', 'palette' => ['#2F4F3A', '#6D8C96', '#3A322C', '#94A67C']],
        ['id' => 'dinner-time', 'title' => 'Dinner Time', 'price' => 75, 'category' => 'florals', 'featured' => false, 'isNew' => true, 'sold' => false, 'img' => '', 'frame' => 'Unframed stretched canvas', 'size' => 'Ask for size', 'signature' => 'Original Canvas', 'desc' => 'Warm still life of a wine glass, blue bottle, two green pears, and a red apple on a sunny yellow tablecloth.', 'marketplace' => 'https://www.facebook.com/marketplace/item/1507092299759316/', 'palette' => ['#E8C252', '#3B6E9C', '#7D9E4A', '#B83227']],
        ['id' => 'seascape', 'title' => 'Seascape', 'price' => 200, 'category' => 'seascapes', 'featured' => false, 'isNew' => false, 'sold' => false, 'img' => '', 'frame' => 'Medium brown wood frame', 'size' => 'Ask for size', 'signature' => 'L.D.', 'desc' => 'Dramatic storm clouds gathering over teal-green ocean waves crashing against coastal rocks.', 'marketplace' => 'https://www.facebook.com/marketplace/item/1181810189066413/', 'palette' => ['#2F5F68', '#7FA7A8', '#4A545C', '#8C6242']],
        ['id' => 'summer-flowers', 'title' => 'Summer Flowers', 'price' => 100, 'category' => 'florals', 'featured' => false, 'isNew' => false, 'sold' => false, 'img' => '', 'frame' => 'Silver frame with white mat', 'size' => 'Ask for size', 'signature' => 'L.D.', 'desc' => 'Cheerful bouquet of pink, purple, and blue summer blooms visited by a bumblebee and blue butterfly.', 'marketplace' => 'https://www.facebook.com/marketplace/item/395710002547454/', 'palette' => ['#E68CA8', '#7C6BB1', '#5DA5DA', '#6EA052']],
        ['id' => 'oriental-house-waterfall', 'title' => 'Oriental House & Waterfall', 'price' => 235, 'category' => 'landscapes', 'featured' => false, 'isNew' => false, 'sold' => false, 'img' => '', 'frame' => 'Bronze wood frame', 'size' => 'Ask for size', 'signature' => 'L.D.', 'desc' => 'Emerald mountainside waterfall beside a traditional red-and-white pagoda.', 'marketplace' => 'https://www.facebook.com/marketplace/item/430654205500636/', 'palette' => ['#2F6B48', '#B8392E', '#DDE8EA', '#7D603E']],
        ['id' => 'seagull-at-sunset', 'title' => 'Seagull at Sunset', 'price' => 160, 'category' => 'seascapes', 'featured' => false, 'isNew' => false, 'sold' => false, 'img' => '', 'frame' => 'Black frame', 'size' => 'Ask for size', 'signature' => 'L.D.', 'desc' => 'White gull gliding over calm dark water against a glowing yellow-orange sunset.', 'marketplace' => 'https://www.facebook.com/marketplace/item/2652416211561562/', 'palette' => ['#F29E38', '#E0622D', '#293540', '#F5F2EB']],
        ['id' => 'seascape-with-seagulls', 'title' => 'Seascape with Seagulls', 'price' => 200, 'category' => 'seascapes', 'featured' => false, 'isNew' => false, 'sold' => false, 'img' => '', 'frame' => 'Brown woodgrain frame', 'size' => 'Ask for size', 'signature' => 'L.D.', 'desc' => 'Curling cobalt wave breaking onto coastal rocks with seagulls wheeling overhead.', 'marketplace' => 'https://www.facebook.com/marketplace/item/834199227883446/', 'palette' => ['#23648A', '#7FB6D4', '#E8ECEF', '#6B5340']],
        ['id' => 'orange-sunset-lighthouse', 'title' => 'Orange Sunset & Lighthouse', 'price' => 160, 'category' => 'seascapes', 'featured' => false, 'isNew' => false, 'sold' => false, 'img' => '', 'frame' => 'Off-white wood frame', 'size' => 'Ask for size', 'signature' => 'L.D.', 'desc' => 'Silhouetted lighthouse reflected in shimmering golden-orange sunset waters.', 'marketplace' => 'https://www.facebook.com/marketplace/item/367556805553765/', 'palette' => ['#EB8B2C', '#F7C96B', '#2A2524', '#8A3F22']],
        ['id' => 'cardinals', 'title' => 'Cardinals', 'price' => 160, 'category' => 'wildlife', 'featured' => false, 'isNew' => false, 'sold' => false, 'img' => '', 'frame' => 'Reddish-brown wood frame', 'size' => 'Ask for size', 'signature' => 'L.D. 2021', 'desc' => 'Pair of bright red cardinals resting on flowering spring branches against a pale blue sky.', 'marketplace' => 'https://www.facebook.com/marketplace/item/577671470671663/', 'palette' => ['#C82E2E', '#A8CBE0', '#6E4C3A', '#F4DCE0']],
        ['id' => 'green-boathouse', 'title' => 'Green Boathouse', 'price' => 275, 'category' => 'landscapes', 'featured' => false, 'isNew' => false, 'sold' => false, 'img' => '', 'frame' => 'Ornate dark beaded frame', 'size' => 'Ask for size', 'signature' => 'L.D.', 'desc' => 'Lakeside boathouse tucked into lush green and autumn foliage reflected in calm teal water.', 'marketplace' => 'https://www.facebook.com/marketplace/item/538445478077209/', 'palette' => ['#2C6E63', '#56824B', '#C48A3A', '#2D2724']],
        ['id' => 'bass-underwater', 'title' => 'Bass Underwater', 'price' => 300, 'category' => 'wildlife', 'featured' => false, 'isNew' => false, 'sold' => false, 'img' => '', 'frame' => 'Weathered gray-tan wood frame', 'size' => 'Ask for size', 'signature' => 'Linda DeMerchant', 'desc' => 'Largemouth bass gliding through sunlit green water toward a classic red-and-white lure.', 'marketplace' => 'https://www.facebook.com/marketplace/item/550189856853813/', 'palette' => ['#2A5E48', '#78A678', '#C9382E', '#968B7E']],
        ['id' => 'rose-with-bee', 'title' => 'Rose with Bee', 'price' => 160, 'category' => 'florals', 'featured' => false, 'isNew' => false, 'sold' => false, 'img' => '', 'frame' => 'Light wood frame with cream mat', 'size' => 'Ask for size', 'signature' => 'L.D.', 'desc' => 'Delicate pink garden rose with green leaves and a visiting honeybee on a dark backdrop.', 'marketplace' => 'https://www.facebook.com/marketplace/item/598278048671469/', 'palette' => ['#1F1E1E', '#E47B9B', '#4A7A46', '#E5B842']],
        ['id' => 'boy-on-the-beach', 'title' => 'Boy on the Beach', 'price' => 265, 'category' => 'seascapes', 'featured' => false, 'isNew' => false, 'sold' => false, 'img' => '', 'frame' => 'Off-white frame', 'size' => 'Ask for size', 'signature' => 'Original Canvas', 'desc' => 'Sunlit coastal scene of a boy in a teal shirt strolling along sandy surf and seashells.', 'marketplace' => 'https://www.facebook.com/marketplace/item/751352236096143/', 'palette' => ['#4B9BB5', '#E6CFA8', '#2B7A78', '#F2EFE9']],
        ['id' => 'fisherman-and-boy', 'title' => 'Fisherman & Boy', 'price' => 240, 'category' => 'landscapes', 'featured' => false, 'isNew' => false, 'sold' => false, 'img' => '', 'frame' => 'Dark wood frame', 'size' => 'Ask for size', 'signature' => 'L.D.', 'desc' => 'Warm generational moment of an adult and child fishing along a pine-lined mountain lake.', 'marketplace' => 'https://www.facebook.com/marketplace/item/370415508578975/', 'palette' => ['#375E6E', '#3A5A3E', '#96A8B8', '#5E4634']],
        ['id' => 'tiger', 'title' => 'Tiger', 'price' => 160, 'category' => 'wildlife', 'featured' => false, 'isNew' => false, 'sold' => false, 'img' => '', 'frame' => 'Light wood horizontal frame', 'size' => 'Ask for size', 'signature' => 'Original Canvas', 'desc' => 'Focused tiger crouching amidst tropical green palm fronds on a warm golden background.', 'marketplace' => 'https://www.facebook.com/marketplace/item/1210628739718083/', 'palette' => ['#E0A038', '#3F7040', '#241E1A', '#F2D078']],
        ['id' => 'fishing-fisherman', 'title' => 'Fishing Fisherman', 'price' => 285, 'category' => 'landscapes', 'featured' => false, 'isNew' => false, 'sold' => false, 'img' => '', 'frame' => 'Tan wood frame', 'size' => 'Ask for size', 'signature' => 'Original Canvas', 'desc' => 'Angler in a bright yellow shirt casting from a river boulder into a mountain stream.', 'marketplace' => 'https://www.facebook.com/marketplace/item/2433113930188984/', 'palette' => ['#3C6E71', '#E5B83B', '#4B6B46', '#8C7A68']],
        ['id' => 'castle-and-lake', 'title' => 'Castle & Lake', 'price' => 140, 'category' => 'landscapes', 'featured' => false, 'isNew' => false, 'sold' => false, 'img' => '', 'frame' => 'Dark frame', 'size' => 'Ask for size', 'signature' => 'Original Canvas', 'desc' => 'Storybook stone castle tower surrounded by sunlit trees overlooking a quiet lake.', 'marketplace' => 'https://www.facebook.com/marketplace/item/5304620199657343/', 'palette' => ['#7B8C4F', '#5E7C94', '#8A857C', '#3A4A32']],
        ['id' => 'undersea-turtle', 'title' => 'Undersea Turtle', 'price' => 160, 'category' => 'wildlife', 'featured' => false, 'isNew' => false, 'sold' => false, 'img' => '', 'frame' => 'Dark brown frame', 'size' => 'Ask for size', 'signature' => 'L.D.', 'desc' => 'Sea turtle gliding through shafts of underwater sunlight past reef coral and yellow fish.', 'marketplace' => 'https://www.facebook.com/marketplace/item/747850559870028/', 'palette' => ['#1B5E7A', '#4BB3C2', '#E8C547', '#4B7D54']],
        ['id' => 'pond-with-blue-heron', 'title' => 'Pond with Blue Heron', 'price' => 150, 'category' => 'wildlife', 'featured' => false, 'isNew' => false, 'sold' => false, 'img' => '', 'frame' => 'White frame', 'size' => 'Ask for size', 'signature' => 'LINDA DEMERCHANT', 'desc' => 'Great blue heron standing serenely among reeds in a quiet wooded pond.', 'marketplace' => 'https://www.facebook.com/marketplace/item/604522734387943/', 'palette' => ['#5A7D9A', '#4E6B48', '#C8D6DE', '#8B7B62']],
        ['id' => 'deer-on-snowy-hill', 'title' => 'Deer on Snowy Hill', 'price' => 140, 'category' => 'landscapes', 'featured' => false, 'isNew' => false, 'sold' => false, 'img' => '', 'frame' => 'Black frame', 'size' => 'Ask for size', 'signature' => 'Original Canvas', 'desc' => 'Stag overlooking a snowy hillside with white birches, pines, and a winding winter stream.', 'marketplace' => 'https://www.facebook.com/marketplace/item/374488961535015/', 'palette' => ['#DCE4EC', '#3A5442', '#7C583A', '#F2C97D']],
        ['id' => 'white-birch-trees', 'title' => 'White Birch Trees', 'price' => 250, 'category' => 'landscapes', 'featured' => false, 'isNew' => false, 'sold' => false, 'img' => '', 'frame' => 'Mahogany frame', 'size' => 'Ask for size', 'signature' => 'Original Canvas', 'desc' => 'Tranquil vertical grove of white New England birch trees emerging from a soft misty gray backdrop.', 'marketplace' => 'https://www.facebook.com/marketplace/item/605511561357984/', 'palette' => ['#9DA5AB', '#F0EFEA', '#4A4642', '#6B3E2E']],
        ['id' => 'white-brown-owl', 'title' => 'White & Brown Owl', 'price' => 200, 'category' => 'wildlife', 'featured' => false, 'isNew' => false, 'sold' => false, 'img' => '', 'frame' => 'Rustic brown wood frame', 'size' => 'Ask for size', 'signature' => 'L.D.', 'desc' => 'Snowy owl perched quietly on fresh winter snow against woodland trees.', 'marketplace' => 'https://www.facebook.com/marketplace/item/469446238014884/', 'palette' => ['#EAE8E3', '#7A6352', '#4D3C30', '#C4C2BC']],
        ['id' => 'seagulls', 'title' => 'Seagulls', 'price' => 160, 'category' => 'seascapes', 'featured' => false, 'isNew' => false, 'sold' => false, 'img' => '', 'frame' => 'Gray-brown frame with cream mat', 'size' => 'Ask for size', 'signature' => 'Original Canvas', 'desc' => 'Four graceful seagulls soaring across a serene pale blue coastal sky.', 'marketplace' => 'https://www.facebook.com/marketplace/item/812009783298490/', 'palette' => ['#9AC2DC', '#F4F6F8', '#78848C', '#C4BCB0']],
        ['id' => 'beach-sunset', 'title' => 'Beach Sunset', 'price' => 175, 'category' => 'seascapes', 'featured' => false, 'isNew' => false, 'sold' => false, 'img' => '', 'frame' => 'Weathered wood frame', 'size' => 'Ask for size', 'signature' => 'L.D.', 'desc' => 'Golden sun dipping into blue waves framed by coastal dune grass and wooden sand fencing.', 'marketplace' => 'https://www.facebook.com/marketplace/item/1051501615504393/', 'palette' => ['#F0B848', '#3A7CA5', '#C2A878', '#5E7848']],
        ['id' => 'seascape-with-lightning', 'title' => 'Seascape with Lightning', 'price' => 185, 'category' => 'seascapes', 'featured' => false, 'isNew' => false, 'sold' => false, 'img' => '', 'frame' => 'Cream horizontal frame', 'size' => 'Ask for size', 'signature' => 'L.D.', 'desc' => 'Dramatic midnight seascape illuminated by a lightning bolt over crashing waves and a distant sailboat.', 'marketplace' => 'https://www.facebook.com/marketplace/item/409912247872341/', 'palette' => ['#1B2D45', '#426B8A', '#F4F7FA', '#2E4760']],
        ['id' => 'eagle-on-flag', 'title' => 'Eagle on Flag', 'price' => 350, 'category' => 'wildlife', 'featured' => false, 'isNew' => false, 'sold' => false, 'img' => '', 'frame' => 'Ornate gold-bronze frame with mat', 'size' => 'Ask for size', 'signature' => 'L.D.', 'desc' => 'Patriotic bald eagle perched proudly atop a flowing American flag.', 'marketplace' => 'https://www.facebook.com/marketplace/item/5491462587543492/', 'palette' => ['#1F3B6B', '#B22A2E', '#F2EFE9', '#9E7B42']],
        ['id' => 'white-egret-with-leaves', 'title' => 'White Egret with Leaves', 'price' => 200, 'category' => 'wildlife', 'featured' => false, 'isNew' => false, 'sold' => false, 'img' => '', 'frame' => 'White frame', 'size' => 'Ask for size', 'signature' => 'Original Canvas', 'desc' => 'Graceful white egret balanced on a branch beside tall green reeds against a clear blue background.', 'marketplace' => 'https://www.facebook.com/marketplace/item/606035754271100/', 'palette' => ['#4A89B8', '#F5F5F2', '#4D7C46', '#7A5C44']],
        ['id' => 'big-bald-eagle', 'title' => 'Big Bald Eagle', 'price' => 170, 'category' => 'wildlife', 'featured' => false, 'isNew' => false, 'sold' => false, 'img' => '', 'frame' => 'Black frame', 'size' => 'Ask for size', 'signature' => 'L.D.', 'desc' => 'Bald eagle perched along the shoreline with snow-capped mountain peaks rising behind.', 'marketplace' => 'https://www.facebook.com/marketplace/item/460906252375366/', 'palette' => ['#3D5A73', '#E8EEF2', '#4A382C', '#7C94A8']],
        ['id' => 'woodpecker', 'title' => 'Woodpecker', 'price' => 200, 'category' => 'wildlife', 'featured' => false, 'isNew' => false, 'sold' => false, 'img' => '', 'frame' => 'Silver frame with white mat', 'size' => 'Ask for size', 'signature' => 'Linda DeMerchant', 'desc' => 'Detailed spotted woodpecker clinging to a woodland tree trunk against lush green foliage.', 'marketplace' => 'https://www.facebook.com/marketplace/item/1081693056118998/', 'palette' => ['#4A7544', '#6E5544', '#262422', '#C9382E']],
    ];
}

// Ensure catalog exists on first load
if (!file_exists($catalogFile)) {
    writeJsonFile($catalogFile, defaultCatalog());
}

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'catalog':
        $catalog = readJsonFile($catalogFile, defaultCatalog());
        jsonResponse([
            'ok' => true,
            'artworks' => $catalog,
            'isAdmin' => isAdmin(),
            'shippingRate' => (int)($config['shipping_rate'] ?? 65),
            'taxRate' => (float)($config['tax_rate'] ?? 6.35),
            'storePhone' => (string)($config['store_phone'] ?? '(860) 356-9529'),
            'heroPaintingId' => (string)($config['hero_painting_id'] ?? 'orange-koi-fish'),
            'venmoHandle' => ltrim((string)($config['venmo_handle'] ?? ''), '@'),
            'venmoDisplayName' => (string)($config['venmo_display_name'] ?? 'Linda Paints'),
            'stripePaymentLink' => (string)($config['stripe_payment_link'] ?? ''),
        ]);

    case 'session':
        jsonResponse(['ok' => true, 'isAdmin' => isAdmin()]);

    case 'login':
        $body = getJsonBody();
        $pw = (string)($body['password'] ?? '');
        if ($pw !== '' && hash_equals((string)$config['admin_password'], $pw)) {
            session_regenerate_id(true);
            $_SESSION['linda_admin'] = true;
            jsonResponse(['ok' => true, 'isAdmin' => true]);
        }
        jsonResponse(['ok' => false, 'error' => 'Incorrect Studio Manager password.'], 401);

    case 'logout':
        $_SESSION['linda_admin'] = false;
        session_destroy();
        jsonResponse(['ok' => true, 'isAdmin' => false]);

    case 'save_painting':
        requireAdmin();
        $body = getJsonBody();
        $title = trim((string)($body['title'] ?? ''));
        $price = max(1, (int)($body['price'] ?? 0));
        if ($title === '' || $price < 1) {
            jsonResponse(['ok' => false, 'error' => 'Title and valid price are required.'], 400);
        }

        $catalog = readJsonFile($catalogFile, []);
        $editId = trim((string)($body['id'] ?? ''));
        $imgPath = trim((string)($body['existingImg'] ?? ''));

        if (!empty($body['imageDataUrl']) && is_string($body['imageDataUrl'])) {
            $saved = saveBase64Image($body['imageDataUrl'], $uploadsDir, (int)($config['max_upload_mb'] ?? 12));
            if ($saved === null) {
                jsonResponse(['ok' => false, 'error' => 'Invalid or oversized image file.'], 400);
            }
            $imgPath = $saved;
        }

        $defaultShip = (int)($config['shipping_rate'] ?? 65);
        $itemShipping = (isset($body['shipping']) && $body['shipping'] !== '' && $body['shipping'] !== null)
            ? max(0, (int)$body['shipping'])
            : $defaultShip;

        $entry = [
            'id'          => $editId !== '' ? $editId : ('art-' . time() . '-' . bin2hex(random_bytes(2))),
            'title'       => $title,
            'price'       => $price,
            'shipping'    => $itemShipping,
            'category'    => (string)($body['category'] ?? 'seascapes'),
            'size'        => trim((string)($body['size'] ?? '')) ?: 'Original Canvas',
            'frame'       => trim((string)($body['frame'] ?? '')) ?: 'Framed canvas',
            'signature'   => trim((string)($body['signature'] ?? '')) ?: 'Linda DeMerchant',
            'marketplace' => trim((string)($body['marketplace'] ?? '')),
            'desc'        => trim((string)($body['desc'] ?? '')) ?: 'Original hand-painted canvas by Linda DeMerchant.',
            'featured'    => !empty($body['featured']),
            'isNew'       => !empty($body['isNew']),
            'sold'        => !empty($body['sold']),
            'img'         => $imgPath,
            'palette'     => ['#24474F', '#C88D55', '#E8DFD1', '#1C1917'],
        ];

        $updated = false;
        if ($editId !== '') {
            foreach ($catalog as $idx => $item) {
                if (($item['id'] ?? '') === $editId) {
                    $entry['sold'] = $item['sold'] ?? false;
                    if ($entry['img'] === '') $entry['img'] = $item['img'] ?? '';
                    $catalog[$idx] = array_merge($item, $entry);
                    $updated = true;
                    break;
                }
            }
        }
        if (!$updated) {
            array_unshift($catalog, $entry);
        }

        writeJsonFile($catalogFile, $catalog);
        jsonResponse(['ok' => true, 'painting' => $entry, 'artworks' => $catalog]);

    case 'quick_update':
        requireAdmin();
        $body = getJsonBody();
        $id = trim((string)($body['id'] ?? ''));
        $catalog = readJsonFile($catalogFile, []);
        $found = false;
        foreach ($catalog as $idx => $item) {
            if (($item['id'] ?? '') === $id) {
                if (isset($body['price'])) {
                    $p = max(1, (int)$body['price']);
                    $catalog[$idx]['price'] = $p;
                    if (!empty($catalog[$idx]['variants'][0])) {
                        $catalog[$idx]['variants'][0]['price'] = $p;
                    }
                }
                if (isset($body['shipping'])) {
                    $catalog[$idx]['shipping'] = max(0, (int)$body['shipping']);
                }
                if (isset($body['sold'])) {
                    $catalog[$idx]['sold'] = (bool)$body['sold'];
                }
                if (isset($body['featured'])) {
                    $catalog[$idx]['featured'] = (bool)$body['featured'];
                }
                $found = true;
                break;
            }
        }
        if (!$found) jsonResponse(['ok' => false, 'error' => 'Painting not found.'], 404);
        writeJsonFile($catalogFile, $catalog);
        jsonResponse(['ok' => true, 'artworks' => $catalog]);

    case 'get_settings':
        requireAdmin();
        jsonResponse([
            'ok' => true,
            'settings' => [
                'notify_email'       => (string)($config['notify_email'] ?? ''),
                'store_phone'        => (string)($config['store_phone'] ?? '(860) 356-9529'),
                'shipping_rate'      => (int)($config['shipping_rate'] ?? 65),
                'tax_rate'           => (float)($config['tax_rate'] ?? 6.35),
                'venmo_handle'       => ltrim((string)($config['venmo_handle'] ?? ''), '@'),
                'hero_painting_id'   => (string)($config['hero_painting_id'] ?? 'orange-koi-fish'),
            ],
        ]);

    case 'save_settings':
        requireAdmin();
        $body = getJsonBody();
        $current = readJsonFile($settingsFile, []);
        $allowed = ['notify_email', 'store_phone', 'venmo_handle', 'hero_painting_id'];
        foreach ($allowed as $key) {
            if (array_key_exists($key, $body)) {
                $current[$key] = trim((string)$body[$key]);
            }
        }
        if (isset($body['shipping_rate'])) {
            $current['shipping_rate'] = max(0, (int)$body['shipping_rate']);
        }
        if (isset($body['tax_rate'])) {
            $current['tax_rate'] = max(0.0, min(25.0, round((float)$body['tax_rate'], 3)));
        }
        if (!empty($body['new_password']) && is_string($body['new_password']) && strlen($body['new_password']) >= 6) {
            $current['admin_password'] = $body['new_password'];
        }
        writeJsonFile($settingsFile, $current);
        $merged = array_merge($baseConfig, $current);
        jsonResponse([
            'ok' => true,
            'settings' => [
                'notify_email'       => (string)($merged['notify_email'] ?? ''),
                'store_phone'        => (string)($merged['store_phone'] ?? '(860) 356-9529'),
                'shipping_rate'      => (int)($merged['shipping_rate'] ?? 65),
                'tax_rate'           => (float)($merged['tax_rate'] ?? 6.35),
                'venmo_handle'       => ltrim((string)($merged['venmo_handle'] ?? ''), '@'),
                'hero_painting_id'   => (string)($merged['hero_painting_id'] ?? 'orange-koi-fish'),
            ],
        ]);

    case 'delete_painting':
        requireAdmin();
        $body = getJsonBody();
        $id = trim((string)($body['id'] ?? ''));
        $catalog = readJsonFile($catalogFile, []);
        $catalog = array_values(array_filter($catalog, fn($a) => ($a['id'] ?? '') !== $id));
        writeJsonFile($catalogFile, $catalog);
        jsonResponse(['ok' => true, 'artworks' => $catalog]);

    case 'create_order':
        $body = getJsonBody();
        $buyer = trim((string)($body['name'] ?? ''));
        $phone = trim((string)($body['phone'] ?? ''));
        $email = trim((string)($body['email'] ?? ''));
        $mode  = (string)($body['fulfillment'] ?? 'pickup');
        $payMethod = (string)($body['paymentMethod'] ?? 'pickup_cash');
        $payLabelMap = [
            'pickup_cash' => 'Cash at Pickup',
            'venmo'       => 'Venmo',
        ];
        $payLabel = $payLabelMap[$payMethod] ?? 'Cash at Pickup';
        $statusMap = [
            'pickup_cash' => 'Pending Pickup',
            'venmo'       => 'Awaiting Venmo',
        ];
        $initialStatus = $statusMap[$payMethod] ?? 'Pending';
        $addr  = trim((string)($body['address'] ?? ''));
        $shippingState = strtoupper(trim((string)($body['shippingState'] ?? '')));
        $itemIds = is_array($body['itemIds'] ?? null) ? $body['itemIds'] : [];

        if ($buyer === '' || $phone === '' || $email === '' || empty($itemIds)) {
            jsonResponse(['ok' => false, 'error' => 'Please complete all required fields.'], 400);
        }
        $continentalStates = [
            'AL','AZ','AR','CA','CO','CT','DE','DC','FL','GA','ID','IL','IN','IA','KS','KY','LA','ME','MD','MA',
            'MI','MN','MS','MO','MT','NE','NV','NH','NJ','NM','NY','NC','ND','OH','OK','OR','PA','RI','SC','SD',
            'TN','TX','UT','VT','VA','WA','WV','WI','WY',
        ];
        if ($mode === 'shipping' && !in_array($shippingState, $continentalStates, true)) {
            jsonResponse(['ok' => false, 'error' => 'Shipping is only available within the continental US (lower 48 states + DC).'], 400);
        }

        $catalog = readJsonFile($catalogFile, []);
        $defaultShip = (int)($config['shipping_rate'] ?? 65);
        $orderedItems = [];
        $subtotal = 0;
        $shippingSum = 0;

        foreach ($catalog as $idx => $item) {
            if (in_array($item['id'], $itemIds, true)) {
                if (!empty($item['sold'])) {
                    jsonResponse(['ok' => false, 'error' => '"' . $item['title'] . '" was just sold. Please remove it from your cart.'], 409);
                }
                $itemShip = isset($item['shipping']) ? max(0, (int)$item['shipping']) : $defaultShip;
                $catalog[$idx]['sold'] = true;
                $orderedItems[] = ['id' => $item['id'], 'title' => $item['title'], 'price' => (int)$item['price'], 'shipping' => $itemShip];
                $subtotal += (int)$item['price'];
                $shippingSum += $itemShip;
            }
        }

        if (empty($orderedItems)) {
            jsonResponse(['ok' => false, 'error' => 'No valid available paintings selected.'], 400);
        }

        $shipping = $mode === 'shipping' ? $shippingSum : 0;
        $isTaxable = ($mode === 'pickup') || ($shippingState === 'CT');
        $taxRate = $isTaxable ? max(0.0, (float)($config['tax_rate'] ?? 6.35)) : 0.0;
        $tax = $taxRate > 0 ? round($subtotal * ($taxRate / 100), 2) : 0.0;
        $total = round($subtotal + $shipping + $tax, 2);
        $totalFmt = number_format($total, 2);
        $taxFmt = number_format($tax, 2);
        $orderId = 'LP-' . random_int(10000, 99999);
        $addrDisplay = $addr;
        if ($shippingState !== '' && ($addrDisplay === '' || !preg_match('/\b' . preg_quote($shippingState, '/') . '\b/i', $addrDisplay))) {
            $addrDisplay = trim($addrDisplay . ($addrDisplay !== '' ? ', ' : '') . $shippingState);
        }

        $order = [
            'id'            => $orderId,
            'date'          => date('Y-m-d H:i'),
            'buyer'         => $buyer,
            'phone'         => $phone,
            'email'         => $email,
            'fulfillment'   => $mode === 'pickup' ? 'Meriden, CT Local Pickup' : 'Insured Shipping: ' . ($addrDisplay ?: 'Pending address'),
            'shippingState' => $mode === 'shipping' ? $shippingState : 'CT',
            'paymentMethod' => $payLabel,
            'items'         => $orderedItems,
            'subtotal'      => $subtotal,
            'shipping'      => $shipping,
            'taxRate'       => $taxRate,
            'tax'           => $tax,
            'total'         => $total,
            'status'        => $initialStatus,
        ];

        writeJsonFile($catalogFile, $catalog);
        $orders = readJsonFile($ordersFile, []);
        array_unshift($orders, $order);
        writeJsonFile($ordersFile, $orders);

        // Send email notification via InMotion Hosting mail()
        if (!empty($config['notify_email'])) {
            $lines = [
                "New Linda Paints Order: {$orderId}",
                "Buyer: {$buyer}",
                "Phone: {$phone}",
                "Email: {$email}",
                "Delivery: {$order['fulfillment']}",
                "Payment: {$payLabel}",
                "Subtotal: \${$subtotal}",
                "Shipping: " . ($shipping > 0 ? "\${$shipping}" : "Free"),
            ];
            if ($tax > 0) {
                $lines[] = "Sales Tax ({$taxRate}%): \${$taxFmt}";
            }
            $lines[] = "Total: \${$totalFmt}";
            $lines[] = "";
            $lines[] = "Paintings:";
            foreach ($orderedItems as $oi) {
                $lines[] = "- {$oi['title']} (\${$oi['price']})";
            }
            $headers = "From: " . ($config['from_email'] ?? 'info@lindapaints.com') . "\r\nReply-To: {$email}\r\n";
            @mail((string)$config['notify_email'], "New Order {$orderId} — {$buyer} (\${$totalFmt})", implode("\n", $lines), $headers);
        }

        jsonResponse(['ok' => true, 'order' => $order, 'artworks' => $catalog]);

    case 'orders':
        requireAdmin();
        $orders = readJsonFile($ordersFile, []);
        jsonResponse(['ok' => true, 'orders' => $orders]);

    case 'update_order':
        requireAdmin();
        $body = getJsonBody();
        $orderId = (string)($body['id'] ?? '');
        $status = (string)($body['status'] ?? 'Pending');
        $orders = readJsonFile($ordersFile, []);
        foreach ($orders as $idx => $ord) {
            if (($ord['id'] ?? '') === $orderId) {
                $wasCancelled = ($ord['status'] ?? '') === 'Cancelled';
                $orders[$idx]['status'] = $status;
                if ($status === 'Cancelled' && !$wasCancelled) {
                    // Release the paintings this order reserved so they can be sold again.
                    $catalog = readJsonFile($catalogFile, []);
                    $changed = false;
                    foreach ($ord['items'] ?? [] as $oi) {
                        foreach ($catalog as $cIdx => $cItem) {
                            if (($cItem['id'] ?? '') === ($oi['id'] ?? '')) {
                                $catalog[$cIdx]['sold'] = false;
                                $changed = true;
                            }
                        }
                    }
                    if ($changed) writeJsonFile($catalogFile, $catalog);
                }
                break;
            }
        }
        writeJsonFile($ordersFile, $orders);
        jsonResponse(['ok' => true, 'orders' => $orders]);

    case 'delete_order':
        requireAdmin();
        $body = getJsonBody();
        $orderId = (string)($body['id'] ?? '');
        $orders = readJsonFile($ordersFile, []);
        $kept = [];
        $removed = null;
        foreach ($orders as $ord) {
            if ($removed === null && ($ord['id'] ?? '') === $orderId) {
                $removed = $ord;
                continue;
            }
            $kept[] = $ord;
        }
        if ($removed === null) {
            jsonResponse(['ok' => false, 'error' => 'Order not found.'], 404);
        }
        // Release the paintings of an active order so they can be sold again.
        if (($removed['status'] ?? '') !== 'Cancelled') {
            $catalog = readJsonFile($catalogFile, []);
            $changed = false;
            foreach ($removed['items'] ?? [] as $oi) {
                foreach ($catalog as $cIdx => $cItem) {
                    if (($cItem['id'] ?? '') === ($oi['id'] ?? '')) {
                        $catalog[$cIdx]['sold'] = false;
                        $changed = true;
                    }
                }
            }
            if ($changed) writeJsonFile($catalogFile, $catalog);
        }
        writeJsonFile($ordersFile, $kept);
        jsonResponse(['ok' => true, 'orders' => $kept]);

    default:
        jsonResponse(['ok' => false, 'error' => 'Unknown action.'], 400);
}
